<?php

use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Paulohps\Timeline\Facades\Timeline as TimelineFacade;
use Paulohps\Timeline\Timeline;
use Paulohps\Timeline\TimelineServiceProvider;

it('binds the timeline manager as a singleton with an alias', function () {
    expect(app(Timeline::class))->toBe(app(Timeline::class))
        ->and(app('timeline'))->toBe(app(Timeline::class));
});

it('resolves the facade to the manager', function () {
    expect(TimelineFacade::getFacadeRoot())->toBe(app(Timeline::class))
        ->and(TimelineFacade::has('user_logged_in'))->toBeTrue();
});

it('merges the package config', function () {
    expect(config('timeline.table'))->toBe('timeline_entries')
        ->and(config('timeline.per_page'))->toBe(25)
        ->and(config('timeline.date_format'))->toBe('F j')
        ->and(config('timeline.time_format'))->toBe('H:i');
});

it('loads the package views', function () {
    expect(View::exists('timeline::item'))->toBeTrue()
        ->and(View::exists('timeline::livewire.timeline'))->toBeTrue();
});

it('loads the package translations', function () {
    expect(__('timeline::timeline.all'))->toBe('All')
        ->and(__('timeline::timeline.empty'))->toBe('No activity yet');

    app()->setLocale('pt_BR');

    expect(__('timeline::timeline.all'))->toBe('Todos');
});

it('exposes every publish group', function () {
    foreach (['timeline-config', 'timeline-migrations', 'timeline-views', 'timeline-assets', 'timeline-translations'] as $tag) {
        expect(ServiceProvider::pathsToPublish(TimelineServiceProvider::class, $tag))
            ->not->toBeEmpty();
    }
});
