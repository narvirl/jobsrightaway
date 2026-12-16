<?php

namespace App\Filament\Pages;

use App\Enums\ScrapeRunStatus;
use App\Filament\Widgets\RecentScrapeRuns;
use App\Filament\Widgets\ScraperRunStats;
use App\Models\ScrapeRun;
use App\Services\ScraperLauncher;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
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
 * Admins can also start a scrape here instead of waiting for the daily one.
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

    protected function getHeaderActions(): array
    {
        return [
            Action::make('runScraper')
                ->label('Run scraper now')
                ->icon(Heroicon::OutlinedPlay)
                ->hidden(fn (): bool => ScrapeRun::inProgress() !== null)
                ->requiresConfirmation()
                ->modalHeading('Run the scraper now?')
                ->modalDescription('This fetches jobs from every source and imports them, the same as the daily run. It takes a while, often an hour or more. You can leave this page; the results show up here when it is done.')
                ->modalSubmitActionLabel('Start scrape')
                ->action(function (ScraperLauncher $launcher): void {
                    if (ScrapeRun::inProgress() !== null) {
                        Notification::make()->warning()->title('A scrape is already queued or running')->send();

                        return;
                    }

                    $started = $launcher->request(auth()->user())['started'];

                    Notification::make()
                        ->success()
                        ->title($started ? 'Scrape started' : 'Scrape queued')
                        ->body($started
                            ? 'It runs in the background. This page updates while it runs.'
                            : 'It starts at the next scheduler run (the server cron).')
                        ->send();

                    $this->redirect(static::getUrl());
                }),
            Action::make('stopScraper')
                ->label(fn (): string => ScrapeRun::inProgress()?->stop_requested_at ? 'Stopping…' : 'Stop scraper')
                ->icon(Heroicon::OutlinedStop)
                ->color('danger')
                ->visible(fn (): bool => ScrapeRun::inProgress() !== null)
                ->disabled(fn (): bool => ScrapeRun::inProgress()?->stop_requested_at !== null)
                ->tooltip(fn (): ?string => ScrapeRun::inProgress()?->stop_requested_at
                    ? 'The scraper stops within a few seconds. If it is already importing jobs, the import finishes first.'
                    : null)
                ->requiresConfirmation()
                ->modalHeading(fn (): string => ScrapeRun::inProgress()?->status === ScrapeRunStatus::Queued ? 'Cancel the queued scrape?' : 'Stop the running scrape?')
                ->modalDescription('Jobs it has fetched so far are thrown away and nothing is imported. If it is already importing jobs, the import finishes first. The daily scrape still runs as usual.')
                ->modalSubmitActionLabel('Stop scrape')
                ->action(function (): void {
                    $run = ScrapeRun::inProgress();

                    if ($run === null) {
                        Notification::make()->info()->title('No scrape is running')->send();
                    } else {
                        $run->requestStop();

                        Notification::make()
                            ->success()
                            ->title($run->status === ScrapeRunStatus::Stopped ? 'Scrape cancelled' : 'Stopping the scrape')
                            ->body($run->status === ScrapeRunStatus::Running ? 'It stops within a few seconds.' : null)
                            ->send();
                    }

                    $this->redirect(static::getUrl());
                }),
        ];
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
