<?php

namespace Paulohps\Timeline\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Paulohps\Timeline\Events\TimelineEvent;
use Paulohps\Timeline\Models\TimelineEntry;
use Paulohps\Timeline\Timeline;

/**
 * Gives any Eloquent model a timeline. Add it to the model that "causes" the
 * events — a User, a Team, an Order — then record with
 * `$model->recordTimelineEvent(...)` and display with the `<livewire:timeline>`
 * component.
 */
trait HasTimeline
{
    /**
     * Entries recorded on this model's timeline, newest first.
     */
    public function timelineEntries(): MorphMany
    {
        return $this->morphMany(app(Timeline::class)->entryModel(), 'causer')->latest()->latest('id');
    }

    /**
     * Record an event onto this model's timeline. Accepts an event instance,
     * class name or registered key. Returns null when the event is disabled.
     *
     * @param  array<string, mixed>  $metadata
     */
    public function recordTimelineEvent(TimelineEvent|string $event, ?Model $subject = null, array $metadata = []): ?TimelineEntry
    {
        return app(Timeline::class)->record($this, $event, $subject, $metadata);
    }
}
