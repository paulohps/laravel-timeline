{{--
    A single row on a timeline. Rendered by TimelineEvent::render(), which
    computes the variables below; reusable on its own via
    view('timeline::item', [...]).

    Available variables:
    - $entry       \Paulohps\Timeline\Models\TimelineEntry
    - $icon        ?string  inline HTML for the marker (unescaped)
    - $color       string   marker color token (lt-item__marker--{color})
    - $title       string
    - $detail      ?string
    - $time        ?\Illuminate\Support\Carbon
    - $navigation  list<array{label: string, href: string}>
--}}
<div class="lt-item">
    <div class="lt-item__marker lt-item__marker--{{ $color ?? 'default' }}">
        @if(! empty($icon))
            {!! $icon !!}
        @endif
    </div>
    <div class="lt-item__body">
        <div class="lt-item__header">
            <span class="lt-item__title">{{ $title }}</span>
            <span class="lt-item__meta">
                @if($time ?? null)
                    <time class="lt-item__time" datetime="{{ $time->toIso8601String() }}">
                        {{ $time->format(config('timeline.time_format', 'H:i')) }}
                    </time>
                @endif
                @if(! empty($navigation))
                    <details class="lt-item__nav">
                        <summary class="lt-item__nav-toggle" aria-label="{{ __('timeline::timeline.open_menu') }}">&#8943;</summary>
                        <div class="lt-item__nav-menu">
                            @foreach($navigation as $link)
                                <a class="lt-item__nav-link" href="{{ $link['href'] }}">{{ $link['label'] }}</a>
                            @endforeach
                        </div>
                    </details>
                @endif
            </span>
        </div>
        @if($detail ?? null)
            <div class="lt-item__detail">{{ $detail }}</div>
        @endif
    </div>
</div>
