<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;

#[Signature('jobs:scrape
    {--sites= : Comma separated scraper sites (defaults to config/jobscraper.php)}
    {--queries= : Comma separated search queries (empty = broad IT sweep)}
    {--location= : Location to search}
    {--pages= : Result pages per site/query}
    {--no-import : Only scrape, do not import}')]
#[Description('Run jobscraper.py and import the results')]
class ScrapeJobs extends Command
{
    public function handle(): int
    {
        $outputDir = config('jobscraper.output_dir');
        File::ensureDirectoryExists($outputDir);
        $outPrefix = $outputDir.DIRECTORY_SEPARATOR.'jobs_'.now()->format('Ymd_His');

        $queries = $this->option('queries') ?? config('jobscraper.queries');
        $location = $this->option('location') ?? config('jobscraper.location');

        $command = [
            ...preg_split('/\s+/', trim(config('jobscraper.python'))),
            config('jobscraper.script'),
            ...($queries ? ['-q', $queries] : ['-q', (string) config('jobscraper.priority_queries'), '--all-it']),
            '--sites', $this->option('sites') ?? config('jobscraper.sites'),
            '--pages', (string) ($this->option('pages') ?? config('jobscraper.pages')),
            '--out', $outPrefix,
            ...($location ? ['-l', $location] : []),
        ];

        $this->info('Running scraper: '.implode(' ', $command));

        $result = Process::timeout(config('jobscraper.timeout_seconds'))
            ->env([
                'PYTHONIOENCODING' => 'utf-8',
                'PYTHONUNBUFFERED' => '1',
                ...array_filter(config('jobscraper.api_keys'), fn (?string $key) => filled($key)),
            ])
            ->path(base_path())
            ->run($command, fn (string $type, string $output) => $this->output->write($output));

        if (! is_file($outPrefix.'.json')) {
            Log::error('Job scraper produced no output', ['exit' => $result->exitCode(), 'error' => $result->errorOutput()]);
            $this->error('Scraper produced no output (exit code '.$result->exitCode().').');

            return self::FAILURE;
        }

        $this->pruneOldFiles($outputDir);

        if ($this->option('no-import')) {
            return self::SUCCESS;
        }

        return $this->call('jobs:import', ['file' => $outPrefix.'.json']);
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
