<?php

namespace Tests\Web;

use App\Models\AvailabilitySlot;
use App\Models\Lesson;
use App\Models\Subject;
use App\Models\Topic;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Page;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Mailbox;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use Mailbox;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-08 15:00');
        $this->admin = User::factory()->admin()->create(['email' => 'admin@example.com']);
    }

    public function test_the_dashboard_has_the_numbers_of_the_project(): void
    {
        [$available, $booked, $suspended] = [$this->tutor(), $this->tutor(), $this->tutor(suspended: true)];
        $this->slot($available, '2026-12-12 10:00');
        $this->slot($available, '2026-12-12 14:00');
        $this->slot($available, '2026-12-08 14:30');
        $this->slot($suspended, '2026-12-12 10:00');
        $ana = User::factory()->create();
        User::factory()->unconfirmed()->create();
        Lesson::factory()->for($this->slot($booked, '2026-12-12 10:00'), 'slot')->for($ana, 'student')->create();
        Lesson::factory()->for($this->slot($booked, '2026-12-08 14:30'), 'slot')->for($ana, 'student')->create();
        Lesson::factory()->for($this->slot($booked, '2026-12-08 14:00'), 'slot')->for($ana, 'student')->create();
        Lesson::factory()->for($this->slot($booked, '2026-12-01 10:00'), 'slot')->for($ana, 'student')->cancelled()->create();

        $this->actingAs($this->admin)->get('/admin')->assertInertia(fn (Page $page) => $page->component('Admin/Dashboard')
            ->where('numbers', ['upcomingLessons' => 2, 'availableTutors' => 1, 'tutors' => 3, 'students' => 1])
            ->where('availableTutors', [['day' => '2026-12-12', 'count' => 1]]));
    }

    public function test_each_subject_and_topic_has_its_numbers(): void
    {
        $subject = Subject::factory()->create(['name' => 'Matemática']);
        [$logarithms, $trigonometry] = Topic::factory(2)->for($subject)->sequence(['name' => 'Logaritmos'], ['name' => 'Trigonometria'])->create();
        Topic::factory()->for($subject)->inactive()->create();
        Subject::factory()->inactive()->create();

        $both = $this->tutor($logarithms, $trigonometry);
        $one = $this->tutor($logarithms);
        $this->slot($both, '2026-12-08 15:00');
        $this->slot($both, '2027-01-07 15:00');
        $this->slot($both, '2027-01-07 15:01');
        $this->slot($both, '2026-12-08 14:59');
        $this->slot($one, '2026-12-12 10:00');
        Lesson::factory()->for($this->slot($one, '2026-12-13 10:00'), 'slot')->for($logarithms)->create();
        Lesson::factory()->for($this->slot($one, '2026-12-01 10:00'), 'slot')->for($logarithms)->create();
        Lesson::factory()->for($this->slot($one, '2026-12-02 10:00'), 'slot')->for($logarithms)->cancelled()->create();
        Lesson::factory()->for($this->slot($both, '2026-12-03 10:00'), 'slot')->create(['subject_id' => $subject->id, 'topic_id' => null]);
        $this->slot($this->tutor($logarithms, suspended: true), '2026-12-12 10:00');

        $expected = [[
            'id' => $subject->id, 'name' => 'Matemática', 'color' => '#ff8aef', 'offeredNow' => 3, 'offeredEver' => 10, 'lessonsGiven' => 2,
            'topics' => [
                ['id' => $logarithms->id, 'name' => 'Logaritmos', 'offeredNow' => 3, 'offeredEver' => 10, 'lessonsGiven' => 1],
                ['id' => $trigonometry->id, 'name' => 'Trigonometria', 'offeredNow' => 2, 'offeredEver' => 5, 'lessonsGiven' => 0],
            ],
        ]];

        $this->actingAs($this->admin)->get('/admin')->assertInertia(fn (Page $page) => $page->where('subjectNumbers', $expected));
        $this->actingAs($both)->get('/tutor')->assertInertia(fn (Page $page) => $page->where('subjectNumbers', $expected));
    }

    public function test_the_lessons_of_a_day_have_both_contacts(): void
    {
        $tutor = User::factory()->tutor()->create(['name' => 'Carla Dias', 'email' => 'carla@example.com', 'phone' => null]);
        $topic = Topic::factory()->for(Subject::factory()->create(['name' => 'Matemática']))->create(['name' => 'Logaritmos']);
        $ana = User::factory()->create(['name' => 'Ana Souza', 'email' => 'ana@example.com']);
        $late = Lesson::factory()->for($topic)->for($ana, 'student')->for($this->slot($tutor, '2026-12-12 23:00'), 'slot')->create();
        $early = Lesson::factory()->for($topic)->for($this->slot($tutor, '2026-12-12 00:00'), 'slot')
            ->cancelled(at: '2026-12-11 10:00')->create(['student_id' => null]);
        Lesson::factory()->for($this->slot($tutor, '2026-12-11 23:00'), 'slot')->create();
        Lesson::factory()->for($this->slot($tutor, '2026-12-13 00:00'), 'slot')->create();

        $this->actingAs($this->admin)->get('/admin/aulas?data=2026-12-12')->assertInertia(fn (Page $page) => $page->component('Admin/Lessons')
            ->where('day', '2026-12-12')
            ->count('lessons', 2)
            ->where('lessons.0.id', $early->id)
            ->where('lessons.0.cancelledAt', '2026-12-11T10:00:00-03:00')
            ->where('lessons.0.student', null)
            ->where('lessons.1', [
                'id' => $late->id, 'startsAt' => '2026-12-12T23:00:00-03:00', 'endsAt' => '2026-12-13T00:00:00-03:00',
                'subject' => ['name' => 'Matemática', 'color' => '#ff8aef'], 'topic' => 'Logaritmos', 'cancelledAt' => null,
                'tutor' => ['name' => 'Carla Dias', 'email' => 'carla@example.com', 'phone' => null],
                'student' => [
                    'name' => 'Ana Souza', 'email' => 'ana@example.com', 'phone' => '21999990000',
                    'educationLevel' => 'high_school', 'schoolYear' => '2º', 'course' => null,
                ],
            ]));
    }

    #[TestWith([''])]
    #[TestWith(['?data=amanha'])]
    public function test_the_page_shows_today_without_a_day(string $query): void
    {
        Lesson::factory()->for($this->slot($this->tutor(), '2026-12-08 10:00'), 'slot')->create();

        $this->actingAs($this->admin)->get('/admin/aulas'.$query)->assertInertia(fn (Page $page) => $page
            ->where('day', '2026-12-08')->count('lessons', 1));
    }

    #[TestWith(['2026-12-09 10:00'])]
    #[TestWith(['2026-12-08 14:30'])]
    #[TestWith(['2026-12-01 10:00'])]
    public function test_an_admin_cancels_a_lesson_at_any_time_and_both_people_get_an_email(string $startsAt): void
    {
        $lesson = Lesson::factory()->for($this->slot($this->tutor(), $startsAt), 'slot')->create();

        $this->actingAs($this->admin)->delete("/admin/aulas/{$lesson->id}")->assertInertiaFlash('message.type', 'success');

        $emails = $this->newEmails();
        $this->assertEqualsCanonicalizing([$lesson->student->email, $lesson->slot->tutor->email], array_map($this->recipient(...), $emails));
        $this->assertEmailSays($emails[0], 'A administração do Integrando cancelou');
        $this->assertNotNull($lesson->fresh()->cancelled_at);
    }

    public function test_an_admin_cancels_a_lesson_of_a_removed_student(): void
    {
        $tutor = $this->tutor();
        $lesson = Lesson::factory()->for($this->slot($tutor, '2026-12-01 10:00'), 'slot')->create(['student_id' => null]);

        $this->actingAs($this->admin)->delete("/admin/aulas/{$lesson->id}")->assertInertiaFlash('message.type', 'success');

        $this->assertEmailSays($this->newEmailTo($tutor->email), 'Conta removida');
    }

    private function tutor(Topic|bool ...$options): User
    {
        $suspended = $options['suspended'] ?? false;
        unset($options['suspended']);

        return User::factory()->tutor(...$options)->when($suspended, fn ($tutor) => $tutor->suspended())->create();
    }

    private function slot(User $tutor, string $startsAt): AvailabilitySlot
    {
        return AvailabilitySlot::factory()->for($tutor, 'tutor')->at($startsAt)->create();
    }
}
