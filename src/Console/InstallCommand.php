<?php

namespace LaravelAccess\Console;

use Illuminate\Console\Command;

class InstallCommand extends Command
{
    protected $signature = 'access:install {--force : Overwrite existing published files}';

    protected $description = 'Publish the access config and migrations';

    public function handle(): int
    {
        $this->call('vendor:publish', [
            '--tag' => 'access-config',
            '--force' => $this->option('force'),
        ]);

        $this->call('vendor:publish', [
            '--tag' => 'access-migrations',
            '--force' => $this->option('force'),
        ]);

        $this->components->info('Access package installed. Run php artisan migrate next.');

        return self::SUCCESS;
    }
}
