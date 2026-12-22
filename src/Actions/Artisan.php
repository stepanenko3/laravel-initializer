<?php

namespace Stepanenko3\LaravelInitializer\Actions;

use Illuminate\Console\Command;

class Artisan extends Action
{
    public function __construct(
        Command $artisanCommand,
        private string $command,
        private array $arguments = [],
    ) {
        parent::__construct($artisanCommand);
    }

    public function title(): string
    {
        $application = $this->getArtisanCommnad()->getApplication();

        // An unknown command fails when it runs; the title must not throw.
        $about = $application?->has($this->command)
            ? $application->find($this->command)->getDescription()
            : '';

        return "<comment>artisan</comment> {$this->command}" . ($about ? " ({$about})" : '');
    }

    public function run(): bool
    {
        return !$this->getArtisanCommnad()->callSilent($this->command, $this->arguments);
    }
}
