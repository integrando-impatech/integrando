<?php

namespace Tests\Web;

use App\Models\AvailabilitySlot;
use App\Models\Lesson;
use App\Models\Subject;
use App\Models\Topic;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Page;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class TutorSlotsTest extends TestCase
{
    private User $tutor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-08 15:00');
        $this->tutor = User::factory()->tutor()->create();
        $this->actingAs($this->tutor);
    }

    public function test_a_tutor_chooses_topics_and_saves_the_meet_link(): void
    {
        $mathematics = Subject::factory()->create(['name' => 'Matemática', 'color' => '#ff8aef']);
        [$logarithms, $trigonometry, $other] = Topic::factory(3)->for($mathematics)
            ->sequence(['name' => 'Logaritmos'], ['name' => 'Trigonometria'], ['name' => 'Outros - Matemática'])->create();
        Topic::factory()->for($mathematics)->inactive()->create();
        Topic::factory()->for(Subject::factory()->inactive())->create();

        $this->saveTeaching([$trigonometry->id, $other->id], 'meet.google.com/xyz-abcd-efg')->assertSessionHasNoErrors();

        $this->get('/tutor')->assertInertia(fn (Page $page) => $page->component('Tutor')
            ->where('subjects', [[
                'id' => $mathematics->id, 'name' => 'Matemática', 'color' => '#ff8aef',
                'topics' => [
                    ['id' => $logarithms->id, 'name' => 'Logaritmos'],
                    ['id' => $trigonometry->id, 'name' => 'Trigonometria'],
                    ['id' => $other->id, 'name' => 'Outros - Matemática'],
                ],
            ]])
            ->where('teaching', ['topicIds' => [$trigonometry->id, $other->id], 'meetLink' => 'https://meet.google.com/xyz-abcd-efg']));
    }

    public function test_only_active_topics_can_be_chosen(): void
    {
        $inactive = Topic::factory()->inactive()->create();
        $ofInactiveSubject = Topic::factory()->for(Subject::factory()->inactive())->create();

        $this->saveTeaching([$inactive->id])->assertSessionHasErrors('topic_ids.0');
        $this->saveTeaching([$ofInactiveSubject->id])->assertSessionHasErrors('topic_ids.0');
    }

    public function test_a_change_of_topics_does_not_change_booked_lessons(): void
    {
        $lesson = $this->lesson($this->slot('2026-12-12 10:00'));
        $this->tutor->topics()->attach($lesson->topic);

        $this->saveTeaching([]);

        $this->assertNull($lesson->fresh()->cancelled_at);
        $this->get('/tutor')->assertInertia(fn (Page $page) => $page->count('lessons', 1)->where('teaching.topicIds', []));
    }

    #[TestWith(['https://zoom.us/j/123'])]
    #[TestWith(['https://meet.google.com'])]
    #[TestWith(['https://meet.google.com.example.com/abc'])]
    #[TestWith(['https://example.com/?https://meet.google.com/abc'])]
    #[TestWith(['javascript:alert(1)'])]
    public function test_the_meet_link_must_be_a_google_meet_address(string $link): void
    {
        $this->saveTeaching([], $link)->assertSessionHasErrors('meet_link');
    }

    #[TestWith(['2026-12-10', false])]
    #[TestWith(['2026-12-11', true])]
    #[TestWith(['2026-12-29', true])]
    #[TestWith(['2026-12-30', false])]
    public function test_a_tutor_opens_times_from_3_to_21_days_ahead(string $day, bool $accepted): void
    {
        $answer = $this->openSlots($day, ['10:00', '22:00']);

        $accepted ? $answer->assertSessionHasNoErrors() : $answer->assertSessionHasErrors('day');
        $this->assertSlots($accepted ? ["{$day} 10:00 free", "{$day} 22:00 free"] : []);
    }

    public function test_the_page_has_the_fixed_times_and_the_days_that_can_be_opened(): void
    {
        $this->get('/tutor')->assertInertia(fn (Page $page) => $page
            ->where('openingWindow', ['from' => '2026-12-11', 'until' => '2026-12-29'])
            ->where('slotTimes', fn ($times) => collect($times)->pluck('startsAt')->all() === [
                '07:00', '08:30', '10:00', '11:30', '13:00', '14:30', '16:00', '17:30', '19:00', '20:30', '22:00',
            ])
            ->where('slotTimes.1.endsAt', '09:30'));
    }

    #[TestWith(['09:00'])]
    #[TestWith(['23:30'])]
    public function test_only_the_fixed_times_are_accepted(string $time): void
    {
        $this->openSlots('2026-12-12', [$time])->assertSessionHasErrors('times.0');
    }

    public function test_saving_a_date_replaces_its_free_times_and_keeps_the_booked_ones(): void
    {
        $this->slot('2026-12-12 08:30');
        $kept = $this->slot('2026-12-12 10:00');
        $this->lesson($this->slot('2026-12-12 14:30'));
        $this->slot('2026-12-13 08:30');

        $this->openSlots('2026-12-12', ['10:00', '19:00']);

        $this->assertSlots(['2026-12-12 10:00 free', '2026-12-12 14:30 booked', '2026-12-12 19:00 free', '2026-12-13 08:30 free']);
        $this->assertModelExists($kept);

        $this->openSlots('2026-12-12', []);

        $this->assertSlots(['2026-12-12 14:30 booked', '2026-12-13 08:30 free']);
    }

    public function test_a_tutor_removes_a_free_time(): void
    {
        $slot = $this->slot('2026-12-08 16:00');
        $this->lesson($slot, ['cancelled_at' => '2026-12-01 10:00']);

        $this->delete("/tutor/horarios/{$slot->id}")->assertInertiaFlash('message.type', 'success');

        $this->assertSlots([]);
        $this->assertSame(0, Lesson::count());
    }

    public function test_a_time_with_an_active_lesson_or_that_started_stays(): void
    {
        $booked = $this->slot('2026-12-12 10:00');
        $this->lesson($booked);
        $started = $this->slot('2026-12-08 15:00');

        $this->delete("/tutor/horarios/{$booked->id}")
            ->assertInertiaFlash('message', ['type' => 'error', 'text' => 'Este horário tem uma aula marcada. Cancele a aula antes de remover o horário.']);
        $this->delete("/tutor/horarios/{$started->id}")
            ->assertInertiaFlash('message', ['type' => 'error', 'text' => 'Este horário já começou e não pode mais ser removido.']);

        $this->assertSame(2, AvailabilitySlot::count());
    }

    public function test_a_tutor_never_sees_or_changes_the_times_of_another_tutor(): void
    {
        $other = User::factory()->tutor()->create(['name' => 'Another Tutor']);
        $slot = AvailabilitySlot::factory()->for($other, 'tutor')->at('2026-12-12 10:00')->create();

        $this->delete("/tutor/horarios/{$slot->id}")->assertNotFound();
        $this->openSlots('2026-12-12', []);

        $this->assertModelExists($slot);
        $this->get('/tutor')->assertDontSee('Another Tutor');
    }

    public function test_a_tutor_sees_on_which_days_other_tutors_are_available(): void
    {
        [$carla, $davi] = User::factory(2)->tutor()->create();
        $suspended = User::factory()->tutor()->suspended()->create();

        $this->slot('2026-12-12 10:00');
        foreach ([
            [$carla, '2026-12-12 10:00'], [$carla, '2026-12-12 19:00'], [$davi, '2026-12-12 19:00'],
            [$davi, '2026-12-15 10:00'], [$davi, '2026-12-08 14:00'], [$suspended, '2026-12-16 10:00'],
        ] as [$tutor, $startsAt]) {
            AvailabilitySlot::factory()->for($tutor, 'tutor')->at($startsAt)->create();
        }
        $this->lesson(AvailabilitySlot::factory()->for($carla, 'tutor')->at('2026-12-17 10:00')->create());

        $this->get('/tutor')->assertInertia(fn (Page $page) => $page->where('otherTutors', [
            ['day' => '2026-12-12', 'count' => 2],
            ['day' => '2026-12-15', 'count' => 1],
        ]));
    }

    private function saveTeaching(array $topicIds, string $meetLink = '')
    {
        return $this->from('/tutor')->put('/tutor/ensino', ['topic_ids' => $topicIds, 'meet_link' => $meetLink]);
    }

    private function openSlots(string $day, array $times)
    {
        return $this->from('/tutor')->put('/tutor/horarios', ['day' => $day, 'times' => $times]);
    }

    private function slot(string $startsAt): AvailabilitySlot
    {
        return AvailabilitySlot::factory()->for($this->tutor, 'tutor')->at($startsAt)->create();
    }

    private function lesson(AvailabilitySlot $slot, array $fields = []): Lesson
    {
        return Lesson::factory()->for($slot, 'slot')->create($fields);
    }

    /** @param  list<string>  $expected  Such as "2026-12-12 10:00 free". */
    private function assertSlots(array $expected): void
    {
        $this->get('/tutor')->assertInertia(fn (Page $page) => $page->where('slots', fn ($slots) => collect($slots)
            ->map(fn ($slot) => str_replace('T', ' ', substr($slot['startsAt'], 0, 16)).($slot['booked'] ? ' booked' : ' free'))
            ->all() === $expected));
    }
}
