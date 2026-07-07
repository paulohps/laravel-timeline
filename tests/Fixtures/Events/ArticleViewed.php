<?php

namespace Paulohps\Timeline\Tests\Fixtures\Events;

use Paulohps\Timeline\Events\TimelineEvent;
use Paulohps\Timeline\Models\TimelineEntry;

class ArticleViewed extends TimelineEvent
{
    public function label(): string
    {
        return 'Viewed an article';
    }

    public function detail(TimelineEntry $entry): ?string
    {
        return $this->subjectTitle($entry);
    }

    public function navigation(TimelineEntry $entry): array
    {
        return [
            ['label' => 'Open article', 'href' => 'https://example.com/articles/'.$entry->subject_id],
        ];
    }
}
