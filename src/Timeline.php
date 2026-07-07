<?php

namespace Paulohps\Timeline;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Paulohps\Timeline\Events\TimelineEvent;
use Paulohps\Timeline\Events\UnknownEvent;
use Paulohps\Timeline\Models\TimelineEntry;

/**
 * Registry and recorder for timeline events.
 *
 * Consumers register their {@see TimelineEvent} subclasses (via the
 * `timeline.events` config or {@see register()}), then record entries through
 * {@see record()} — usually indirectly, via the `HasTimeline` trait or an
 * event's own `record()` method. Every write goes through the same gate
 * (the event's `enabled()` switch) and request-context capture.
 */
class Timeline
{
    /**
     * Registered event classes, keyed by their stable key.
     *
     * @var array<string, class-string<TimelineEvent>>
     */
    protected array $events = [];

    /**
     * Optional override for the request context merged into every entry.
     */
    protected ?Closure $contextResolver = null;

    /**
     * Register one or more event classes so their keys resolve back to them.
     *
     * @param  class-string<TimelineEvent>|array<int, class-string<TimelineEvent>>  $events
     */
    public function register(string|array $events): static
    {
        foreach ((array) $events as $event) {
            if (! is_subclass_of($event, TimelineEvent::class)) {
                throw new InvalidArgumentException("[{$event}] must extend ".TimelineEvent::class.'.');
            }

            $this->events[$event::key()] = $event;
        }

        return $this;
    }

    /**
     * All registered events, keyed by their stable key.
     *
     * @return array<string, class-string<TimelineEvent>>
     */
    public function events(): array
    {
        return $this->events;
    }

    public function has(string $key): bool
    {
        return isset($this->events[$key]);
    }

    /**
     * Resolve an event instance from its key or class name. Unknown keys fall
     * back to {@see UnknownEvent} so old entries whose event class was removed
     * still render instead of crashing the page.
     */
    public function event(string $keyOrClass): TimelineEvent
    {
        if (isset($this->events[$keyOrClass])) {
            return new $this->events[$keyOrClass];
        }

        if (is_subclass_of($keyOrClass, TimelineEvent::class)) {
            return new $keyOrClass;
        }

        return new UnknownEvent($keyOrClass);
    }

    /**
     * Record an event onto a causer's timeline. Returns null when the event
     * type is disabled. The subject is the optional model the event is about.
     *
     * @param  array<string, mixed>  $metadata  Extra metadata merged over the request context.
     */
    public function record(Model $causer, TimelineEvent|string $event, ?Model $subject = null, array $metadata = []): ?TimelineEntry
    {
        if (is_string($event)) {
            $event = $this->event($event);
        }

        if (! $event->enabled()) {
            return null;
        }

        $model = $this->entryModel();

        $entry = new $model([
            'type' => $event instanceof UnknownEvent ? $event->rawKey() : $event::key(),
            'metadata' => [...$this->context(), ...$metadata],
        ]);

        $entry->causer()->associate($causer);

        if ($subject !== null) {
            $entry->subject()->associate($subject);
        }

        $entry->save();

        return $entry;
    }

    /**
     * Replace the default request-context capture (ip, user agent, URL) with
     * your own. The closure receives the current request, or null when
     * recording outside an HTTP request (queue jobs, commands). Pass null to
     * restore the default.
     */
    public function resolveContextUsing(?Closure $resolver): static
    {
        $this->contextResolver = $resolver;

        return $this;
    }

    /**
     * The request context merged into every recorded entry.
     *
     * @return array<string, mixed>
     */
    public function context(): array
    {
        $request = $this->currentRequest();

        if ($this->contextResolver !== null) {
            return (array) call_user_func($this->contextResolver, $request);
        }

        if ($request === null) {
            return [];
        }

        return array_filter([
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'url' => $request->fullUrl(),
        ]);
    }

    /**
     * The configured entry model class.
     *
     * @return class-string<TimelineEntry>
     */
    public function entryModel(): string
    {
        return config('timeline.model', TimelineEntry::class);
    }

    protected function currentRequest(): ?Request
    {
        return app()->bound('request') ? app('request') : null;
    }
}
