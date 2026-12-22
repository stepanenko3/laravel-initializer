<?php

namespace Stepanenko3\LaravelInitializer\Test\Fixtures;

use Closure;
use Stepanenko3\LaravelInitializer\Console\Commands\AbstractInitializeCommand;
use Stepanenko3\LaravelInitializer\Contracts\Runner;

class InstallCommand extends AbstractInitializeCommand
{
    /** The steps of the test that runs the command. */
    public static ?Closure $steps = null;

    protected $signature = 'app:install';

    protected $description = 'Install the application';

    protected function commands(Runner $run, string $env): void
    {
        (static::$steps)($run, $env);
    }

    protected function title(): string
    {
        return 'Installation';
    }
}
