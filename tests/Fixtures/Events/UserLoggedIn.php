<?php

namespace Paulohps\Timeline\Tests\Fixtures\Events;

use Paulohps\Timeline\Events\TimelineEvent;

class UserLoggedIn extends TimelineEvent
{
    public function label(): string
    {
        return 'Logged in';
    }

    public function description(): string
    {
        return 'When the user signs in.';
    }

    public function icon(): ?string
    {
        return '<svg data-icon="login"></svg>';
    }

    public function color(): string
    {
        return 'success';
    }
}
