<?php

namespace Stepanenko3\LaravelInitializer\Test\Fixtures;

use Illuminate\Foundation\Bus\Dispatchable;

class CountJob
{
    use Dispatchable;

    public static int $handled = 0;

    public function __construct(
        private int $result = 0,
    ) {}

    // A job that returns a positive int is reported as failed.
    public function handle(): int
    {
        static::$handled++;

        return $this->result;
    }
}
