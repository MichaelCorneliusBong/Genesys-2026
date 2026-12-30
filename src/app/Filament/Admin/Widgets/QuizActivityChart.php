<?php

namespace App\Filament\Admin\Widgets;

use App\Models\QuizHistory;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Filament\Widgets\ChartWidget;

class QuizActivityChart extends ChartWidget
{
    use HasWidgetShield;

    protected static ?string $heading = 'Quiz Activity (Last 7 Days)';

    protected static ?int $sort = 40;

    protected int|string|array $columnSpan = 1;

    protected static ?string $maxHeight = '300px';

    protected function getData(): array
    {
        $start = now()->subDays(6)->startOfDay();

        $histories = QuizHistory::query()
            ->where('created_at', '>=', $start)
            ->get(['score', 'created_at']);

        $labels = [];
        $attempts = [];
        $averages = [];

        for ($day = 0; $day < 7; $day++) {
            $date = $start->copy()->addDays($day);
            $dayHistories = $histories->filter(fn (QuizHistory $history): bool => $history->created_at->isSameDay($date));

            $labels[] = $date->format('d M');
            $attempts[] = $dayHistories->count();
            $averages[] = $dayHistories->count() > 0 ? round((float) $dayHistories->avg('score'), 1) : 0;
        }

        return [
            'datasets' => [
                [
                    'label' => 'Attempts',
                    'data' => $attempts,
                    'backgroundColor' => 'rgba(59, 130, 246, 0.7)',
                    'borderColor' => '#3b82f6',
                    'borderWidth' => 1,
                    'yAxisID' => 'y',
                ],
                [
                    'label' => 'Average Score',
                    'type' => 'line',
                    'data' => $averages,
                    'borderColor' => '#22c55e',
                    'backgroundColor' => 'rgba(34, 197, 94, 0.2)',
                    'borderWidth' => 2,
                    'tension' => 0.3,
                    'yAxisID' => 'y1',
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getOptions(): array
    {
        return [
            'scales' => [
                'y' => [
                    'beginAtZero' => true,
                    'position' => 'left',
                    'ticks' => ['precision' => 0],
                    'title' => ['display' => true, 'text' => 'Attempts'],
                ],
                'y1' => [
                    'beginAtZero' => true,
                    'position' => 'right',
                    'grid' => ['drawOnChartArea' => false],
                    'title' => ['display' => true, 'text' => 'Average Score'],
                ],
            ],
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
