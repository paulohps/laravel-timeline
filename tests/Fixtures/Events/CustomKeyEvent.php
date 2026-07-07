<?php

namespace Paulohps\Timeline\Tests\Fixtures\Events;

use Paulohps\Timeline\Events\TimelineEvent;

class CustomKeyEvent extends TimelineEvent
{
    public static function key(): string
    {
        return 'custom.key';
    }

    public function label(): string
    {
        return 'Custom key event';
    }
}
