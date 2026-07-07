<?php

use Paulohps\Timeline\Events\UnknownEvent;
use Paulohps\Timeline\Models\TimelineEntry;
use Paulohps\Timeline\Tests\Fixtures\Article;
use Paulohps\Timeline\Tests\Fixtures\Events\UserLoggedIn;
use Paulohps\Timeline\Tests\Fixtures\User;

it('uses the configured table name', function () {
    expect((new TimelineEntry)->getTable())->toBe('timeline_entries');

    config(['timeline.table' => 'activity_log']);

    expect((new TimelineEntry)->getTable())->toBe('activity_log');
});

it('lets subclasses hardcode their own table', function () {
    $model = new class extends TimelineEntry
    {
        protected $table = 'custom_timeline';
    };

    expect($model->getTable())->toBe('custom_timeline');
});

it('casts metadata to an array', function () {
    $user = User::create(['name' => 'Paulo']);
    $entry = TimelineEntry::factory()->causedBy($user)->withMetadata(['ip' => '10.0.0.1'])->create();

    expect($entry->fresh()->metadata)->toBe(['ip' => '10.0.0.1']);
});

it('morphs to its causer and subject', function () {
    $user = User::create(['name' => 'Paulo']);
    $article = Article::create(['title' => 'Hello']);

    $entry = TimelineEntry::factory()->causedBy($user)->about($article)->create();
    $fresh = $entry->fresh();

    expect($fresh->causer)->toBeInstanceOf(User::class)
        ->and($fresh->causer->is($user))->toBeTrue()
        ->and($fresh->subject)->toBeInstanceOf(Article::class)
        ->and($fresh->subject->is($article))->toBeTrue();
});

it('resolves its event handler', function () {
    $known = TimelineEntry::factory()->type(UserLoggedIn::class)->make();
    $unknown = TimelineEntry::factory()->type('legacy_thing')->make();

    expect($known->event())->toBeInstanceOf(UserLoggedIn::class)
        ->and($unknown->event())->toBeInstanceOf(UnknownEvent::class);
});

it('scopes entries to a causer', function () {
    $paulo = User::create(['name' => 'Paulo']);
    $ana = User::create(['name' => 'Ana']);

    TimelineEntry::factory()->causedBy($paulo)->count(2)->create();
    TimelineEntry::factory()->causedBy($ana)->create();

    expect(TimelineEntry::forCauser($paulo)->count())->toBe(2)
        ->and(TimelineEntry::forCauser($ana)->count())->toBe(1);
});

it('scopes entries by type', function () {
    $user = User::create(['name' => 'Paulo']);

    TimelineEntry::factory()->causedBy($user)->type('user_logged_in')->count(2)->create();
    TimelineEntry::factory()->causedBy($user)->type('article_viewed')->create();

    expect(TimelineEntry::ofType('user_logged_in')->count())->toBe(2)
        ->and(TimelineEntry::ofType(['user_logged_in', 'article_viewed'])->count())->toBe(3);
});

it('has factory states for type, causer, subject and metadata', function () {
    $user = User::create(['name' => 'Paulo']);
    $article = Article::create(['title' => 'Hello']);

    $entry = TimelineEntry::factory()
        ->type(UserLoggedIn::class)
        ->causedBy($user)
        ->about($article)
        ->withMetadata(['ip' => '10.0.0.1'])
        ->create();

    expect($entry->type)->toBe('user_logged_in')
        ->and($entry->causer_type)->toBe($user->getMorphClass())
        ->and($entry->causer_id)->toBe($user->id)
        ->and($entry->subject_type)->toBe($article->getMorphClass())
        ->and($entry->subject_id)->toBe($article->id)
        ->and($entry->metadata)->toBe(['ip' => '10.0.0.1']);
});

it('has sensible factory defaults', function () {
    $entry = TimelineEntry::factory()->make();

    expect($entry->type)->toBe('event')
        ->and($entry->metadata)->toBeNull();
});
