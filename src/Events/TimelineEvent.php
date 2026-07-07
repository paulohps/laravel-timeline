<?php

namespace Paulohps\Timeline\Events;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Paulohps\Timeline\Models\TimelineEntry;
use Paulohps\Timeline\Timeline;

/**
 * Base for a timeline event "type". Each concrete subclass represents one kind
 * of event recorded on a causer's timeline and owns everything the
 * type-specific knowledge requires:
 *
 * - how it presents itself ({@see label()}, {@see icon()}, {@see color()});
 * - the secondary detail line for a stored entry ({@see detail()});
 * - how a stored entry renders ({@see render()}, via the `timeline::item` view);
 * - how a new entry is written ({@see record()}).
 *
 * The stored `type` column holds the event's {@see key()}, so register every
 * subclass (config `timeline.events` or `Timeline::register()`) for stored
 * entries to resolve back to their handler.
 */
abstract class TimelineEvent
{
    /**
     * Stable storage/URL key for this type (e.g. `lesson_opened`). Defaults to
     * the snake-cased class basename; override it to decouple from the name.
     */
    public static function key(): string
    {
        return Str::snake(class_basename(static::class));
    }

    /**
     * Human-readable title shown as the timeline entry's main line.
     */
    abstract public function label(): string;

    /**
     * One-line explanation of what the event is and when it is recorded.
     * Useful next to on/off switches on a settings page.
     */
    public function description(): string
    {
        return '';
    }

    /**
     * Inline HTML for the timeline marker (an SVG, an emoji, a `<i>` tag from
     * your icon font, …). Rendered unescaped inside `.lt-item__marker`; return
     * null for a plain dot.
     */
    public function icon(): ?string
    {
        return null;
    }

    /**
     * Color token for the marker. The default stylesheet ships `default`,
     * `primary`, `success`, `info`, `warning` and `danger`; any other string
     * works if you style `.lt-item__marker--{color}` yourself.
     */
    public function color(): string
    {
        return 'default';
    }

    /**
     * Whether new entries of this type are currently recorded. Backed by the
     * `timeline.enabled.{key}` config switch, defaulting to on.
     */
    public function enabled(): bool
    {
        return (bool) config('timeline.enabled.'.static::key(), true);
    }

    /**
     * Secondary detail line for a stored entry. Defaults to the request
     * context captured at record time; content events typically override it
     * with the subject's title (see {@see subjectTitle()}).
     */
    public function detail(TimelineEntry $entry): ?string
    {
        return $this->contextDetail($entry);
    }

    /**
     * Where the entry's subject can be opened, as menu items rendered in the
     * entry's dropdown. Empty when the event has no navigable subject.
     *
     * @return list<array{label: string, href: string}>
     */
    public function navigation(TimelineEntry $entry): array
    {
        return [];
    }

    /**
     * Write an entry of this event onto the causer's timeline. Returns null
     * when the type is disabled.
     *
     * @param  array<string, mixed>  $metadata
     */
    public function record(Model $causer, ?Model $subject = null, array $metadata = []): ?TimelineEntry
    {
        return app(Timeline::class)->record($causer, $this, $subject, $metadata);
    }

    /**
     * Render a stored entry as the shared `timeline::item` view, passing the
     * params only this type knows how to compute. Publish the view to change
     * the markup for every event, or override this method for one event.
     */
    public function render(TimelineEntry $entry): View
    {
        return view('timeline::item', [
            'entry' => $entry,
            'icon' => $this->icon(),
            'color' => $this->color(),
            'title' => $this->label(),
            'detail' => $this->detail($entry),
            'time' => $entry->created_at,
            'navigation' => $this->navigation($entry),
        ]);
    }

    /**
     * Title of the subject, preferring a `title` snapshot stored in metadata
     * so the entry stays meaningful even if the subject is later renamed or
     * deleted.
     */
    protected function subjectTitle(TimelineEntry $entry): ?string
    {
        return $entry->metadata['title'] ?? $entry->subject?->title ?? null;
    }

    /**
     * The request context captured with the entry, as a single line. Uses the
     * `browser` and `os` keys when a custom context resolver provides them,
     * falling back to the raw `ip`.
     */
    protected function contextDetail(TimelineEntry $entry): ?string
    {
        $metadata = $entry->metadata ?? [];

        $line = collect([$metadata['browser'] ?? null, $metadata['os'] ?? null, $metadata['ip'] ?? null])
            ->filter()
            ->implode(' · ');

        return $line !== '' ? $line : null;
    }
}
