<?php

namespace Paulohps\Timeline\Commands;

use Illuminate\Console\GeneratorCommand;
use Illuminate\Support\Str;
use Symfony\Component\Console\Input\InputOption;

/**
 * Generates a TimelineEvent subclass in the app's Timeline namespace and
 * reminds the developer to register it. Ships a minimal stub (only `label()`
 * is required); publish `stubs/timeline-event.stub` to change it.
 */
class MakeTimelineEventCommand extends GeneratorCommand
{
    protected $name = 'make:timeline-event';

    protected $description = 'Create a new timeline event class';

    protected $type = 'Timeline event';

    public function handle(): int
    {
        if (parent::handle() === false) {
            return self::FAILURE;
        }

        $this->components->info(sprintf(
            'Register it by adding %s::class to the "events" array in config/timeline.php.',
            $this->qualifyClass($this->getNameInput()),
        ));

        return self::SUCCESS;
    }

    protected function getStub(): string
    {
        return $this->resolveStubPath('timeline-event.stub');
    }

    /**
     * Prefer a stub the app published to `stubs/` over the package default.
     */
    protected function resolveStubPath(string $stub): string
    {
        $customPath = $this->laravel->basePath('stubs/'.$stub);

        return file_exists($customPath) ? $customPath : __DIR__.'/../../stubs/'.$stub;
    }

    protected function getDefaultNamespace($rootNamespace): string
    {
        return $rootNamespace.'\Timeline';
    }

    protected function buildClass($name): string
    {
        $label = Str::headline(class_basename($name));

        return str_replace('{{ label }}', $label, parent::buildClass($name));
    }

    protected function getOptions(): array
    {
        return [
            ['force', 'f', InputOption::VALUE_NONE, 'Create the class even if the event already exists'],
        ];
    }
}
