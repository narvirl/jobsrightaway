<?php

namespace App\Console\Commands;

use App\Enums\ScrapeRunStatus;
use App\Models\ScrapeRun;
use App\Services\JobFacets;
use App\Services\JobImporter;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;
use Throwable;

#[Signature('jobs:scrape
    {--sites= : Comma separated scraper sites (defaults to config/jobscraper.php)}
    {--queries= : Comma separated search queries (empty = broad IT sweep)}
    {--location= : Location to search}
    {--pages= : Result pages per site/query}
    {--no-import : Only scrape, do not import}
    {--queued : Only run a scrape an admin asked for from the scraper health page, if one is waiting}')]
#[Description('Run jobscraper.py and import the results')]
class ScrapeJobs extends Command
{
    /**
     * Held while a scrape runs, so a scheduled run and one an admin asked for never run at the same time.
     */
    public const LOCK = 'jobs:scrape';

    /**
     * How often a running scrape checks whether an admin asked it to stop.
     */
    private const STOP_CHECK_SECONDS = 3;

    public function handle(JobImporter $importer, JobFacets $facets): int
    {
        $lock = Cache::lock(self::LOCK, (int) config('jobscraper.timeout_seconds') + 900);

        if (! $lock->get()) {
            // A queued request simply waits for the next check once the current run is done.
            if (! $this->option('queued')) {
                $this->warn('Another scrape is still running, so this one was skipped.');
            }

            return self::SUCCESS;
        }

        try {
            if ($this->option('queued')) {
                $run = ScrapeRun::claimNextQueued();

                if ($run === null) {
                    return self::SUCCESS;
                }

                $this->info('Starting the scrape '.($run->requestedBy?->email ?? 'an admin').' asked for at '.$run->created_at->toDateTimeString().'.');
            } else {
                $run = ScrapeRun::create(['status' => ScrapeRunStatus::Running, 'started_at' => now()]);
            }

            return $this->scrape($run, $importer, $facets);
        } finally {
            $lock->release();
        }
    }

