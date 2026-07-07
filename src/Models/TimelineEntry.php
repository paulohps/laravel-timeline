<?php

namespace Paulohps\Timeline\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Paulohps\Timeline\Database\Factories\TimelineEntryFactory;
use Paulohps\Timeline\Events\TimelineEvent;
use Paulohps\Timeline\Timeline;

/**
 * A stored record on a causer's timeline. The `type` column holds the
 * {@see TimelineEvent} key that knows how to present it; `causer` is the
 * model the timeline belongs to and `subject` the optional model the event
 * is about.
 *
 * @property string $type
 * @property array<string, mixed>|null $metadata
 */
class TimelineEntry extends Model
{
    /** @use HasFactory<TimelineEntryFactory> */
    use HasFactory;

    protected $fillable = ['type', 'metadata'];

    public function getTable(): string
    {
        return $this->table ?? config('timeline.table', 'timeline_entries');
    }

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
        ];
    }

    /**
     * The model this timeline entry belongs to (a User, a Team, an Order, …).
     */
    public function causer(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * The optional model this entry is about. Null for events without a
     * target, such as login/logout.
     */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * The handler that knows how to present this entry.
     */
    public function event(): TimelineEvent
    {
        return app(Timeline::class)->event($this->type);
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeForCauser(Builder $query, Model $causer): Builder
    {
        return $query->whereMorphedTo('causer', $causer);
    }

    /**
     * @param  Builder<self>  $query
     * @param  string|array<int, string>  $keys
     */
    public function scopeOfType(Builder $query, string|array $keys): Builder
    {
        return $query->whereIn('type', (array) $keys);
    }

    protected static function newFactory(): TimelineEntryFactory
    {
        return TimelineEntryFactory::new();
    }
}
