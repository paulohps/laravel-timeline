<?php

namespace Paulohps\Timeline;

use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Paulohps\Timeline\Commands\MakeTimelineEventCommand;
use Paulohps\Timeline\Commands\PruneTimelineCommand;
use Paulohps\Timeline\Livewire\Timeline as TimelineComponent;

class TimelineServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/timeline.php', 'timeline');

        $this->app->singleton(Timeline::class);
        $this->app->alias(Timeline::class, 'timeline');
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'timeline');
        $this->loadTranslationsFrom(__DIR__.'/../lang', 'timeline');

        Livewire::component('timeline', TimelineComponent::class);

        $this->app->make(Timeline::class)->register(config('timeline.events', []));

        if ($this->app->runningInConsole()) {
            $this->commands([
                MakeTimelineEventCommand::class,
                PruneTimelineCommand::class,
            ]);

            $this->publishes([
                __DIR__.'/../stubs' => $this->app->basePath('stubs'),
            ], 'timeline-stubs');

            $this->publishes([
                __DIR__.'/../config/timeline.php' => config_path('timeline.php'),
            ], 'timeline-config');

            $this->publishesMigrations([
                __DIR__.'/../database/migrations' => database_path('migrations'),
            ], 'timeline-migrations');

            $this->publishes([
                __DIR__.'/../resources/views' => resource_path('views/vendor/timeline'),
            ], 'timeline-views');

            $this->publishes([
                __DIR__.'/../resources/css/timeline.css' => public_path('vendor/timeline/timeline.css'),
            ], 'timeline-assets');

            $this->publishes([
                __DIR__.'/../lang' => $this->app->langPath('vendor/timeline'),
            ], 'timeline-translations');
        }
    }
}
