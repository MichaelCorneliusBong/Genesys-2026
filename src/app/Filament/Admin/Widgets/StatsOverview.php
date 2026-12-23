<?php

namespace App\Filament\Admin\Widgets;

use App\Models\Archetype;
use App\Models\Article;
use App\Models\Card;
use App\Models\Deck;
use App\Models\Guide;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverview extends StatsOverviewWidget
{
    use HasWidgetShield;

    protected static ?int $sort = -10;

    protected function getStats(): array
    {
        return [
            Stat::make('Decks', Deck::count())
                ->icon('heroicon-o-queue-list'),

            Stat::make('Archetypes', Archetype::count())
                ->icon('heroicon-o-tag'),

            Stat::make('Guides', Guide::count())
                ->icon('heroicon-o-book-open'),

            Stat::make('Articles', Article::count())
                ->icon('heroicon-o-document-text'),

            Stat::make('Cards', Card::count())
                ->icon('heroicon-o-rectangle-stack'),
        ];
    }
}
