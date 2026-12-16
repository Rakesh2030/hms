<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Console\ConfirmableTrait;

class HmsMaintainCommand extends Command
{
    use ConfirmableTrait;

    /**
     * The name and signature of the console command.
     */
    protected $signature = 'hms:maintain
        {--clear-cache : Clear compiled config, route, view, and event caches}
        {--storage-link : Create the public storage symlink if missing}
        {--seed : Run DatabaseSeeder (blocked in production unless confirmed or --force)}
        {--force : Force seeding to run when in production}';

    /**
     * The console command description.
     */
    protected $description = 'Run authorized HMS maintenance tasks safely from the CLI';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $clearCache = (bool) $this->option('clear-cache');
        $storageLink = (bool) $this->option('storage-link');
        $seed = (bool) $this->option('seed');

        // Default to safe cache + storage link tasks when no flag is specified.
        if (! $clearCache && ! $storageLink && ! $seed) {
            $clearCache = true;
            $storageLink = true;
        }

        if ($clearCache) {
            $this->call('optimize:clear');
        }

        if ($storageLink && ! file_exists(public_path('storage'))) {
            $this->call('storage:link');
        }

        if ($seed) {
            if ($this->getLaravel()->environment('production') && ! $this->option('force')) {
                $this->error('Refusing to run database seeder in production without --force.');

                return self::FAILURE;
            }

            if (! $this->confirmToProceed()) {
                return self::FAILURE;
            }

            $this->call('db:seed', ['--force' => true]);
        }

        $this->info('HMS maintenance completed.');

        return self::SUCCESS;
    }
}
