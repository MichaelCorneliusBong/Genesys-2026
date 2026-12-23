<?php

namespace App\Filament\Admin\Widgets;

use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Filament\Widgets\ChartWidget;
use Spatie\Activitylog\Models\Activity;

class ActivityChart extends ChartWidget
{
    use HasWidgetShield;

    protected static ?string $heading = 'Activity Graph';

    protected static ?int $sort = 100;

    protected int|string|array $columnSpan = 2;

    protected static ?string $maxHeight = '300px';

    protected function getData(): array
    {
        $counts = array_fill(0, 24, 0);

        Activity::query()
            ->whereBetween('created_at', [now()->startOfDay(), now()->endOfDay()])
            ->get(['created_at'])
            ->each(function (Activity $activity) use (&$counts): void {
                $counts[(int) $activity->created_at->format('G')]++;
            });

        $labels = [];

        for ($hour = 0; $hour < 24; $hour++) {
            $labels[] = $hour . ':00';
        }

        return [
            'datasets' => [
                [
                    'label' => 'Activities',
                    'data' => $counts,
                    'borderColor' => '#3b82f6',
                    'backgroundColor' => 'rgba(59, 130, 246, 0.2)',
                    'fill' => true,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
