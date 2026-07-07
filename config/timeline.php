<?php

use Paulohps\Timeline\Models\TimelineEntry;

return [

    /*
    |--------------------------------------------------------------------------
    | Table name
    |--------------------------------------------------------------------------
    |
    | The database table timeline entries are stored in. Change it before
    | running the published migration.
    |
    */
    'table' => 'timeline_entries',

    /*
    |--------------------------------------------------------------------------
    | Entry model
    |--------------------------------------------------------------------------
    |
    | The Eloquent model used to store and query timeline entries. Point this
    | to your own subclass of TimelineEntry to extend it.
    |
    */
    'model' => TimelineEntry::class,

    /*
    |--------------------------------------------------------------------------
    | Registered events
    |--------------------------------------------------------------------------
    |
    | Event classes (subclasses of Paulohps\Timeline\Events\TimelineEvent) that
    | should be registered automatically on boot. You may also register them
    | at runtime with Timeline::register([...]).
    |
    */
    'events' => [],

    /*
    |--------------------------------------------------------------------------
    | Enabled events
    |--------------------------------------------------------------------------
    |
    | Per-event on/off switches, keyed by the event key. Events default to
    | enabled when no override exists, e.g. 'login' => false.
    |
    */
    'enabled' => [],

    /*
    |--------------------------------------------------------------------------
    | Pagination
    |--------------------------------------------------------------------------
    */
    'per_page' => 25,

    /*
    |--------------------------------------------------------------------------
    | Pruning
    |--------------------------------------------------------------------------
    |
    | Default cutoff (in days) for the `timeline:prune` command. Null means
    | the command requires an explicit --days option.
    |
    */
    'prune_days' => null,

    /*
    |--------------------------------------------------------------------------
    | Display formats
    |--------------------------------------------------------------------------
    |
    | 'date_format' labels each day group (Today/Yesterday take precedence);
    | 'time_format' renders the per-entry timestamp.
    |
    */
    'date_format' => 'F j',
    'time_format' => 'H:i',

];
