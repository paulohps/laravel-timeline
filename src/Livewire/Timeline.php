<?php

namespace Paulohps\Timeline\Livewire;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Paulohps\Timeline\Events\TimelineEvent;
use Paulohps\Timeline\Timeline as TimelineManager;

/**
 * Renders a causer's timeline: filter chips per registered event type, entries
 * grouped by day, and pagination. Mount it with the model whose timeline
 * should show:
 *
 *     <livewire:timeline :causer="$user" />
 *
 * Optional props: `per-page`, `filterable` (hide the chips) and `only`
 * (restrict to a subset of event keys).
 */
class Timeline extends Component
{
    use WithPagination;

    /** The model whose timeline is displayed. */
    public Model $causer;

    /**
     * Active event-key filters (empty = all), synced to the URL (?event[]=login).
     *
     * @var array<int, string>
     */
    #[Url(as: 'event')]
    public array $types = [];

    public ?int $perPage = null;

    /** Whether the filter chips are shown. */
    public bool $filterable = true;

    /**
     * Restrict the timeline to these event keys (empty = every registered
     * event). Also narrows the filter chips.
     *
     * @var array<int, string>
     */
    public array $only = [];

    public function toggleType(string $key): void
    {
        $this->types = in_array($key, $this->types, true)
            ? array_values(array_diff($this->types, [$key]))
            : [...$this->types, $key];

        $this->resetPage('timelinePage');
    }

    public function clearTypes(): void
    {
        $this->types = [];

        $this->resetPage('timelinePage');
    }

    /**
     * Event instances the component can show, keyed by event key.
     *
     * @return array<string, TimelineEvent>
     */
    #[Computed]
    public function availableTypes(): array
    {
        $manager = app(TimelineManager::class);

        return collect($manager->events())
            ->when($this->only !== [], fn ($events) => $events->only($this->only))
            ->map(fn (string $class, string $key) => $manager->event($key))
            ->all();
    }

    /**
     * Selected filters narrowed to available keys (guards arbitrary ?event[]
     * input from the URL).
     *
     * @return array<int, string>
     */
    #[Computed]
    public function activeTypes(): array
    {
        return array_values(array_intersect($this->types, array_keys($this->availableTypes)));
    }

    #[Computed]
    public function entries(): LengthAwarePaginator
    {
        $filters = $this->activeTypes ?: array_keys($this->availableTypes);

        return app(TimelineManager::class)->entryModel()::query()
            ->forCauser($this->causer)
            ->when(
                $this->activeTypes !== [] || $this->only !== [],
                fn ($query) => $query->ofType($filters),
            )
            ->with('subject')
            ->latest()
            ->latest('id')
            ->paginate($this->perPage ?? config('timeline.per_page', 25), pageName: 'timelinePage');
    }

    public function render(): View
    {
        return view('timeline::livewire.timeline');
    }
}
