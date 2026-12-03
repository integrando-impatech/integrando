<?php

namespace Tests\Web;

use App\Models\AvailabilitySlot;
use App\Models\Lesson;
use Illuminate\Database\UniqueConstraintViolationException;
use Tests\TestCase;

class SlotTest extends TestCase
{
    public function test_the_database_refuses_a_second_active_lesson_on_a_slot(): void
    {
        $slot = AvailabilitySlot::factory()->create();
        Lesson::factory()->for($slot, 'slot')->create();

        $this->expectException(UniqueConstraintViolationException::class);

        Lesson::factory()->for($slot, 'slot')->create();
    }

    public function test_a_slot_accepts_a_new_lesson_after_a_cancel(): void
    {
        $slot = AvailabilitySlot::factory()->create();
        $first = Lesson::factory()->for($slot, 'slot')->create();
        $this->assertFalse($slot->isFree());

        $first->update(['cancelled_at' => now()]);
        $this->assertTrue($slot->isFree());

        Lesson::factory()->for($slot, 'slot')->create();
        $this->assertFalse($slot->isFree());
        $this->assertSame(0, AvailabilitySlot::free()->count());
    }
}
