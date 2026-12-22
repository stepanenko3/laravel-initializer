<?php

namespace Stepanenko3\LaravelInitializer\Test;

use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\Test;
use Stepanenko3\LaravelInitializer\Jobs\MakeCronTask;
use Stepanenko3\LaravelInitializer\Jobs\MakeEchoServerConfig;
use Stepanenko3\LaravelInitializer\Jobs\Supervisor\MakeQueueSupervisorConfig;
use Stepanenko3\LaravelInitializer\Jobs\Supervisor\MakeSocketSupervisorConfig;

class JobsTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dir = sys_get_temp_dir() . '/initializer-' . uniqid();
        File::ensureDirectoryExists($this->dir);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dir);

        parent::tearDown();
    }

    #[Test]
    public function it_writes_a_queue_supervisor_config(): void
    {
        // The path without a trailing slash used to give ".../confqueue.conf".
        $message = (new MakeQueueSupervisorConfig([], '', $this->dir))->handle();

        $file = "{$this->dir}/my-shop-queue.conf";
        $this->assertSame("Supervisor config file created. Path: {$file}", $message);
        $config = File::get($file);
        $this->assertStringStartsWith('[program:my-shop-queue]' . PHP_EOL, $config);
        $this->assertStringContainsString('command=php artisan queue:work --sleep=3 --tries=3' . PHP_EOL, $config);
        $this->assertStringContainsString('numprocs=3' . PHP_EOL, $config);
        $this->assertStringContainsString('autostart=true' . PHP_EOL, $config);
        $this->assertStringContainsString('directory=' . base_path() . PHP_EOL, $config);
        $this->assertStringContainsString('stdout_logfile=' . storage_path('logs/my-shop-queue.log'), $config);
    }

    #[Test]
    public function it_writes_a_socket_supervisor_config_with_custom_params(): void
    {
        (new MakeSocketSupervisorConfig(['command' => 'node server.js', 'autostart' => false], 'socket.conf', $this->dir . '/'))->handle();

        $config = File::get("{$this->dir}/socket.conf");
        $this->assertStringStartsWith('[program:my-shop-socket]', $config);
        $this->assertStringContainsString('command=node server.js', $config);
        $this->assertStringContainsString('autostart=false', $config);
    }

    #[Test]
    public function a_folder_that_cannot_be_written_fails_the_job(): void
    {
        $this->expectException(\Throwable::class);

        (new MakeQueueSupervisorConfig([], '', $this->dir . '/missing/folder'))->handle();
    }

    #[Test]
    public function it_writes_the_echo_server_config(): void
    {
        $this->app->setBasePath($this->dir);

        (new MakeEchoServerConfig(['port' => 6002]))->handle();

        $config = json_decode(File::get("{$this->dir}/laravel-echo-server.json"), true);
        $this->assertSame(6002, $config['port']);
        $this->assertSame('/broadcasting/auth', $config['authEndpoint']);
    }

    #[Test]
    public function it_adds_the_scheduler_to_the_crontab_once(): void
    {
        // A fake crontab command that keeps the table in a file (and, like crontab, reads all input first).
        $table = "{$this->dir}/table";
        File::put("{$this->dir}/crontab", <<<SH
            #!/bin/sh
            if [ "\$1" = "-l" ]; then cat {$table} 2>/dev/null; exit 0; fi
            cat > {$table}.new && mv {$table}.new {$table}
            SH);
        chmod("{$this->dir}/crontab", 0o755);
        File::put($table, "0 3 * * * backup\n");
        $path = getenv('PATH');
        putenv("PATH={$this->dir}:{$path}");

        // A base path with a space.
        $this->app->setBasePath("{$this->dir}/my app");

        try {
            (new MakeCronTask())->handle();
            (new MakeCronTask())->handle();
        } finally {
            putenv("PATH={$path}");
        }

        $this->assertSame(
            "0 3 * * * backup\n* * * * * cd '{$this->dir}/my app' && php artisan schedule:run >> /dev/null 2>&1\n",
            File::get($table),
        );
    }
}
