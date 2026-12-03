<?php

namespace Tests\Web;

use App\Models\AvailabilitySlot;
use App\Models\Lesson;
use App\Models\Subject;
use App\Models\Topic;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Page;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ExtensionHoursTest extends TestCase
{
    private User $tutor;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-08 15:00');
        $this->tutor = User::factory()->tutor()->create(['name' => 'Carla Dias', 'email' => 'carla@example.com']);
        $this->admin = User::factory()->admin()->create();
    }

    #[TestWith(['2025-12-31 10:00', 60, true, 1])]
    #[TestWith(['2025-12-31 10:00', 90, true, 1.5])]
    #[TestWith(['2026-01-01 10:00', 60, true, 1])]
    #[TestWith(['2026-01-01 10:00', 90, true, 1.5])]
    #[TestWith(['2025-12-31 10:00', 60, false, 0.25])]
    #[TestWith(['2025-12-31 10:00', 90, false, 0.375])]
    #[TestWith(['2026-01-01 10:00', 60, false, 1])]
    #[TestWith(['2026-01-01 10:00', 90, false, 1.5])]
    public function test_a_lesson_and_an_unused_slot_count_their_hours(string $startsAt, int $minutes, bool $hasLesson, int|float $hours): void
    {
        $slot = $this->slot($startsAt, $minutes);
        $hasLesson && Lesson::factory()->for($slot, 'slot')->create();

        $this->assertHours(['lessons' => (int) $hasLesson, 'unusedSlots' => (int) ! $hasLesson, 'hours' => $hours]);
    }

    public function test_a_slot_whose_last_lesson_the_tutor_cancelled_counts_nothing(): void
    {
        $slot = $this->slot('2026-12-05 10:00');
        $this->cancelled($slot, $this->student(), '2026-12-01 10:00');
        $this->cancelled($slot, $this->tutor, '2026-12-02 10:00');

        $this->assertHours(['lessons' => 0, 'unusedSlots' => 0, 'hours' => 0]);
    }

    public function test_a_slot_whose_last_lesson_the_student_cancelled_is_an_unused_slot(): void
    {
        $slot = $this->slot('2026-12-05 10:00');
        $this->cancelled($slot, $this->tutor, '2026-12-01 10:00');
        $this->cancelled($slot, $this->student(), '2026-12-02 10:00');

        $this->assertHours(['lessons' => 0, 'unusedSlots' => 1, 'hours' => 1]);
    }

    #[TestWith(['2026-12-05 09:59:59', 1])]
    #[TestWith(['2026-12-05 10:00:00', 0])]
    #[TestWith(['2026-12-06 10:00:00', 0])]
    public function test_a_slot_counts_nothing_when_an_admin_cancelled_its_lesson_after_it_started(string $at, int $hours): void
    {
        $this->cancelled($this->slot('2026-12-05 10:00'), $this->admin, $at);

        $this->assertHours(['lessons' => 0, 'unusedSlots' => $hours, 'hours' => $hours]);
    }

    public function test_a_new_lesson_after_a_cancelled_one_counts(): void
    {
        $slot = $this->slot('2026-12-05 10:00');
        $this->cancelled($slot, $this->tutor, '2026-12-01 10:00');
        Lesson::factory()->for($slot, 'slot')->create();

        $this->assertHours(['lessons' => 1, 'unusedSlots' => 0, 'hours' => 1]);
    }

    public function test_the_period_includes_the_first_day_and_excludes_the_last_one(): void
    {
        $this->slot('2026-11-30 23:00');
        $this->slot('2026-12-01 00:00');
        $this->slot('2026-12-04 23:00');
        $this->slot('2026-12-05 00:00');

        $this->assertHours(['lessons' => 0, 'unusedSlots' => 2, 'hours' => 2], '?inicio=2026-12-01&fim=2026-12-05');
    }

    public function test_only_slots_that_have_ended_count(): void
    {
        $this->slot('2026-12-08 14:00');
        $this->slot('2026-12-08 14:01');
        Lesson::factory()->for($this->slot('2026-12-08 16:00'), 'slot')->create();

        $this->assertHours(['lessons' => 0, 'unusedSlots' => 1, 'hours' => 1], '?inicio=2026-12-01&fim=2026-12-30');
    }

    public function test_the_report_shows_the_last_7_days_unless_the_admin_chooses_a_period(): void
    {
        $this->slot('2026-11-30 22:00');
        $this->slot('2026-12-01 07:00');
        $this->slot('2026-12-07 22:00');
        $this->slot('2026-12-08 07:00');

        $this->actingAs($this->admin)->get('/admin/horas')->assertInertia(fn (Page $page) => $page->component('Admin/HoursReport')
            ->where('from', '2026-12-01')
            ->where('until', '2026-12-08')
            ->where('tutors.0.unusedSlots', 2));
    }

    public function test_the_report_has_every_tutor_and_the_most_hours_first(): void
    {
        $none = User::factory()->tutor()->suspended()->create(['name' => 'Alan Reis']);
        $most = User::factory()->tutor()->create(['name' => 'Davi Melo']);
        User::factory()->create();
        $this->slot('2026-12-05 10:00');
        $this->slot('2026-12-05 10:00', tutor: $most);
        Lesson::factory()->for($this->slot('2026-12-06 10:00', 90, $most), 'slot')->create();

        $this->actingAs($this->admin)->get('/admin/horas')->assertInertia(fn (Page $page) => $page->where('tutors', [
            ['id' => $most->id, 'name' => 'Davi Melo', 'email' => $most->email, 'lessons' => 1, 'unusedSlots' => 1, 'hours' => 2.5],
            ['id' => $this->tutor->id, 'name' => 'Carla Dias', 'email' => 'carla@example.com', 'lessons' => 0, 'unusedSlots' => 1, 'hours' => 1],
            ['id' => $none->id, 'name' => 'Alan Reis', 'email' => $none->email, 'lessons' => 0, 'unusedSlots' => 0, 'hours' => 0],
        ]));
    }

    /** The rows arrive at once, as in an import, so MySQL has no statistics about them yet. */
    public function test_a_year_of_100_tutors_with_300_slots_takes_less_than_1_second(): void
    {
        $topic = Topic::factory()->create();
        $times = array_map(fn (int $days) => [
            'starts_at' => today()->subDays($days)->setTime(10, 0),
            'ends_at' => today()->subDays($days)->setTime(11, 0),
        ], range(1, 300));

        foreach (User::factory()->tutor()->count(100)->create() as $tutor) {
            AvailabilitySlot::insert(array_map(fn (array $time) => ['tutor_id' => $tutor->id, ...$time], $times));
        }

        Lesson::insertUsing(
            ['availability_slot_id', 'subject_id', 'topic_id', 'cancelled_at'],
            AvailabilitySlot::whereRaw('id % 3 > 0')->selectRaw('id, ?, ?, if(id % 3 = 1, starts_at, null)', [$topic->subject_id, $topic->id]),
        );
        DB::statement('set session max_execution_time = 1000');

        $tutors = $this->actingAs($this->admin)->get('/admin/horas?inicio=2025-12-08&fim=2026-12-08')->assertOk()->inertiaProps('tutors');

        $this->assertSame([10000, 10000], [array_sum(array_column($tutors, 'lessons')), array_sum(array_column($tutors, 'unusedSlots'))]);
    }

    #[TestWith(['2026-12-05', '2026-12-04'])]
    #[TestWith(['2026-12-05', '2026-12-05'])]
    public function test_an_end_that_is_not_after_the_start_gives_a_message(string $from, string $until): void
    {
        $this->actingAs($this->admin)->get("/admin/horas?inicio={$from}&fim={$until}")
            ->assertRedirect('/admin/horas')
            ->assertSessionHasErrors(['fim' => 'A data final precisa ser depois da data inicial.']);
        $this->get('/admin/horas?inicio=ontem')->assertRedirect('/admin/horas')->assertSessionHasErrors('inicio');
    }

    public function test_a_tutor_receives_their_own_hours_until_the_end_of_yesterday(): void
    {
        $this->slot('2025-06-02 10:00');
        $this->slot('2026-12-07 22:00');
        $this->slot('2026-12-08 07:00');
        $this->slot('2026-12-05 10:00', tutor: User::factory()->tutor()->create());

        $this->actingAs($this->tutor)->get('/tutor')->assertInertia(fn (Page $page) => $page
            ->where('hours', ['total' => 1.25, 'until' => '2026-12-07']));
    }

    #[TestWith(['7', '2026-12-01'])]
    #[TestWith(['30', '2026-11-08'])]
    #[TestWith(['365', '2025-12-08'])]
    #[TestWith(['inicio', null])]
    #[TestWith(['outro', '2026-12-01'])]
    public function test_the_details_of_a_tutor_have_the_same_hours_as_the_report(string $period, ?string $from): void
    {
        foreach (['2025-03-10 10:00', '2025-12-08 07:00', '2026-11-08 10:00', '2026-12-01 07:00', '2026-12-07 22:00', '2026-12-08 07:00'] as $day => $startsAt) {
            $this->slot($startsAt);
            Lesson::factory()->for($this->slot($startsAt, 90, User::factory()->tutor()->create()), 'slot')->create();
            Lesson::factory()->for($this->slot(CarbonImmutable::parse($startsAt)->addHour()->toDateTimeString(), 90), 'slot')
                ->create(['cancelled_at' => $day % 3 === 0 ? now() : null]);
        }

        $report = $this->reportOf($this->tutor, '?inicio='.($from ?? '2020-01-01').'&fim=2026-12-08');

        $this->get("/admin/tutores/{$this->tutor->id}?periodo={$period}")->assertInertia(fn (Page $page) => $page->component('Admin/TutorDetails')
            ->where('period', $period === 'outro' ? '7' : $period)
            ->where('from', $from)
            ->where('until', '2026-12-08')
            ->where('hours', $report)
            ->where('slots', fn ($slots) => $slots->sum('hours') == $report['hours'] && $slots->where('state', 'given')->count() === $report['lessons']));
        $this->assertGreaterThan(0, $report['lessons']);
    }

    public function test_the_details_have_the_data_the_slots_and_the_lessons_of_the_tutor(): void
    {
        $topic = Topic::factory()->for(Subject::factory()->create(['name' => 'Matemática']))->create(['name' => 'Logaritmos']);
        $this->tutor->topics()->attach($topic);
        $unused = $this->slot('2025-12-31 10:00', 90);
        $given = Lesson::factory()->for($this->slot('2026-12-05 10:00'), 'slot')->for($topic)
            ->for(User::factory()->create(['name' => 'Ana Souza', 'email' => 'ana@example.com']), 'student')->create();
        $cancelled = Lesson::factory()->for($this->slot('2026-12-04 10:00'), 'slot')->for($topic)
            ->cancelled($this->tutor, '2026-12-01 10:00')->create(['student_id' => null]);
        Lesson::factory()->create();

        $this->actingAs($this->admin)->get("/admin/tutores/{$this->tutor->id}?periodo=inicio")
            ->assertDontSee('ana@example.com')
            ->assertInertia(fn (Page $page) => $page
                ->where('tutor', [
                    'id' => $this->tutor->id, 'name' => 'Carla Dias', 'email' => 'carla@example.com', 'phone' => '21999990000',
                    'state' => 'RJ', 'city' => 'Rio de Janeiro',
                    'educationLevel' => 'undergraduate', 'schoolYear' => '2º', 'course' => 'Matemática da Tecnologia e Inovação',
                    'meetLink' => 'https://meet.google.com/abc-defg-hij',
                    'teaching' => [['name' => 'Matemática', 'color' => '#ff8aef', 'topics' => ['Logaritmos']]],
                ])
                ->where('slots', [
                    ['id' => $given->slot->id, 'startsAt' => '2026-12-05T10:00:00-03:00', 'endsAt' => '2026-12-05T11:00:00-03:00', 'state' => 'given', 'hours' => 1],
                    ['id' => $cancelled->slot->id, 'startsAt' => '2026-12-04T10:00:00-03:00', 'endsAt' => '2026-12-04T11:00:00-03:00', 'state' => 'cancelled', 'hours' => 0],
                    ['id' => $unused->id, 'startsAt' => '2025-12-31T10:00:00-03:00', 'endsAt' => '2025-12-31T11:30:00-03:00', 'state' => 'unused', 'hours' => 0.375],
                ])
                ->where('lessons', [
                    [
                        'id' => $given->id, 'startsAt' => '2026-12-05T10:00:00-03:00', 'endsAt' => '2026-12-05T11:00:00-03:00',
                        'student' => 'Ana Souza', 'subject' => ['name' => 'Matemática', 'color' => '#ff8aef'], 'topic' => 'Logaritmos', 'cancelledAt' => null,
                    ],
                    [
                        'id' => $cancelled->id, 'startsAt' => '2026-12-04T10:00:00-03:00', 'endsAt' => '2026-12-04T11:00:00-03:00',
                        'student' => null, 'subject' => ['name' => 'Matemática', 'color' => '#ff8aef'], 'topic' => 'Logaritmos', 'cancelledAt' => '2026-12-01T10:00:00-03:00',
                    ],
                ]));
    }

    public function test_only_a_tutor_has_details(): void
    {
        $this->actingAs($this->admin)->get('/admin/tutores/'.$this->student()->id)->assertNotFound();
        $this->get("/admin/tutores/{$this->admin->id}")->assertNotFound();
        $this->get('/admin/tutores/0')->assertNotFound();
    }

    private function assertHours(array $expected, string $period = '?inicio=2025-01-01&fim=2026-12-30'): void
    {
        $this->assertSame($expected, $this->reportOf($this->tutor, $period));
    }

    private function reportOf(User $tutor, string $period): array
    {
        $tutors = $this->actingAs($this->admin)->get("/admin/horas{$period}")->inertiaProps('tutors');

        return collect($tutors)->firstWhere('id', $tutor->id) |> (fn (array $row) => array_diff_key($row, ['id' => 0, 'name' => 0, 'email' => 0]));
    }

    private function cancelled(AvailabilitySlot $slot, User $by, string $at): void
    {
        Lesson::factory()->for($slot, 'slot')->cancelled($by, $at)->create();
    }

    private function student(): User
    {
        return User::factory()->create();
    }

    private function slot(string $startsAt, int $minutes = 60, ?User $tutor = null): AvailabilitySlot
    {
        return AvailabilitySlot::factory()->for($tutor ?? $this->tutor, 'tutor')->at($startsAt, $minutes)->create();
    }
}
