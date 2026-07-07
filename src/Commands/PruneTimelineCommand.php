<?php

namespace Paulohps\Timeline\Commands;

use Illuminate\Console\Command;
use Paulohps\Timeline\Timeline;

/**
 * Deletes timeline entries older than a cutoff. Schedule it (e.g. daily) to
 * keep the table from growing forever:
 *
 *     Schedule::command('timeline:prune')->daily();
 *
 * The cutoff comes from `--days` or, when omitted, `config('timeline.prune_days')`.
 */
class PruneTimelineCommand extends Command
{
    protected $signature = 'timeline:prune
        {--days= : Delete entries older than this many days (defaults to config timeline.prune_days)}
        {--type=* : Only prune entries of these event keys}';

    protected $description = 'Delete timeline entries older than the configured number of days';

    public function handle(Timeline $timeline): int
    {
        $days = $this->option('days') ?? config('timeline.prune_days');

        if ($days === null) {
            $this->components->error('Pass --days or set timeline.prune_days in the config.');

            return self::FAILURE;
        }

        $types = $this->option('type');

        $deleted = $timeline->entryModel()::query()
            ->where('created_at', '<', now()->subDays((int) $days))
            ->when($types !== [], fn ($query) => $query->ofType($types))
            ->delete();

        $this->components->info("Pruned {$deleted} timeline ".str('entry')->plural($deleted).'.');

        return self::SUCCESS;
    }
}
