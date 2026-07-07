<?php

use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Paulohps\Timeline\Livewire\Timeline as TimelineComponent;
use Paulohps\Timeline\Models\TimelineEntry;
use Paulohps\Timeline\Tests\Fixtures\Article;
use Paulohps\Timeline\Tests\Fixtures\User;

function makeUser(string $name = 'Paulo'): User
{
    return User::create(['name' => $name]);
}

it('renders the causer entries only', function () {
    $paulo = makeUser();
    $ana = makeUser('Ana');

    $paulo->recordTimelineEvent('user_logged_in');
    $ana->recordTimelineEvent('article_viewed', Article::create(['title' => 'Not yours']), ['title' => 'Not yours']);

    Livewire::test(TimelineComponent::class, ['causer' => $paulo])
        ->assertSee('Logged in')
        ->assertDontSee('Not yours')
        ->assertSee('lt-timeline');
});

it('shows the empty state when there are no entries', function () {
    Livewire::test(TimelineComponent::class, ['causer' => makeUser()])
        ->assertSee('No activity yet')
        ->assertSee('lt-empty');
});

it('lists a filter chip per registered event', function () {
    Livewire::test(TimelineComponent::class, ['causer' => makeUser()])
        ->assertSee('All')
        ->assertSee('Logged in')
        ->assertSee('Viewed an article')
        ->assertSee('Custom key event');
});

it('hides the filters when not filterable', function () {
    Livewire::test(TimelineComponent::class, ['causer' => makeUser(), 'filterable' => false])
        ->assertDontSee('lt-filters');
});

it('filters entries by toggled type', function () {
    $user = makeUser();
    $user->recordTimelineEvent('user_logged_in');
    $user->recordTimelineEvent('article_viewed', Article::create(['title' => 'Hello']), ['title' => 'Hello']);

    Livewire::test(TimelineComponent::class, ['causer' => $user])
        ->assertSee('Hello')
        ->call('toggleType', 'user_logged_in')
        ->assertSee('Logged in')
        ->assertDontSee('Hello')
        ->call('toggleType', 'user_logged_in')
        ->assertSee('Hello');
});

it('clears the active filters', function () {
    $user = makeUser();
    $user->recordTimelineEvent('user_logged_in');
    $user->recordTimelineEvent('article_viewed', Article::create(['title' => 'Hello']), ['title' => 'Hello']);

    Livewire::test(TimelineComponent::class, ['causer' => $user])
        ->call('toggleType', 'user_logged_in')
        ->assertDontSee('Hello')
        ->call('clearTypes')
        ->assertSee('Hello');
});

it('ignores invalid type filters coming from the URL', function () {
    $user = makeUser();
    $user->recordTimelineEvent('user_logged_in');

    $component = Livewire::test(TimelineComponent::class, ['causer' => $user])
        ->set('types', ['bogus'])
        ->assertSee('Logged in');

    expect($component->instance()->activeTypes)->toBe([]);
});

it('restricts events with the only prop', function () {
    $user = makeUser();
    $user->recordTimelineEvent('user_logged_in');
    $user->recordTimelineEvent('article_viewed', Article::create(['title' => 'Hello']), ['title' => 'Hello']);

    Livewire::test(TimelineComponent::class, ['causer' => $user, 'only' => ['article_viewed']])
        ->assertSee('Hello')
        ->assertDontSee('Logged in');
});

it('groups entries by day with friendly labels', function () {
    Carbon::setTestNow('2026-07-06 12:00:00');

    $user = makeUser();

    TimelineEntry::factory()->causedBy($user)->type('user_logged_in')->create(['created_at' => Carbon::now()]);
    TimelineEntry::factory()->causedBy($user)->type('user_logged_in')->create(['created_at' => Carbon::now()->subDay()]);
    TimelineEntry::factory()->causedBy($user)->type('user_logged_in')->create(['created_at' => Carbon::parse('2026-06-20 08:00:00')]);

    Livewire::test(TimelineComponent::class, ['causer' => $user])
        ->assertSee('Today')
        ->assertSee('Yesterday')
        ->assertSee('June 20');

    Carbon::setTestNow();
});

it('paginates entries', function () {
    $user = makeUser();

    TimelineEntry::factory()->causedBy($user)->type('user_logged_in')->count(3)->create();

    Livewire::test(TimelineComponent::class, ['causer' => $user, 'perPage' => 2])
        ->assertSee('Showing 1–2 of 3 events')
        ->assertSee('lt-pagination')
        ->call('nextPage', 'timelinePage')
        ->assertSee('Showing 3–3 of 3 events')
        ->call('previousPage', 'timelinePage')
        ->assertSee('Showing 1–2 of 3 events');
});

it('falls back to the configured page size', function () {
    config(['timeline.per_page' => 1]);

    $user = makeUser();
    TimelineEntry::factory()->causedBy($user)->type('user_logged_in')->count(2)->create();

    Livewire::test(TimelineComponent::class, ['causer' => $user])
        ->assertSee('Showing 1–1 of 2 events');
});

it('resets the page when filters change', function () {
    $user = makeUser();
    TimelineEntry::factory()->causedBy($user)->type('user_logged_in')->count(3)->create();

    Livewire::test(TimelineComponent::class, ['causer' => $user, 'perPage' => 2])
        ->call('nextPage', 'timelinePage')
        ->assertSee('Showing 3–3 of 3 events')
        ->call('toggleType', 'user_logged_in')
        ->assertSee('Showing 1–2 of 3 events')
        ->call('nextPage', 'timelinePage')
        ->call('clearTypes')
        ->assertSee('Showing 1–2 of 3 events');
});

it('renders entries of unregistered types through the fallback', function () {
    $user = makeUser();
    TimelineEntry::factory()->causedBy($user)->type('legacy_thing')->create();

    Livewire::test(TimelineComponent::class, ['causer' => $user])
        ->assertSee('Legacy Thing');
});

it('is registered under the timeline alias', function () {
    Livewire::test('timeline', ['causer' => makeUser()])
        ->assertSee('lt-timeline');
});
