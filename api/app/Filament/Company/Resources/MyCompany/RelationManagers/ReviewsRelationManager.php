<?php

namespace App\Filament\Company\Resources\MyCompany\RelationManagers;

use App\Models\Review;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Reviews over het eigen bedrijf, met de mogelijkheid om te reageren.
 * Reviews zijn anoniem: de naam van de student is hier niet te zien.
 */
class ReviewsRelationManager extends RelationManager
{
    protected static string $relationship = 'reviews';

    protected static ?string $title = 'Reviews';

    protected static string|\BackedEnum|null $icon = Heroicon::OutlinedStar;

    protected static ?string $modelLabel = 'review';

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->description('Reviews worden anoniem geplaatst door (oud-)stagiairs. Je kunt één keer per review publiek reageren.')
            ->columns([
                TextColumn::make('rating')->label('Sterren')
                    ->formatStateUsing(fn (int $state) => str_repeat('★', $state).str_repeat('☆', 5 - $state)),
                TextColumn::make('title')->label('Titel')->weight('bold')->wrap(),
                TextColumn::make('body')->label('Ervaring')->wrap()->limit(200),
                TextColumn::make('created_at')->label('Geplaatst')->since()->sortable(),
                TextColumn::make('company_response')->label('Jullie reactie')->wrap()->limit(120)->placeholder('Nog niet gereageerd'),
            ])
            ->recordActions([
                Action::make('respond')
                    ->label(fn (Review $record) => $record->company_response ? 'Reactie bewerken' : 'Reageren')
                    ->icon(Heroicon::OutlinedChatBubbleLeftRight)
                    ->fillForm(fn (Review $record) => ['company_response' => $record->company_response])
                    ->schema([
                        Textarea::make('company_response')
                            ->label('Jullie reactie (publiek zichtbaar)')
                            ->rows(5)
                            ->required()
                            ->maxLength(2000),
                    ])
                    ->action(fn (Review $record, array $data) => $record->forceFill([
                        'company_response' => $data['company_response'],
                        'responded_at' => now(),
                    ])->save()),
            ]);
    }
}
