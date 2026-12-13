<?php

namespace Tests\Feature;

use App\Filament\Resources\Companies\Pages\QuickAddCompany;
use App\Models\Address;
use App\Models\Company;
use App\Models\User;
use App\Services\DuplicateCompanyFinder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class DuplicateCompanyTest extends TestCase
{
    use RefreshDatabase;

    private function reasons(array $input, ?int $ignore = null): array
    {
        return app(DuplicateCompanyFinder::class)->find($input, $ignore)
            ->mapWithKeys(fn ($match) => [$match['company']->name => $match['reasons']])->all();
    }

    public function test_it_recognizes_the_same_company_in_many_ways(): void
    {
        $company = Company::factory()->create([
            'name' => '2BeFresh B.V.', 'website' => 'https://www.2befresh.nl/', 'careers_url' => 'https://www.werkenbij2befresh.nl/vacatures',
            'email' => 'hallo@2befresh.nl', 'phone_1' => '085-1300643', 'kvk_number' => '12345678',
        ]);
        Address::withoutEvents(fn () => Address::factory()->for($company)->create(['address_line_1' => 'Lorentzlaan 10', 'zip_code' => '3401 MX']));
        Company::factory()->create(['name' => 'Iets Heel Anders', 'website' => 'https://anders.nl', 'email' => 'info@gmail.com', 'phone_1' => null, 'kvk_number' => null]);

        $this->assertSame(['2BeFresh B.V.' => ['zelfde website']], $this->reasons(['website' => '2befresh.nl/contact']));
        $this->assertSame(['2BeFresh B.V.' => ['zelfde website']], $this->reasons(['website' => 'https://werkenbij2befresh.nl']));
        $this->assertSame(['2BeFresh B.V.' => ['zelfde naam']], $this->reasons(['name' => '2befresh']));
        $this->assertSame(['2BeFresh B.V.' => ['naam lijkt erop']], $this->reasons(['name' => '2Be Fresh Webdevelopment']));
        $this->assertSame(['2BeFresh B.V.' => ['zelfde KvK-nummer']], $this->reasons(['kvk_number' => '12345678']));
        $this->assertSame(['2BeFresh B.V.' => ['zelfde e-maildomein']], $this->reasons(['email' => 'stage@2befresh.nl']));
        $this->assertSame(['2BeFresh B.V.' => ['zelfde telefoonnummer']], $this->reasons(['phone_1' => '+31 (0)85 130 06 43']));
        $this->assertSame(['2BeFresh B.V.' => ['zelfde adres']], $this->reasons(['addresses' => [['address_line_1' => 'lorentzlaan 10', 'zip_code' => '3401mx']]]));

        // Geen vals alarm: ander bedrijf, gmail, korte namen, het bedrijf zelf bij bewerken
        $this->assertSame([], $this->reasons(['name' => 'Pixel', 'email' => 'jan@gmail.com', 'website' => 'pixel.nl']));
        $this->assertSame([], $this->reasons(['name' => 'IT']));
        $this->assertSame([], $this->reasons(['name' => '2BeFresh', 'website' => '2befresh.nl'], $company->id));
    }

    public function test_adding_a_duplicate_needs_a_confirmation(): void
    {
        Http::fake([
            'api.pdok.nl/*' => Http::response(['response' => ['docs' => [
                ['straatnaam' => 'Waalkade', 'huisnummer' => 1, 'postcode' => '6511XP', 'woonplaatsnaam' => 'Nijmegen', 'centroide_ll' => 'POINT(5.86 51.84)'],
            ]]]),
            'api.maptiler.com/*' => Http::response(['features' => []]),
        ]);
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        Company::factory()->create(['name' => 'Pixel', 'website' => 'https://pixel.nl']);
        $this->actingAs($admin);

        $page = Livewire::test(QuickAddCompany::class)
            ->set('data.name', 'Pixel B.V.')
            ->assertSee('Dit bedrijf staat er misschien al in')
            ->set('data.company_type', 'software_company')
            ->set('data.addresses', ['a' => ['address_line_1' => 'Waalkade 1', 'zip_code' => '6511 XP']])
            ->call('create')
            ->assertHasErrors(['data.not_a_duplicate']);
        $this->assertSame(1, Company::count());

        $page->set('data.not_a_duplicate', true)->call('create')->assertHasNoErrors();
        $this->assertSame(2, Company::count());
    }
}
