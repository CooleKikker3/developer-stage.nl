<?php

namespace App\Filament\Pages;

use App\Enums\CompanyType;
use App\Filament\Schemas\AddressFields;
use App\Filament\Schemas\ContactPersonFields;
use App\Filament\Schemas\DuplicateWarning;
use App\Filament\Schemas\QuickVacancies;
use App\Filament\Schemas\VacancyForm;
use App\Models\Company;
use App\Models\CompanyLead;
use BackedEnum;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;
use Livewire\Attributes\Computed;

/**
 * Bedrijven verzamelen: websites insturen (de server haalt de gegevens op de achtergrond op,
 * zie leads:process) en de gevonden gegevens één voor één controleren en online zetten.
 */
class CollectCompanies extends Page
{
    protected string $view = 'filament.pages.collect-companies';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static string|\UnitEnum|null $navigationGroup = 'Inhoud';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Bedrijven verzamelen';

    protected static ?string $title = 'Bedrijven verzamelen';

    /** Ingestuurde websites (formulier bovenaan) */
    public ?array $urls = [];

    /** Het bedrijf dat je nu controleert */
    public ?array $data = [];

    public ?int $leadId = null;

    /** @var array<int> In deze sessie overgeslagen ("later") */
    public array $skipped = [];

    public function mount(): void
    {
        $this->urlsForm->fill();
        $this->loadNext();
    }

    public static function getNavigationBadge(): ?string
    {
        $count = CompanyLead::where('status', CompanyLead::READY)->count();

        return $count > 0 ? (string) $count : null;
    }

    public function urlsForm(Schema $schema): Schema
    {
        return $schema
            ->statePath('urls')
            ->components([
                Textarea::make('list')
                    ->hiddenLabel()
                    ->placeholder("bedrijf.nl\nhttps://www.ander-bedrijf.nl")
                    ->rows(3)
                    ->required(),
            ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->columns(2)
            ->components([
                DuplicateWarning::callout(),
                DuplicateWarning::confirmation(),
                TextInput::make('name')->label('Naam')->required()->maxLength(255)->live(onBlur: true),
                Select::make('company_type')
                    ->label('Soort bedrijf')
                    ->options(VacancyForm::enumOptions(CompanyType::cases()))
                    ->required(),
                TextInput::make('website')->url()->maxLength(255)->live(onBlur: true),
                TextInput::make('careers_url')->label('Werken-bij-pagina')->url()->maxLength(255)->live(onBlur: true),
                Checkbox::make('recognized_training_company')
                    ->label('Erkend leerbedrijf (SBB)')
                    ->helperText(new HtmlString('Controleer op <a href="https://stagemarkt.nl" target="_blank" rel="noopener" style="text-decoration: underline">stagemarkt.nl</a>.'))
                    ->columnSpanFull(),
                Textarea::make('description')->label('Beschrijving')->rows(3)->columnSpanFull(),

                Section::make('Contact')
                    ->columns(2)
                    ->compact()
                    ->collapsible()
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('email')->label('E-mail')->email()->live(onBlur: true),
                        TextInput::make('phone_1')->label('Telefoon')->tel()->live(onBlur: true),
                        TextInput::make('linkedin')->label('LinkedIn')->url(),
                        TextInput::make('kvk_number')->label('KvK-nummer')->length(8)->numeric()->live(onBlur: true),
                        TextInput::make('instagram')->url(),
                        TextInput::make('facebook')->url(),
                    ]),

                Section::make('Vestigingen')
                    ->compact()
                    ->columnSpanFull()
                    ->schema([
                        Repeater::make('addresses')
                            ->hiddenLabel()
                            ->columns(2)
                            ->minItems(1)
                            ->addActionLabel('Vestiging toevoegen')
                            ->schema(AddressFields::schema()),
                    ]),

                Section::make('Contactpersonen')
                    ->compact()
                    ->collapsible()
                    ->columnSpanFull()
                    ->schema([ContactPersonFields::repeater()]),

                Section::make('Stagevacatures')
                    ->compact()
                    ->columnSpanFull()
                    ->schema([QuickVacancies::repeater()->hiddenLabel()]),
            ]);
    }

    #[Computed]
    public function lead(): ?CompanyLead
    {
        return $this->leadId ? CompanyLead::find($this->leadId) : null;
    }

    #[Computed]
    public function stats(): array
    {
        return [
            'today' => Company::whereDate('created_at', today())->count(),
            'total' => Company::count(),
            'ready' => CompanyLead::where('status', CompanyLead::READY)->count(),
            'pending' => CompanyLead::where('status', CompanyLead::PENDING)->count(),
        ];
    }

    /** Ophalen mislukt: opnieuw proberen of zelf toevoegen */
    #[Computed]
    public function failed(): Collection
    {
        return CompanyLead::where('status', CompanyLead::FAILED)->latest()->limit(10)->get();
    }

    /** Overgeslagen omdat het bedrijf al op de kaart staat (zelfde website) */
    #[Computed]
    public function alreadyListed(): Collection
    {
        return CompanyLead::where('status', CompanyLead::REJECTED)->whereNotNull('company_id')
            ->where('updated_at', '>=', now()->subDay())->with('company:id,name')->latest('updated_at')->limit(10)->get();
    }

    #[Computed]
    public function pending(): Collection
    {
        return CompanyLead::where('status', CompanyLead::PENDING)->oldest()->limit(10)->get();
    }

