<?php

namespace App\Filament\Widgets;

use App\Models\User;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * New accounts per day, from the site's own users table.
 */
class SignupsChart extends ChartWidget
{
    protected static bool $isDiscovered = false;

    protected ?string $heading = 'Sign-ups per day';

    protected ?string $pollingInterval = null;

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '280px';

    public ?string $filter = '30';

    protected function getFilters(): ?array
    {
        return ['7' => 'Last 7 days', '30' => 'Last 30 days', '90' => 'Last 90 days'];
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $signups = self::dailySignups((int) ($this->filter ?: 30));

        return [
            'datasets' => [
                ['label' => 'New accounts', 'data' => array_values($signups)],
            ],
            'labels' => array_map(fn (string $day): string => Carbon::parse($day)->format('j M'), array_keys($signups)),
        ];
    }

    /**
     * New accounts on each of the last $days days, oldest first, with zero for days without any.
     *
     * @return array<string, int> date (Y-m-d) => accounts created
     */
    public static function dailySignups(int $days): array
    {
        $start = today()->subDays($days - 1);

        $counts = User::query()
            ->where('created_at', '>=', $start)
            ->groupBy(DB::raw('DATE(created_at)'))
            ->selectRaw('DATE(created_at) as day, COUNT(*) as total')
            ->toBase()
            ->pluck('total', 'day');

        $series = [];

        for ($offset = 0; $offset < $days; $offset++) {
            $day = $start->copy()->addDays($offset)->toDateString();
            $series[$day] = (int) ($counts[$day] ?? 0);
        }

        return $series;
    }
}
