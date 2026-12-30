<?php

namespace App\Filament\Admin\Widgets;

use App\Filament\Admin\Resources\DeckResource;
use App\Models\Deck;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class MostBookmarkedDecksWidget extends TableWidget
{
    use HasWidgetShield;

    protected static ?int $sort = 50;

    protected int|string|array $columnSpan = 2;

    protected function getTableQuery(): Builder
    {
        return Deck::query()
            ->withCount('bookmarks')
            ->with('archetype')
            ->where('approval_status', Deck::STATUS_APPROVED)
            ->where('is_active', true)
            ->whereHas('bookmarks')
            ->orderByDesc('bookmarks_count')
            ->limit(5);
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Most Bookmarked Decks')
            ->paginated(false)
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Deck')
                    ->limit(40)
                    ->searchable(),
                Tables\Columns\TextColumn::make('archetype.name')
                    ->label('Archetype')
                    ->placeholder('-'),
                Tables\Columns\TextColumn::make('bookmarks_count')
                    ->label('Bookmarks')
                    ->badge()
                    ->color('primary'),
            ])
            ->actions([
                Tables\Actions\Action::make('view')
                    ->label('Edit')
                    ->icon('heroicon-o-pencil-square')
                    ->url(fn (Deck $record): string => DeckResource::getUrl('edit', ['record' => $record])),
            ])
            ->emptyStateHeading('No bookmarks yet')
            ->emptyStateDescription('Approved public decks that users bookmark will appear here.');
    }
}
