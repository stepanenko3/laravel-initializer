<?php

namespace Stepanenko3\LaravelInitializer\Test\Fixtures;

use Illuminate\Support\ServiceProvider;

class FixtureServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->publishes([__DIR__ . '/publish/one.txt' => storage_path('app/published/one.txt')], 'one');
        $this->publishes([__DIR__ . '/publish/two.txt' => storage_path('app/published/two.txt')], 'two');
        // Its folder is a file: publishing fails.
        $this->publishes([__DIR__ . '/publish/three.txt' => storage_path('app/published/blocked/three.txt')], 'broken');
    }
}
