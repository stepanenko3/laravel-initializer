<?php

namespace Stepanenko3\LaravelInitializer\Test;

use ArrayObject;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Stepanenko3\LaravelInitializer\Contracts\Runner;
use Stepanenko3\LaravelInitializer\Test\Fixtures\CountJob;
use Stepanenko3\LaravelInitializer\Test\Fixtures\FixtureServiceProvider;
use TypeError;

class InitializerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        File::deleteDirectory(storage_path('app/published'));
        CountJob::$handled = 0;
    }

    #[Test]
    public function it_runs_every_step_and_succeeds(): void
    {
        $this->command('demo:ok {name}', function ($name): void {
            File::put(storage_path('app/demo.txt'), $name);
        })->describe('Demo command');
        $calls = [];

        $this->install(function (Runner $run, string $env) use (&$calls) {
            return $run
                ->artisan('demo:ok', ['name' => $env])
                ->callable(function (string $value) use (&$calls): void {
                    $calls[] = $value;
                }, 'called')
                ->external('php', '-r', 'exit(0);')
                ->external('echo shell')
                ->dispatch(new CountJob())
                ->dispatchNow(new CountJob())
                ->publishTag('one');
        })
            ->expectsOutputToContain('artisan demo:ok (Demo command)')
            ->expectsOutputToContain('bash php -r exit(0);')
            ->expectsOutputToContain('dispatch ' . CountJob::class)
            ->expectsOutputToContain('Installation done!')
            ->assertSuccessful()
            ->run();

        $this->assertSame('local', File::get(storage_path('app/demo.txt')));
        $this->assertSame(['called'], $calls);
        $this->assertSame(2, CountJob::$handled);
        $this->assertFileExists(storage_path('app/published/one.txt'));
    }

    #[Test]
    public function failures_are_collected_and_the_command_fails(): void
    {
        $this->command('demo:fail', fn () => 1);

        $this->install(fn (Runner $run) => $run
            ->artisan('demo:fail')
            ->callable(fn () => throw new RuntimeException('Broken step'))
            // An Error (not an Exception) used to stop the whole command.
            ->callable(fn () => throw new TypeError('Wrong type'))
            ->callable(fn () => false)
            ->external('php', '-r', 'fwrite(STDERR, "disk full"); exit(3);')
            ->dispatchNow(new CountJob(5))
            ->callable(fn () => true))
            ->expectsOutputToContain('Installation done with [3] errors:')
            ->expectsOutputToContain('RuntimeException: Broken step')
            ->expectsOutputToContain('TypeError: Wrong type')
            ->expectsOutputToContain('RuntimeException: disk full')
            ->assertFailed()
            ->run();
    }

    #[Test]
    public function publishing_many_tags_or_providers(): void
    {
        $this->install(fn (Runner $run) => $run
            ->publish([FixtureServiceProvider::class => 'one'])
            ->publishTag(['two']))
            ->expectsOutputToContain('Provider [' . FixtureServiceProvider::class . '] Tag [one]')
            ->expectsOutputToContain('Tag [two]')
            ->assertSuccessful()
            ->run();

        $this->assertFileExists(storage_path('app/published/one.txt'));
        $this->assertFileExists(storage_path('app/published/two.txt'));
    }

    #[Test]
    public function a_failed_publish_fails_the_command_even_when_a_later_one_succeeds(): void
    {
        File::ensureDirectoryExists(storage_path('app/published'));
        File::put(storage_path('app/published/blocked'), 'a file, not a folder');

        $this->install(fn (Runner $run) => $run
            ->publishTag(['broken', 'two'])
            ->publish([FixtureServiceProvider::class => 'one']))
            ->expectsOutputToContain('Installation done with [1] error:')
            ->assertFailed()
            ->run();

        $this->assertFileExists(storage_path('app/published/two.txt'));
        $this->assertFileExists(storage_path('app/published/one.txt'));
    }

    #[Test]
    public function choice_runs_the_callback_of_the_chosen_option(): void
    {
        $chosen = null;

        $this->install(function (Runner $run) use (&$chosen) {
            return $run->choice('Which database?', [
                'sqlite' => function (Runner $run, string $choice) use (&$chosen) {
                    $chosen = $choice;

                    return $run->callable(fn () => true);
                },
                'mysql' => fn () => null,
            ]);
        })
            ->expectsChoice('Which database?', 'sqlite', ['sqlite', 'mysql'])
            ->assertSuccessful()
            ->run();

        $this->assertSame('sqlite', $chosen);
    }

    #[Test]
    public function steps_can_be_conditional(): void
    {
        $ran = new ArrayObject();

        $this->install(fn (Runner $run, string $env) => $run
            ->when($env === 'production', fn (Runner $run) => $run->callable(fn () => $ran->append('production')))
            ->unless($env === 'production', fn (Runner $run) => $run->callable(fn () => $ran->append('local'))))
            ->assertSuccessful()
            ->run();

        $this->assertSame(['local'], $ran->getArrayCopy());
    }

    #[Test]
    public function an_unknown_artisan_command_fails_its_step_only(): void
    {
        $this->install(fn (Runner $run) => $run
            ->artisan('no:such-command')
            ->publishTag('two'))
            ->expectsOutputToContain('artisan no:such-command')
            ->expectsOutputToContain('Installation done with [1] error:')
            ->assertFailed()
            ->run();

        $this->assertFileExists(storage_path('app/published/two.txt'));
    }
}
