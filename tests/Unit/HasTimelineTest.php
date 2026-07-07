<?php

use Illuminate\Support\Carbon;
use Paulohps\Timeline\Models\TimelineEntry;
use Paulohps\Timeline\Tests\Fixtures\Article;
use Paulohps\Timeline\Tests\Fixtures\Events\UserLoggedIn;
use Paulohps\Timeline\Tests\Fixtures\User;

it('exposes timeline entries newest first', function () {
    $user = User::create(['name' => 'Paulo']);

    $old = TimelineEntry::factory()->causedBy($user)->create(['created_at' => Carbon::now()->subDay()]);
    $new = TimelineEntry::factory()->causedBy($user)->create(['created_at' => Carbon::now()]);

    TimelineEntry::factory()->causedBy(User::create(['name' => 'Ana']))->create();

    expect($user->timelineEntries()->pluck('id')->all())->toBe([$new->id, $old->id]);
});

it('breaks created_at ties by id', function () {
    $user = User::create(['name' => 'Paulo']);
    $now = Carbon::now();

    $first = TimelineEntry::factory()->causedBy($user)->create(['created_at' => $now]);
    $second = TimelineEntry::factory()->causedBy($user)->create(['created_at' => $now]);

    expect($user->timelineEntries()->pluck('id')->all())->toBe([$second->id, $first->id]);
});

it('records events through the trait', function () {
    $user = User::create(['name' => 'Paulo']);
    $article = Article::create(['title' => 'Hello']);

    $entry = $user->recordTimelineEvent(new UserLoggedIn);
    $viaKey = $user->recordTimelineEvent('article_viewed', $article, ['title' => 'Hello']);

    expect($entry->causer->is($user))->toBeTrue()
        ->and($viaKey->subject->is($article))->toBeTrue()
        ->and($user->timelineEntries)->toHaveCount(2);
});

it('returns null from the trait when the event is disabled', function () {
    config(['timeline.enabled.user_logged_in' => false]);

    $user = User::create(['name' => 'Paulo']);

    expect($user->recordTimelineEvent('user_logged_in'))->toBeNull();
});
