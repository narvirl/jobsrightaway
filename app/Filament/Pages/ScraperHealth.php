<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\RecentScrapeRuns;
use App\Filament\Widgets\ScraperRunStats;
use App\Models\ScrapeRun;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;

/**
 * How the last `jobs:scrape` run went: jobs per scraper site, and which sites failed or came back empty.
 */
class ScraperHealth extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSignal;

    protected static ?string $navigationLabel = 'Scraper health';

    protected static ?string $title = 'Scraper health';

    protected static ?string $slug = 'scraper-health';

    public static function getNavigationBadge(): ?string
    {
        $failing = count(ScrapeRun::latestRun()?->failingSites() ?? []);

        return $failing > 0 ? (string) $failing : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Sites that failed or found no jobs in the last run';
    }

    protected function getHeaderWidgets(): array
    {
        return [ScraperRunStats::class];
    }

    protected function getFooterWidgets(): array
    {
        return [RecentScrapeRuns::class];
    }

    public function getFooterWidgetsColumns(): int|array
    {
        return 1;
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([EmbeddedTable::make()]);
    }

    public function table(Table $table): Table
    {
        $run = ScrapeRun::latestRun();

        return $table
            ->heading('Jobs per site in the last run')
            ->description($run ? 'Started '.$run->started_at->diffForHumans().' ('.$run->started_at->toDayDateTimeString().')' : null)
            ->records(fn (): array => $run?->siteResults() ?? [])
            ->paginated(false)
            ->emptyStateHeading($run ? 'This run has no per-site report' : 'No scrape has run yet')
            ->emptyStateDescription($run ? 'The scraper stopped before writing its report. See the error under recent runs.' : 'Runs are recorded each time `php artisan jobs:scrape` runs.')
            ->columns([
                TextColumn::make('site')
                    ->weight('bold'),
                TextColumn::make('health')
                    ->label('Status')
                    ->badge()
                    ->state(fn (array $record): string => match (true) {
                        ! empty($record['errors']) => 'Failed',
                        $record['jobs'] === 0 => 'No jobs',
                        default => 'OK',
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'Failed' => 'danger',
                        'No jobs' => 'warning',
                        default => 'success',
                    }),
                TextColumn::make('jobs')
                    ->label('Jobs found')
                    ->numeric(),
                TextColumn::make('errors')
                    ->label('Failures')
                    ->listWithLineBreaks()
                    ->limitList(3)
                    ->expandableLimitedList()
                    ->wrap()
                    ->placeholder('—'),
            ]);
    }
}
