<?php

namespace App\Filament\Admin\Widgets;

use App\Models\Archetype;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Filament\Widgets\ChartWidget;

class TopArchetypesWidget extends ChartWidget
{
    use HasWidgetShield;

    protected static ?string $heading = 'Top Archetypes by Decks';

    protected static ?int $sort = 30;

    protected int|string|array $columnSpan = 1;

    protected static ?string $maxHeight = '300px';

    protected function getData(): array
    {
        $archetypes = Archetype::query()
            ->withCount('decks')
            ->orderByDesc('decks_count')
            ->orderBy('name')
            ->limit(8)
            ->get();

        $labels = $archetypes->pluck('name')->all();
        $counts = $archetypes->pluck('decks_count')->map(fn ($count): int => (int) $count)->all();

        if (empty($labels)) {
            $labels = ['No data'];
            $counts = [0];
        }

        return [
            'datasets' => [
                [
                    'label' => 'Decks',
                    'data' => $counts,
                    'backgroundColor' => 'rgba(59, 130, 246, 0.7)',
                    'borderColor' => '#3b82f6',
                    'borderWidth' => 1,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
