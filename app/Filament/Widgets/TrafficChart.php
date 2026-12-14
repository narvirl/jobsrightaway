<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\ReadsGoogleAnalytics;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;

/**
 * Visitors and page views per day, read from Google Analytics 4.
 */
class TrafficChart extends ChartWidget
{
    use ReadsGoogleAnalytics;

    protected static bool $isDiscovered = false;

    protected ?string $heading = 'Visitors and page views per day';

    protected ?string $pollingInterval = null;

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '280px';

    public ?string $filter = '28';

    protected function getFilters(): ?array
    {
        return ['7' => 'Last 7 days', '28' => 'Last 28 days', '90' => 'Last 90 days'];
    }

    public function getDescription(): ?string
    {
        return $this->analyticsProblem ?? 'From Google Analytics';
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getData(): array
    {
        $daily = $this->fromGoogleAnalytics(fn ($analytics): array => $analytics->daily((int) ($this->filter ?: 28)), []);

        return [
            'datasets' => [
                ['label' => 'Visitors', 'data' => array_column($daily, 'users'), 'borderColor' => '#f59e0b', 'backgroundColor' => '#f59e0b'],
                ['label' => 'Page views', 'data' => array_column($daily, 'page_views'), 'borderColor' => '#6366f1', 'backgroundColor' => '#6366f1'],
            ],
            'labels' => array_map(fn (string $day): string => Carbon::parse($day)->format('j M'), array_keys($daily)),
        ];
    }
}
