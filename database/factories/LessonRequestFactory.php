<?php

namespace Database\Factories;

use App\Enums\LessonRequestStatus;
use App\Models\LessonRequest;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<LessonRequest> */
class LessonRequestFactory extends Factory
{
    public function definition(): array
    {
        return [
            'student_id' => User::factory(),
            'topic_id' => Topic::factory(),
            'subject_id' => fn (array $request) => Topic::find($request['topic_id'])->subject_id,
            'weekday' => null,
            'from_time' => null,
            'until_time' => null,
            'note' => null,
            'status' => LessonRequestStatus::Pending,
        ];
    }
}
