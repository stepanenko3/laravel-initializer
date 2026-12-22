<?php

namespace Stepanenko3\LaravelInitializer\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Foundation\Bus\Dispatchable;
use RuntimeException;

class MakeCronTask
{
    use Dispatchable;
    use Queueable;

    /**
     * Execute the job.
     */
    public function handle(): string
    {
        $task = '* * * * * cd ' . escapeshellarg(base_path()) . ' && php artisan schedule:run >> /dev/null 2>&1';

        // Running it again does not add the same line twice; a path with spaces is quoted.
        exec(
            '(crontab -l 2>/dev/null | grep -vxF ' . escapeshellarg($task) . '; echo ' . escapeshellarg($task) . ') | crontab -',
            $output,
            $exitCode,
        );

        if ($exitCode !== 0) {
            throw new RuntimeException('Could not update the crontab (exit code ' . $exitCode . ').');
        }

        return 'Base cron task for scheduling work created. Task: ' . $task;
    }
}