    public function submitUrls(): void
    {
        $lines = preg_split('/[\s,;]+/', (string) ($this->urlsForm->getState()['list'] ?? ''));
        $knownHosts = Company::whereNotNull('website')->pluck('website')->map(fn ($url) => CompanyLead::hostOf($url))
            ->merge(CompanyLead::where('status', '!=', CompanyLead::FAILED)->pluck('host'))
            ->filter()->flip();

        $added = 0;
        $known = 0;
        foreach ($lines as $line) {
            $url = CompanyLead::normalizeUrl($line);
            $host = CompanyLead::hostOf($url);
            if (! $url || ! $host) {
                continue;
            }
            if ($knownHosts->has($host)) {
                $known++;

                continue;
            }
            CompanyLead::updateOrCreate(['host' => $host], ['url' => $url, 'status' => CompanyLead::PENDING, 'error' => null]);
            $knownHosts[$host] = true;
            $added++;
        }

        $this->urlsForm->fill();

        Notification::make()
            ->title($added ? "{$added} ".($added === 1 ? 'website' : 'websites').' ingestuurd' : 'Niets nieuws ingestuurd')
            ->body(collect([
                $added ? 'De server haalt de gegevens op, dat duurt hooguit een minuut.' : null,
                $known ? "{$known} stond".($known === 1 ? '' : 'en').' er al in.' : null,
            ])->filter()->join(' '))
            ->success()
            ->send();
    }

    /** Wordt elke paar seconden aangeroepen zolang er websites worden opgehaald */
    public function refreshQueue(): void
    {
        if (! $this->leadId) {
            $this->loadNext();
        }
    }

    public function approve(): void
    {
        $lead = $this->lead;
        if (! $lead) {
            return;
        }

        $state = $this->form->getState();
        $vacancies = $this->data['new_vacancies'] ?? [];

        $company = DB::transaction(function () use ($state, $vacancies, $lead) {
            $company = Company::create(collect($state)->only([
                'name', 'company_type', 'recognized_training_company', 'website', 'careers_url', 'description',
                'email', 'phone_1', 'linkedin', 'kvk_number', 'instagram', 'facebook',
            ])->all());

            foreach ($state['addresses'] ?? [] as $address) {
                $company->addresses()->create(collect($address)->only(['name', 'address_line_1', 'address_line_2', 'zip_code'])->all());
            }

            foreach ($state['contactPersons'] ?? [] as $person) {
                $company->contactPersons()->create(collect($person)->only(['name', 'job_title', 'email', 'phone'])->all());
            }

            QuickVacancies::create($company, $vacancies);
            $lead->update(['status' => CompanyLead::APPROVED, 'company_id' => $company->id]);

            return $company;
        });

        $today = Company::whereDate('created_at', today())->count();
        $this->dispatch('company-online', name: $company->name, today: $today);

        $this->loadNext();
    }

    public function reject(): void
    {
        $this->lead?->update(['status' => CompanyLead::REJECTED]);
        $this->loadNext();
    }

    public function later(): void
    {
        $this->skipped[] = $this->leadId;
        $this->loadNext();
    }

    public function retry(int $id): void
    {
        CompanyLead::whereKey($id)->update(['status' => CompanyLead::PENDING, 'error' => null]);
    }

    public function forget(int $id): void
    {
        CompanyLead::whereKey($id)->update(['status' => CompanyLead::REJECTED]);
    }

    /** Het volgende bedrijf dat klaarstaat in het formulier zetten */
    private function loadNext(): void
    {
        $lead = CompanyLead::where('status', CompanyLead::READY)->whereNotIn('id', $this->skipped)->oldest()->first();
        $this->leadId = $lead?->id;
        unset($this->lead);

        if (! $lead) {
            $this->form->fill();

            return;
        }

        $found = $lead->data ?? [];
        $addresses = collect($found['addresses'] ?? [])->values()
            ->map(fn (array $address, int $i) => [...$address, 'name' => $i === 0 ? 'Hoofdvestiging' : null])
            ->whenEmpty(fn ($list) => $list->push(['name' => 'Hoofdvestiging']));

        $this->form->fill([
            ...collect($found)->only(['name', 'company_type', 'website', 'careers_url', 'description', 'email', 'phone_1',
                'linkedin', 'kvk_number', 'instagram', 'facebook'])->all(),
            'recognized_training_company' => false,
            'addresses' => $addresses->all(),
            'contactPersons' => [],
            'new_vacancies' => collect($found['vacancies'] ?? [])->map(fn (array $vacancy) => [...$vacancy, 'levels' => [], 'tags' => []])->all(),
        ]);
    }

    /**
     * Wat er op de website gevonden is, voor de checklist naast het formulier.
     *
     * @return array<array{0: bool, 1: string}>
     */
    public function foundList(CompanyLead $lead): array
    {
        $data = $lead->data ?? [];
        $addresses = count($data['addresses'] ?? []);
        $vacancies = count($data['vacancies'] ?? []);

        return [
            [filled($data['name'] ?? null), 'Naam'],
            [filled($data['description'] ?? null), 'Beschrijving'],
            [filled($data['company_type'] ?? null), 'Soort bedrijf (gok)'],
            [$addresses > 0, $addresses > 1 ? "{$addresses} vestigingen" : 'Adres'],
            [filled($data['email'] ?? null), 'E-mail'],
            [filled($data['phone_1'] ?? null), 'Telefoon'],
            [filled($data['kvk_number'] ?? null), 'KvK-nummer'],
            [filled($data['careers_url'] ?? null), 'Werken-bij-pagina'],
            [$vacancies > 0, $vacancies ? "{$vacancies} ".($vacancies === 1 ? 'stagevacature' : 'stagevacatures') : 'Stagevacatures'],
        ];
    }
}
