<?php

namespace Paulohps\Timeline\Facades;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Facade;
use Paulohps\Timeline\Events\TimelineEvent;
use Paulohps\Timeline\Models\TimelineEntry;

/**
 * @method static \Paulohps\Timeline\Timeline register(string|array $events)
 * @method static array<string, class-string<TimelineEvent>> events()
 * @method static bool has(string $key)
 * @method static TimelineEvent event(string $keyOrClass)
 * @method static TimelineEntry|null record(Model $causer, TimelineEvent|string $event, ?Model $subject = null, array $metadata = [])
 * @method static \Paulohps\Timeline\Timeline resolveContextUsing(?Closure $resolver)
 * @method static array<string, mixed> context()
 * @method static class-string<TimelineEntry> entryModel()
 *
 * @see \Paulohps\Timeline\Timeline
 */
class Timeline extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Paulohps\Timeline\Timeline::class;
    }
}
