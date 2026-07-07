<?php

use Illuminate\Support\Carbon;
use Paulohps\Timeline\Models\TimelineEntry;
use Paulohps\Timeline\Tests\Fixtures\User;

it('prunes entries older than the given days', function () {
    $user = User::create(['name' => 'Paulo']);

    $old = TimelineEntry::factory()->causedBy($user)->create(['created_at' => Carbon::now()->subDays(40)]);
    $recent = TimelineEntry::factory()->causedBy($user)->create(['created_at' => Carbon::now()->subDays(5)]);

    $this->artisan('timeline:prune', ['--days' => 30])
        ->expectsOutputToContain('Pruned 1 timeline entry.')
        ->assertSuccessful();

    expect(TimelineEntry::find($old->id))->toBeNull()
        ->and(TimelineEntry::find($recent->id))->not->toBeNull();
});

it('prunes only the given types', function () {
    $user = User::create(['name' => 'Paulo']);

    $login = TimelineEntry::factory()->causedBy($user)->type('user_logged_in')
        ->create(['created_at' => Carbon::now()->subDays(40)]);
    $viewed = TimelineEntry::factory()->causedBy($user)->type('article_viewed')
        ->create(['created_at' => Carbon::now()->subDays(40)]);

    $this->artisan('timeline:prune', ['--days' => 30, '--type' => ['user_logged_in']])
        ->expectsOutputToContain('Pruned 1 timeline entry.')
        ->assertSuccessful();

    expect(TimelineEntry::find($login->id))->toBeNull()
        ->and(TimelineEntry::find($viewed->id))->not->toBeNull();
});

it('falls back to the configured prune days', function () {
    config(['timeline.prune_days' => 30]);

    $user = User::create(['name' => 'Paulo']);

    TimelineEntry::factory()->causedBy($user)->count(2)->create(['created_at' => Carbon::now()->subDays(40)]);

    $this->artisan('timeline:prune')
        ->expectsOutputToContain('Pruned 2 timeline entries.')
        ->assertSuccessful();

    expect(TimelineEntry::count())->toBe(0);
});

it('fails when no cutoff is available', function () {
    $user = User::create(['name' => 'Paulo']);
    TimelineEntry::factory()->causedBy($user)->create(['created_at' => Carbon::now()->subDays(40)]);

    $this->artisan('timeline:prune')
        ->expectsOutputToContain('Pass --days or set timeline.prune_days')
        ->assertFailed();

    expect(TimelineEntry::count())->toBe(1);
});
