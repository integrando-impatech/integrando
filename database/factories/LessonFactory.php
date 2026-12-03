<?php

namespace Database\Factories;

use App\Models\AvailabilitySlot;
use App\Models\Lesson;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Lesson> */
class LessonFactory extends Factory
{
    public function definition(): array
    {
        return [
            'availability_slot_id' => AvailabilitySlot::factory(),
            'student_id' => User::factory(),
            'topic_id' => Topic::factory(),
            'subject_id' => fn (array $lesson) => Topic::find($lesson['topic_id'])->subject_id,
            'lesson_request_id' => null,
            'note' => 'Tenho dificuldade com a mudança de base.',
            'cancelled_at' => null,
            'cancelled_by_id' => null,
        ];
    }

    public function cancelled(?User $by = null, mixed $at = null): static
    {
        return $this->state(['cancelled_at' => $at ?? now(), 'cancelled_by_id' => $by]);
    }
}
