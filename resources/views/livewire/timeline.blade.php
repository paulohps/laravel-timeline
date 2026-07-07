<div class="lt-timeline">
    @if($filterable && count($this->availableTypes) > 0)
        <div class="lt-filters">
            <button
                type="button"
                wire:click="clearTypes"
                @class(['lt-filter', 'lt-filter--active' => $this->activeTypes === []])
            >{{ __('timeline::timeline.all') }}</button>

            @foreach($this->availableTypes as $key => $event)
                <button
                    type="button"
                    wire:click="toggleType('{{ $key }}')"
                    @class(['lt-filter', 'lt-filter--active' => in_array($key, $this->activeTypes, true)])
                >{{ $event->label() }}</button>
            @endforeach
        </div>
    @endif

    @if($this->entries->isEmpty())
        <div class="lt-empty">{{ __('timeline::timeline.empty') }}</div>
    @else
        <div class="lt-entries">
            @foreach($this->entries->getCollection()->groupBy(fn ($entry) => $entry->created_at->format('Y-m-d')) as $date => $dayEntries)
                @php
                    $day = \Illuminate\Support\Carbon::parse($date);
                    $dayLabel = $day->isToday()
                        ? __('timeline::timeline.today')
                        : ($day->isYesterday()
                            ? __('timeline::timeline.yesterday')
                            : $day->translatedFormat(config('timeline.date_format', 'F j')));
                @endphp

                <div class="lt-day">
                    <span class="lt-day__label">{{ $dayLabel }}</span>
                    <span class="lt-day__line" aria-hidden="true"></span>
                    <span class="lt-day__count">{{ $dayEntries->count() }}</span>
                </div>

                @foreach($dayEntries as $entry)
                    <div class="lt-entry">
                        @unless($loop->last)
                            <span class="lt-entry__connector" aria-hidden="true"></span>
                        @endunless
                        {!! $entry->event()->render($entry) !!}
                    </div>
                @endforeach
            @endforeach
        </div>

        <div class="lt-footer">
            <span class="lt-footer__info">
                {{ __('timeline::timeline.showing', [
                    'first' => $this->entries->firstItem() ?? 0,
                    'last' => $this->entries->lastItem() ?? 0,
                    'total' => $this->entries->total(),
                ]) }}
            </span>

            @if($this->entries->hasPages())
                <nav class="lt-pagination">
                    <button
                        type="button"
                        class="lt-pagination__button"
                        wire:click="previousPage('timelinePage')"
                        @disabled($this->entries->onFirstPage())
                    >{{ __('timeline::timeline.previous') }}</button>
                    <button
                        type="button"
                        class="lt-pagination__button"
                        wire:click="nextPage('timelinePage')"
                        @disabled(! $this->entries->hasMorePages())
                    >{{ __('timeline::timeline.next') }}</button>
                </nav>
            @endif
        </div>
    @endif
</div>
