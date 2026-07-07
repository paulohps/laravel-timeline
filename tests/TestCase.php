<?php

namespace Paulohps\Timeline\Tests;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Livewire\LivewireServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;
use Paulohps\Timeline\Tests\Fixtures\Events\ArticleViewed;
use Paulohps\Timeline\Tests\Fixtures\Events\CustomKeyEvent;
use Paulohps\Timeline\Tests\Fixtures\Events\UserLoggedIn;
use Paulohps\Timeline\TimelineServiceProvider;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [
            LivewireServiceProvider::class,
            TimelineServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'foreign_key_constraints' => true,
        ]);

        // Exercises the provider's auto-registration of configured events.
        $app['config']->set('timeline.events', [
            UserLoggedIn::class,
            ArticleViewed::class,
            CustomKeyEvent::class,
        ]);
    }

    protected function defineDatabaseMigrations(): void
    {
        (require __DIR__.'/../database/migrations/create_timeline_entries_table.php')->up();

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('articles', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->timestamps();
        });
    }
}
