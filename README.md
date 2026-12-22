# Laravel Initializer

[![Latest Version on Packagist](https://img.shields.io/packagist/v/stepanenko3/laravel-initializer.svg?style=flat-square)](https://packagist.org/packages/stepanenko3/laravel-initializer)
[![Total Downloads](https://img.shields.io/packagist/dt/stepanenko3/laravel-initializer.svg?style=flat-square)](https://packagist.org/packages/stepanenko3/laravel-initializer)
[![License](https://poser.pugx.org/stepanenko3/laravel-initializer/license)](https://packagist.org/packages/stepanenko3/laravel-initializer)

![screenshot of tool](screenshots/tool.png)

## Description

Write the steps that install or update your application (artisan commands, shell commands, jobs,
published assets) as one artisan command. Every step is shown with its time and result; a failed step
does not stop the others, and the command fails at the end with the list of errors.

## Requirements

- PHP 8.2+
- Laravel 12 or 13

## Installation

```bash
composer require stepanenko3/laravel-initializer
```

## Usage

Create a command that extends `AbstractInitializeCommand`, and list the steps in `commands()`:

```php
namespace App\Console\Commands;

use Stepanenko3\LaravelInitializer\Console\Commands\AbstractInitializeCommand;
use Stepanenko3\LaravelInitializer\Contracts\Runner;
use Stepanenko3\LaravelInitializer\Jobs\MakeCronTask;
use Stepanenko3\LaravelInitializer\Jobs\Supervisor\MakeQueueSupervisorConfig;

class Install extends AbstractInitializeCommand
{
    protected $signature = 'app:install';

    protected $description = 'Install the application';

    protected function title(): string
    {
        return 'Installation';
    }

    protected function commands(Runner $run, string $env): void
    {
        $run
            ->external('composer', 'install', '--no-dev')
            ->artisan('key:generate', ['--force' => true])
            ->artisan('migrate', ['--force' => true])
            ->publishTag('laravel-assets')
            ->publish([\Laravel\Horizon\HorizonServiceProvider::class => 'horizon-assets'])
            ->callable(fn () => cache()->flush())
            ->when($env === 'production', fn (Runner $run) => $run
                ->dispatchNow(new MakeCronTask())
                ->dispatchNow(new MakeQueueSupervisorConfig()))
            ->choice('Seed the database?', [
                'yes' => fn (Runner $run) => $run->artisan('db:seed', ['--force' => true]),
                'no' => null,
            ]);
    }
}
```

Steps:

| Method | Runs |
| --- | --- |
| `artisan($command, $arguments)` | an artisan command; fails on a non-zero exit code |
| `external($command, ...$arguments)` | a process; with no arguments, `$command` is a shell command line |
| `callable($callable, ...$arguments)` | a callable; returning `false` fails the step |
| `dispatch($job)`, `dispatchNow($job)` | a job; a job that returns a positive integer fails the step |
| `publish($providers, $force)`, `publishForce($providers)` | `vendor:publish --provider`; an array maps providers to tags |
| `publishTag($tags, $force)`, `publishTagForce($tags)` | `vendor:publish --tag` |
| `when()`, `unless()` | steps for a condition |
| `choice($question, $choices)` | asks, then runs the callback of the answer |

Jobs included:

- `MakeCronTask`: adds `schedule:run` to the crontab of the current user, once.
- `MakeQueueSupervisorConfig`, `MakeSocketSupervisorConfig`: write a supervisor program
  (by default to `/etc/supervisor/conf.d/`; pass params, a file name and a path to change it).
- `MakeEchoServerConfig`: writes `laravel-echo-server.json`.

### Changelog

Please see [CHANGELOG](CHANGELOG.md) for more information on what has changed recently.

## Contributing

Please see [CONTRIBUTING](CONTRIBUTING.md) for details.

## Credits

- [Artem Stepanenko](https://github.com/stepanenko3)

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.
