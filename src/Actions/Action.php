<?php

namespace Stepanenko3\LaravelInitializer\Actions;

use Throwable;
use Illuminate\Console\Command;

abstract class Action
{
    protected ?string $errorMessage = null;

    protected bool $failed = false;

    public function __construct(
        private Command $artisanCommnad,
    ) {}

    public function __invoke(): bool
    {
        $this->getArtisanCommnad()
            ->writeOutput($this->title(), 'starting');

        $this->errorMessage = null;

        $failed = !(function () {
            try {
                return $this->run();
            } catch (Throwable $e) {
                // Any error (TypeError too) fails this step, not the whole command.
                $this->errorMessage = $e::class . ': ' . $e->getMessage();

                return false;
            }
        })();

        $this->failed = $failed;

        $this->getArtisanCommnad()
            ->writeOutput($this->title(), $failed ? 'failed' : 'success');

        return !$failed;
    }

    public function failed(): bool
    {
        return $this->failed;
    }

    public function errorMessage(): ?string
    {
        return $this->errorMessage;
    }

    abstract public function title(): string;

    abstract public function run(): bool;

    public function getArtisanCommnad(): Command
    {
        return $this->artisanCommnad;
    }
}
