<?php

namespace Database\Factories;

use App\Models\AvailabilitySlot;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<AvailabilitySlot> */
class AvailabilitySlotFactory extends Factory
{
    public function definition(): array
    {
        return [
            'tutor_id' => User::factory()->tutor(),
            'starts_at' => now()->addDays(5)->setTime(10, 0),
            'ends_at' => fn (array $slot) => CarbonImmutable::parse($slot['starts_at'])->addHour(),
        ];
    }

    public function at(string $startsAt, int $minutes = 60): static
    {
        $startsAt = CarbonImmutable::parse($startsAt);

        return $this->state(['starts_at' => $startsAt, 'ends_at' => $startsAt->addMinutes($minutes)]);
    }
}