    private function scrape(ScrapeRun $run, JobImporter $importer, JobFacets $facets): int
    {
        $outputDir = config('jobscraper.output_dir');
        File::ensureDirectoryExists($outputDir);
        $outPrefix = $outputDir.DIRECTORY_SEPARATOR.'jobs_'.now()->format('Ymd_His');
        $reportFile = $outPrefix.'.report';

        $queries = $this->option('queries') ?? config('jobscraper.queries');
        $location = $this->option('location') ?? config('jobscraper.location');

        $command = [
            ...preg_split('/\s+/', trim(config('jobscraper.python'))),
            config('jobscraper.script'),
            ...($queries ? ['-q', $queries] : ['-q', (string) config('jobscraper.priority_queries'), '--all-it']),
            '--sites', $this->option('sites') ?? config('jobscraper.sites'),
            '--pages', (string) ($this->option('pages') ?? config('jobscraper.pages')),
            '--out', $outPrefix,
            '--report', $reportFile,
            '--adzuna-country', (string) config('jobscraper.adzuna_countries'),
            '--adzuna-max-calls', (string) config('jobscraper.adzuna_max_calls'),
            '--jooble-max-calls', (string) config('jobscraper.jooble_max_calls'),
            '--jooble-locations', (string) config('jobscraper.jooble_locations'),
            '--michaelpage-tld', (string) config('jobscraper.michaelpage_sites'),
            ...($location ? ['-l', $location] : []),
        ];

        $this->info('Running scraper: '.implode(' ', $command));

        try {
            $process = Process::timeout(config('jobscraper.timeout_seconds'))
                ->env([
                    'PYTHONIOENCODING' => 'utf-8',
                    'PYTHONUNBUFFERED' => '1',
                    ...array_filter(config('jobscraper.api_keys'), fn (?string $key) => filled($key)),
                ])
                ->path(base_path())
                ->start($command, fn (string $type, string $output) => $this->output->write($output));

            while ($process->running()) {
                $process->ensureNotTimedOut();

                if ($run->stopWasRequested()) {
                    $process->stop(10);
                    $this->finishRun($run, ScrapeRunStatus::Stopped, [
                        'sources' => $this->readReport($reportFile)['sites'],
                        'error' => 'Stopped from the admin panel.',
                    ]);
                    File::delete([$outPrefix.'.json', $outPrefix.'.csv']);
                    $this->warn('Scrape stopped from the admin panel.');

                    return self::SUCCESS;
                }

                Sleep::for(self::STOP_CHECK_SECONDS)->seconds();
            }

            $result = $process->wait();
        } catch (Throwable $e) {
            $this->finishRun($run, ScrapeRunStatus::Failed, ['sources' => $this->readReport($reportFile)['sites'], 'error' => $e->getMessage()]);
            $this->error('Scraper did not finish: '.$e->getMessage());

            return self::FAILURE;
        }

        $report = $this->readReport($reportFile);
        $run->fill(['exit_code' => $result->exitCode(), 'sources' => $report['sites'], 'jobs_found' => $report['unique_jobs'] ?? 0]);

        if (! is_file($outPrefix.'.json')) {
            Log::error('Job scraper produced no output', ['exit' => $result->exitCode(), 'error' => $result->errorOutput()]);
            $this->error('Scraper produced no output (exit code '.$result->exitCode().').');
            $this->finishRun($run, ScrapeRunStatus::Failed, [
                'error' => trim('Scraper produced no output (exit code '.$result->exitCode().'). '.Str::limit(trim($result->errorOutput()), 2000)),
            ]);

            return self::FAILURE;
        }

        $this->pruneOldFiles($outputDir);

        if ($this->option('no-import')) {
            $this->finishRun($run, ScrapeRunStatus::Succeeded);

            return self::SUCCESS;
        }

        $this->info("Importing {$outPrefix}.json");

        try {
            $stats = $importer->importFile($outPrefix.'.json');
        } catch (Throwable $e) {
            report($e);
            $this->finishRun($run, ScrapeRunStatus::Failed, ['error' => 'Import failed: '.$e->getMessage()]);
            $this->error('Import failed: '.$e->getMessage());

            return self::FAILURE;
        }

        $facets->flush();
        $this->table(['Created', 'Updated', 'Skipped', 'Expired'], [array_values($stats)]);

        $this->finishRun($run, ScrapeRunStatus::Succeeded, [
            ...$stats,
            'jobs_found' => $report['unique_jobs'] ?? $stats['created'] + $stats['updated'] + $stats['skipped'],
        ]);

        return self::SUCCESS;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function finishRun(ScrapeRun $run, ScrapeRunStatus $status, array $attributes = []): void
    {
        $run->fill([...$attributes, 'status' => $status, 'finished_at' => now()])->save();
    }

    /**
     * Read and remove the per-site report jobscraper.py writes next to its output.
     *
     * @return array{sites: ?array<string, array{jobs: int, errors: list<string>}>, unique_jobs: ?int}
     */
    private function readReport(string $path): array
    {
        if (! is_file($path)) {
            return ['sites' => null, 'unique_jobs' => null];
        }

        $report = json_decode((string) file_get_contents($path), true);
        File::delete($path);

        return [
            'sites' => is_array($report['sites'] ?? null) ? $report['sites'] : null,
            'unique_jobs' => isset($report['unique_jobs']) ? (int) $report['unique_jobs'] : null,
        ];
    }

    private function pruneOldFiles(string $outputDir): void
    {
        collect(File::glob($outputDir.'/jobs_*.json'))
            ->sortByDesc(fn (string $path) => filemtime($path))
            ->slice(config('jobscraper.keep_files'))
            ->each(function (string $json) {
                File::delete([$json, preg_replace('/\.json$/', '.csv', $json)]);
            });
    }
}
