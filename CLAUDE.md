# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## What this is

A Laravel package (`paulohps/laravel-timeline`) providing a causer-agnostic activity timeline: a polymorphic `causer` morph instead of `user_id`, an abstract `TimelineEvent` base class (concrete events are implemented by consuming apps), a Livewire component for display, and framework-agnostic `lt-*` CSS classes. Modeled after the timeline in `~/Develop/DW/success-u` but generalized.

Supports PHP 8.3+, Laravel 12/13, Livewire 3.6/4.

## Commands

```bash
composer test                                  # run the Pest suite
vendor/bin/pest tests/Unit/TimelineManagerTest.php        # one file
vendor/bin/pest --filter "records an entry"               # one test by name
composer test:coverage                         # pest --coverage --min=100
```

**Coverage caveat:** the local `php` is a static herd-lite binary — it cannot load PCOV/Xdebug, so `composer test:coverage` fails locally with "no coverage driver". Run coverage in Docker instead:

```bash
docker run --rm -v "$PWD":/app -w /app php:8.4-cli bash -c \
  "pecl install pcov >/dev/null 2>&1 && docker-php-ext-enable pcov >/dev/null 2>&1 && php vendor/bin/pest --coverage --min=100"
```

100% line coverage of `src/` is a hard requirement — keep it when adding code. Coverage `source` is `src/` only (`phpunit.xml`); `database/` and views are excluded.

Laravel 12 (lowest supported deps) is verified with `composer update --prefer-lowest --prefer-stable && vendor/bin/pest` — run it before releases, then `composer update` to restore latest.

## Architecture

The flow: consumers define event classes → register them → record entries → entries render through their event handler.

- **`src/Timeline.php`** — singleton manager (also bound as `'timeline'`, facade at `src/Facades/Timeline.php`). Holds the key → event-class registry, resolves handlers (`event()`), and writes entries (`record()`), merging request context (ip / user_agent / url, overridable via `resolveContextUsing()`) into `metadata`. Unregistered keys resolve to `Events/UnknownEvent` (humanized label) so old rows never break rendering; `record()` special-cases `UnknownEvent` to store the raw key.
- **`src/Events/TimelineEvent.php`** — abstract base, the package's core extension point. Only `label()` is abstract. `key()` (static) is the stored type string, defaulting to snake-cased class basename. Presentation (`icon()`, `color()`, `detail()`, `navigation()`) feeds `render()`, which renders the `timeline::item` view. `enabled()` reads `config('timeline.enabled.{key}', true)` — the kill switch checked on every write.
- **`src/Models/TimelineEntry.php`** — Eloquent model. `causer` and `subject` are both `morphTo`; `type` holds the event key; `metadata` is a JSON cast. Table name comes from `config('timeline.table')` unless a subclass sets `$table`. The model class itself is swappable via `config('timeline.model')` — the trait, manager and Livewire component all resolve it from there, so never reference `TimelineEntry::class` directly in queries; use `app(Timeline::class)->entryModel()`.
- **`src/Concerns/HasTimeline.php`** — trait for causer models: `timelineEntries()` (MorphMany, newest first) + `recordTimelineEvent()`.
- **`src/Commands/`** — `make:timeline-event` (GeneratorCommand; stub in `stubs/`, overridable by an app-published `stubs/timeline-event.stub`; returns explicit FAILURE when the class exists, unlike stock generators) and `timeline:prune` (cutoff from `--days` or `config('timeline.prune_days')`, fails when neither is set).
- **`src/Livewire/Timeline.php`** — the display component (registered as `timeline`). Filter chips per registered event, day grouping (done in the blade view), URL-synced `?event[]=` filters guarded against invalid keys, pagination under the `timelinePage` page name (custom name so it can't clash with a host page's paginator — `resetPage('timelinePage')` must always pass it).
- **`resources/views/`** — `livewire/timeline.blade.php` (component shell) and `item.blade.php` (single row, rendered by `TimelineEvent::render()`). All markup uses `lt-*` classes; those class names and the CSS custom properties in `resources/css/timeline.css` are public API — renaming them is a breaking change. `icon()` output is rendered unescaped (`{!! !!}`) by design.

## Testing setup

Orchestra Testbench with in-memory SQLite. `tests/TestCase.php` registers fixture events through `config('timeline.events')` (which also exercises the provider's auto-registration) and creates `users`/`articles` tables inline; the package migration is executed by `require`-ing `database/migrations/create_timeline_entries_table.php` directly. Fixture models/events live in `tests/Fixtures/`. Livewire components are tested with `Livewire::test()` — no routes needed.

Two gotchas encountered here: Symfony's `Request::create()` injects a default `User-Agent: Symfony` (pass `'HTTP_USER_AGENT' => ''` to suppress); factories run unguarded, so `causer_*`/`subject_*`/`created_at` states work despite the narrow `$fillable`.
