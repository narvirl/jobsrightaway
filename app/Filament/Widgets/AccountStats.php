<?php

namespace App\Filament\Widgets;

use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Carbon;

/**
 * How many accounts people have created, from the site's own users table, on the analytics page.
 */
class AccountStats extends StatsOverviewWidget
{
    protected static bool $isDiscovered = false;

    protected ?string $pollingInterval = null;

    protected ?string $heading = 'Accounts';

    protected int|string|array $columnSpan = 'full';

    /**
     * @return array<Stat>
     */
    protected function getStats(): array
    {
        $lastWeek = self::signupsBetween(today()->subDays(6), now());
        $weekBefore = self::signupsBetween(today()->subDays(13), today()->subDays(7));

        return [
            Stat::make('Total accounts', number_format(User::count()))
                ->description(number_format(User::role(User::ADMIN_ROLE)->count()).' admins · '.number_format(User::whereNotNull('disabled_at')->count()).' disabled')
                ->icon('heroicon-o-user-group'),
            Stat::make('New today', number_format(self::signupsBetween(today(), now())))
                ->description(number_format(self::signupsBetween(today()->subDay(), today())).' yesterday')
                ->icon('heroicon-o-user-plus'),
            Stat::make('Last 7 days', number_format($lastWeek))
                ->description(self::change($lastWeek, $weekBefore).' vs the 7 days before')
                ->descriptionIcon($lastWeek >= $weekBefore ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down')
                ->color($lastWeek >= $weekBefore ? 'success' : 'danger')
                ->chart(array_values(SignupsChart::dailySignups(7))),
            Stat::make('Last 30 days', number_format(self::signupsBetween(today()->subDays(29), now())))
                ->description(number_format(User::whereHas('profile', fn ($query) => $query->where('alerts_consent', true))->count()).' accounts get job alerts')
                ->icon('heroicon-o-calendar-days'),
        ];
    }

    private static function signupsBetween(Carbon $from, Carbon $until): int
    {
        return User::where('created_at', '>=', $from)->where('created_at', '<', $until)->count();
    }

    private static function change(int $current, int $previous): string
    {
        if ($previous === 0) {
            return $current === 0 ? 'Same' : '+'.$current;
        }

        $percent = (int) round(($current - $previous) / $previous * 100);

        return ($percent >= 0 ? '+' : '').$percent.'%';
    }
}
