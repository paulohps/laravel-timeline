<?php

use Paulohps\Timeline\Events\UnknownEvent;
use Paulohps\Timeline\Models\TimelineEntry;
use Paulohps\Timeline\Tests\Fixtures\Article;
use Paulohps\Timeline\Tests\Fixtures\Events\ArticleViewed;
use Paulohps\Timeline\Tests\Fixtures\Events\CustomKeyEvent;
use Paulohps\Timeline\Tests\Fixtures\Events\UserLoggedIn;
use Paulohps\Timeline\Tests\Fixtures\User;

it('derives the key from the class basename', function () {
    expect(UserLoggedIn::key())->toBe('user_logged_in')
        ->and(ArticleViewed::key())->toBe('article_viewed');
});

it('allows overriding the key', function () {
    expect(CustomKeyEvent::key())->toBe('custom.key');
});

it('has presentational defaults', function () {
    $event = new ArticleViewed;

    expect($event->description())->toBe('')
        ->and($event->icon())->toBeNull()
        ->and($event->color())->toBe('default');
});

it('exposes overridden presentation', function () {
    $event = new UserLoggedIn;

    expect($event->label())->toBe('Logged in')
        ->and($event->description())->toBe('When the user signs in.')
        ->and($event->icon())->toBe('<svg data-icon="login"></svg>')
        ->and($event->color())->toBe('success');
});

it('is enabled by default and toggled through the config', function () {
    expect((new UserLoggedIn)->enabled())->toBeTrue();

    config(['timeline.enabled.user_logged_in' => false]);

    expect((new UserLoggedIn)->enabled())->toBeFalse();
});

it('builds the default detail line from context metadata', function () {
    $event = new UserLoggedIn;

    $full = TimelineEntry::factory()->withMetadata([
        'browser' => 'Firefox 143', 'os' => 'macOS', 'ip' => '10.0.0.1',
    ])->make();
    $ipOnly = TimelineEntry::factory()->withMetadata(['ip' => '10.0.0.1'])->make();
    $empty = TimelineEntry::factory()->make();

    expect($event->detail($full))->toBe('Firefox 143 · macOS · 10.0.0.1')
        ->and($event->detail($ipOnly))->toBe('10.0.0.1')
        ->and($event->detail($empty))->toBeNull();
});

it('has no navigation by default', function () {
    $entry = TimelineEntry::factory()->make();

    expect((new UserLoggedIn)->navigation($entry))->toBe([]);
});

it('prefers the metadata title snapshot over the subject title', function () {
    $article = Article::create(['title' => 'Current title']);
    $event = new ArticleViewed;

    $snapshotted = TimelineEntry::factory()->about($article)->withMetadata(['title' => 'Old title'])->make();
    $live = TimelineEntry::factory()->about($article)->make();
    $bare = TimelineEntry::factory()->make();

    expect($event->detail($snapshotted))->toBe('Old title')
        ->and($event->detail($live))->toBe('Current title')
        ->and($event->detail($bare))->toBeNull();
});

it('records itself onto a causer timeline', function () {
    $user = User::create(['name' => 'Paulo']);

    $entry = (new UserLoggedIn)->record($user, metadata: ['source' => 'test']);

    expect($entry->type)->toBe('user_logged_in')
        ->and($entry->causer->is($user))->toBeTrue()
        ->and($entry->metadata['source'])->toBe('test');
});

it('renders a stored entry through the item view', function () {
    $user = User::create(['name' => 'Paulo']);
    $article = Article::create(['title' => 'Hello']);

    $entry = (new ArticleViewed)->record($user, $article, ['title' => 'Hello']);
    $html = (new ArticleViewed)->render($entry)->render();

    expect($html)
        ->toContain('lt-item')
        ->toContain('lt-item__marker--default')
        ->toContain('Viewed an article')
        ->toContain('Hello')
        ->toContain('lt-item__nav')
        ->toContain('https://example.com/articles/'.$article->id)
        ->toContain($entry->created_at->format('H:i'));
});

it('renders the icon and color of the event', function () {
    $user = User::create(['name' => 'Paulo']);

    $entry = (new UserLoggedIn)->record($user);
    $html = (new UserLoggedIn)->render($entry)->render();

    expect($html)
        ->toContain('lt-item__marker--success')
        ->toContain('<svg data-icon="login"></svg>')
        ->not->toContain('lt-item__nav');
});

it('humanizes unknown event keys', function () {
    $event = new UnknownEvent('legacy_thing');

    expect($event->rawKey())->toBe('legacy_thing')
        ->and($event->label())->toBe('Legacy Thing')
        ->and(UnknownEvent::key())->toBe('unknown_event');
});
