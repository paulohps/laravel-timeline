<?php

namespace Paulohps\Timeline\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;
use Paulohps\Timeline\Events\TimelineEvent;
use Paulohps\Timeline\Models\TimelineEntry;

/**
 * @extends Factory<TimelineEntry>
 */
class TimelineEntryFactory extends Factory
{
    protected $model = TimelineEntry::class;

    public function definition(): array
    {
        return [
            'type' => 'event',
            'metadata' => null,
        ];
    }

    /**
     * @param  class-string<TimelineEvent>|string  $event  Event class or key.
     */
    public function type(string $event): static
    {
        return $this->state([
            'type' => is_subclass_of($event, TimelineEvent::class) ? $event::key() : $event,
        ]);
    }

    public function causedBy(Model $causer): static
    {
        return $this->state([
            'causer_type' => $causer->getMorphClass(),
            'causer_id' => $causer->getKey(),
        ]);
    }

    public function about(Model $subject): static
    {
        return $this->state([
            'subject_type' => $subject->getMorphClass(),
            'subject_id' => $subject->getKey(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    public function withMetadata(array $metadata): static
    {
        return $this->state(['metadata' => $metadata]);
    }
}
