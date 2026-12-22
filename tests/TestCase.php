<?php

namespace Stepanenko3\LaravelInitializer\Test;

use Closure;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Console\ClosureCommand;
use Illuminate\Testing\PendingCommand;
use Orchestra\Testbench\TestCase as Orchestra;
use Stepanenko3\LaravelInitializer\InitializerServiceProvider;
use Stepanenko3\LaravelInitializer\Test\Fixtures\FixtureServiceProvider;
use Stepanenko3\LaravelInitializer\Test\Fixtures\InstallCommand;

abstract class TestCase extends Orchestra
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->app[Kernel::class]->registerCommand(new InstallCommand());
    }

    protected function getPackageProviders($app): array
    {
        return [InitializerServiceProvider::class, FixtureServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.name', 'My Shop');
        $app['config']->set('app.env', 'local');
    }

    /** A closure command, registered on the console application that already exists. */
    protected function command(string $signature, Closure $callback): ClosureCommand
    {
        $command = new ClosureCommand($signature, $callback);
        $command->setLaravel($this->app);
        $this->app[Kernel::class]->registerCommand($command);

        return $command;
    }

    /** Run app:install with the given steps. */
    protected function install(callable $steps): PendingCommand
    {
        InstallCommand::$steps = Closure::fromCallable($steps);

        return $this->artisan('app:install');
    }
}
