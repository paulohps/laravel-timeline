<?php

use Illuminate\Http\Request;
use Paulohps\Timeline\Events\UnknownEvent;
use Paulohps\Timeline\Models\TimelineEntry;
use Paulohps\Timeline\Tests\Fixtures\Article;
use Paulohps\Timeline\Tests\Fixtures\Events\ArticleViewed;
use Paulohps\Timeline\Tests\Fixtures\Events\CustomKeyEvent;
use Paulohps\Timeline\Tests\Fixtures\Events\UserLoggedIn;
use Paulohps\Timeline\Tests\Fixtures\User;
use Paulohps\Timeline\Timeline;

function timeline(): Timeline
{
    return app(Timeline::class);
}

it('registers events from the config on boot', function () {
    expect(timeline()->events())->toBe([
        'user_logged_in' => UserLoggedIn::class,
        'article_viewed' => ArticleViewed::class,
        'custom.key' => CustomKeyEvent::class,
    ]);
});

it('registers a single event class', function () {
    $timeline = new Timeline;

    $timeline->register(UserLoggedIn::class);

    expect($timeline->has('user_logged_in'))->toBeTrue()
        ->and($timeline->has('article_viewed'))->toBeFalse();
});

it('rejects classes that are not timeline events', function () {
    timeline()->register(User::class);
})->throws(InvalidArgumentException::class, 'must extend');

it('resolves an event instance from its key', function () {
    expect(timeline()->event('user_logged_in'))->toBeInstanceOf(UserLoggedIn::class);
});

it('resolves an event instance from its class name', function () {
    $timeline = new Timeline;

    expect($timeline->event(UserLoggedIn::class))->toBeInstanceOf(UserLoggedIn::class);
});

it('falls back to the unknown event for unregistered keys', function () {
    $event = timeline()->event('legacy_thing');

    expect($event)->toBeInstanceOf(UnknownEvent::class)
        ->and($event->rawKey())->toBe('legacy_thing')
        ->and($event->label())->toBe('Legacy Thing');
});

it('records an entry with causer, subject and metadata', function () {
    $user = User::create(['name' => 'Paulo']);
    $article = Article::create(['title' => 'Hello']);

    $entry = timeline()->record($user, 'article_viewed', $article, ['title' => 'Hello']);

    expect($entry)->toBeInstanceOf(TimelineEntry::class)
        ->and($entry->type)->toBe('article_viewed')
        ->and($entry->causer->is($user))->toBeTrue()
        ->and($entry->subject->is($article))->toBeTrue()
        ->and($entry->metadata['title'])->toBe('Hello');
});

it('records an entry from an event instance without a subject', function () {
    $user = User::create(['name' => 'Paulo']);

    $entry = timeline()->record($user, new UserLoggedIn);

    expect($entry->type)->toBe('user_logged_in')
        ->and($entry->subject)->toBeNull();
});

it('does not record disabled events', function () {
    config(['timeline.enabled.user_logged_in' => false]);

    $user = User::create(['name' => 'Paulo']);

    expect(timeline()->record($user, 'user_logged_in'))->toBeNull()
        ->and(TimelineEntry::count())->toBe(0);
});

it('stores the raw key when recording an unregistered type', function () {
    $user = User::create(['name' => 'Paulo']);

    $entry = timeline()->record($user, 'legacy_thing');

    expect($entry->type)->toBe('legacy_thing');
});

it('captures the request context on recorded entries', function () {
    app()->instance('request', Request::create(
        'https://app.test/dashboard',
        server: ['REMOTE_ADDR' => '10.0.0.1', 'HTTP_USER_AGENT' => 'TestAgent/1.0'],
    ));

    $user = User::create(['name' => 'Paulo']);

    $entry = timeline()->record($user, 'user_logged_in');

    expect($entry->metadata)->toBe([
        'ip' => '10.0.0.1',
        'user_agent' => 'TestAgent/1.0',
        'url' => 'https://app.test/dashboard',
    ]);
});

it('drops empty context values', function () {
    app()->instance('request', Request::create(
        'https://app.test/dashboard',
        server: ['REMOTE_ADDR' => '10.0.0.1', 'HTTP_USER_AGENT' => ''],
    ));

    expect(timeline()->context())->toBe([
        'ip' => '10.0.0.1',
        'url' => 'https://app.test/dashboard',
    ]);
});

it('returns no context outside a request', function () {
    $timeline = new class extends Timeline
    {
        protected function currentRequest(): ?Request
        {
            return null;
        }
    };

    expect($timeline->context())->toBe([]);
});

it('supports a custom context resolver', function () {
    timeline()->resolveContextUsing(fn (?Request $request) => [
        'browser' => 'Firefox 143',
        'os' => 'macOS',
    ]);

    $user = User::create(['name' => 'Paulo']);

    $entry = timeline()->record($user, 'user_logged_in');

    expect($entry->metadata)->toBe(['browser' => 'Firefox 143', 'os' => 'macOS']);
});

it('restores the default context when the resolver is cleared', function () {
    app()->instance('request', Request::create(
        'https://app.test/home',
        server: ['REMOTE_ADDR' => '10.0.0.9', 'HTTP_USER_AGENT' => ''],
    ));

    timeline()->resolveContextUsing(fn () => ['custom' => true]);
    timeline()->resolveContextUsing(null);

    expect(timeline()->context())->toBe([
        'ip' => '10.0.0.9',
        'url' => 'https://app.test/home',
    ]);
});

it('uses the configured entry model', function () {
    expect(timeline()->entryModel())->toBe(TimelineEntry::class);

    config(['timeline.model' => 'App\\Models\\CustomEntry']);

    expect(timeline()->entryModel())->toBe('App\\Models\\CustomEntry');
});
