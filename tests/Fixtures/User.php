<?php

namespace Paulohps\Timeline\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;
use Paulohps\Timeline\Concerns\HasTimeline;

class User extends Model
{
    use HasTimeline;

    protected $guarded = [];
}
