<?php

namespace Paulohps\Timeline\Events;

use Illuminate\Support\Str;
use Paulohps\Timeline\Timeline;

/**
 * Fallback handler for stored entries whose type is no longer registered
 * (the event class was removed or renamed without a data migration). Renders
 * a humanized version of the raw key so old timelines keep working.
 *
 * @see Timeline::event()
 */
class UnknownEvent extends TimelineEvent
{
    public function __construct(protected string $rawKey) {}

    public function rawKey(): string
    {
        return $this->rawKey;
    }

    public function label(): string
    {
        return Str::headline($this->rawKey);
    }
}
