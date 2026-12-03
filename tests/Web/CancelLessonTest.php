<?php

namespace Tests\Web;

use App\Enums\LessonRequestStatus;
use App\Models\AvailabilitySlot;
use App\Models\Lesson;
use App\Models\LessonRequest;
use App\Models\Subject;
use App\Models\Topic;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Page;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Mailbox;
use Tests\TestCase;

class CancelLessonTest extends TestCase
{
    use Mailbox;

    private User $student;

    private User $tutor;

    private Topic $topic;

    private Lesson $lesson;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-08 10:00');
        $this->topic = Topic::factory()->for(Subject::factory()->create(['name' => 'Matemática']))->create(['name' => 'Logaritmos']);
        $this->student = User::factory()->create(['name' => 'Ana Souza', 'email' => 'ana@example.com', 'phone' => '21999998888']);
        $this->tutor = User::factory()->tutor($this->topic)->create([
            'name' => 'Carla Dias', 'email' => 'carla@example.com', 'meet_link' => 'https://meet.google.com/abc-defg-hij',
        ]);
        $this->lesson = $this->lesson('2026-12-12 10:00', ['note' => 'Tenho prova.']);
    }

    public function test_a_student_sees_their_upcoming_lessons_the_nearest_first(): void
    {
        $nearest = $this->lesson('2026-12-08 09:30');
        $this->lesson('2026-12-08 09:00');
        $this->lesson('2026-12-11 09:00', ['cancelled_at' => now()]);
        Lesson::factory()->create();

        $this->actingAs($this->student)->get('/aluno')->assertInertia(fn (Page $page) => $page
            ->count('lessons', 2)
            ->where('lessons.0.id', $nearest->id)
            ->where('lessons.1', [
                'id' => $this->lesson->id,
                'tutorName' => 'Carla Dias',
                'subject' => ['name' => 'Matemática', 'color' => '#ff8aef'],
                'topic' => 'Logaritmos',
                'startsAt' => '2026-12-12T10:00:00-03:00',
                'endsAt' => '2026-12-12T11:00:00-03:00',
                'meetLink' => null,
                'canCancel' => true,
            ]));
    }

    public function test_a_tutor_sees_their_upcoming_lessons_with_the_contact_of_the_student(): void
    {
        $nearest = $this->lesson('2026-12-08 09:30');
        Lesson::factory()->create();

        $this->actingAs($this->tutor)->get('/tutor')->assertInertia(fn (Page $page) => $page
            ->count('lessons', 2)
            ->where('lessons.0.id', $nearest->id)
            ->where('lessons.1', [
                'id' => $this->lesson->id,
                'student' => [
                    'name' => 'Ana Souza', 'email' => 'ana@example.com', 'phone' => '21999998888',
                    'educationLevel' => 'high_school', 'schoolYear' => '2º', 'course' => null,
                ],
                'subject' => ['name' => 'Matemática', 'color' => '#ff8aef'],
                'topic' => 'Logaritmos',
                'note' => 'Tenho prova.',
                'startsAt' => '2026-12-12T10:00:00-03:00',
                'endsAt' => '2026-12-12T11:00:00-03:00',
                'canCancel' => true,
            ]));
    }

    #[TestWith(['2026-12-12 09:44:59', false])]
    #[TestWith(['2026-12-12 09:45:00', true])]
    #[TestWith(['2026-12-12 10:59:59', true])]
    public function test_the_student_gets_the_meet_link_from_15_minutes_before_the_start_until_the_end(string $now, bool $hasLink): void
    {
        $this->travelTo($now);

        $answer = $this->actingAs($this->student)->get('/aluno');

        $answer->assertInertia(fn (Page $page) => $page
            ->where('lessons.0.meetLink', $hasLink ? 'https://meet.google.com/abc-defg-hij' : null));
        $this->assertSame($hasLink, str_contains($answer->getContent(), 'meet.google.com'));
    }

    public function test_the_lesson_leaves_the_lists_when_it_ends(): void
    {
        $this->travelTo('2026-12-12 11:00');

        $this->actingAs($this->student)->get('/aluno')->assertInertia(fn (Page $page) => $page->where('lessons', []));
        $this->actingAs($this->tutor)->get('/tutor')->assertInertia(fn (Page $page) => $page->where('lessons', []));
    }

    #[TestWith(['student', '2026-12-11 10:00:00', true])]
    #[TestWith(['student', '2026-12-11 10:01:00', false])]
    #[TestWith(['tutor', '2026-12-11 10:00:00', true])]
    #[TestWith(['tutor', '2026-12-11 10:01:00', false])]
    public function test_a_student_and_a_tutor_can_cancel_until_24_hours_before_the_start(string $role, string $now, bool $accepted): void
    {
        $this->travelTo($now);
        $area = $role === 'student' ? '/aluno' : '/tutor';

        $this->actingAs($this->{$role})->get($area)->assertInertia(fn (Page $page) => $page->where('lessons.0.canCancel', $accepted));

        $answer = $this->delete("{$area}/aulas/{$this->lesson->id}");

        $accepted
            ? $answer->assertInertiaFlash('message.type', 'success')
            : $answer->assertInertiaFlash('message', ['type' => 'error', 'text' => 'Só é possível cancelar até 24 horas antes do início. Para outros casos, escreva para extensao@impatech.edu.br.']);
        $this->assertSame($accepted, $this->lesson->fresh()->cancelled_at !== null);
    }

    public function test_the_other_person_gets_one_email(): void
    {
        $this->actingAs($this->student)->delete("/aluno/aulas/{$this->lesson->id}");
        $this->delete("/aluno/aulas/{$this->lesson->id}");

        $this->assertEmailSays($this->newEmailTo('carla@example.com'), 'O aluno cancelou', 'Ana Souza', 'Logaritmos', 'sábado, 12 de dezembro de 2026', '10h00 às 11h00');

        $another = $this->lesson('2026-12-13 10:00');
        $this->actingAs($this->tutor)->delete("/tutor/aulas/{$another->id}");

        $this->assertEmailSays($this->newEmailTo('ana@example.com'), 'O tutor cancelou', 'Carla Dias');
    }

    public function test_nobody_cancels_the_lesson_of_another_person(): void
    {
        $this->actingAs(User::factory()->create())->delete("/aluno/aulas/{$this->lesson->id}")->assertNotFound();
        $this->actingAs(User::factory()->tutor()->create())->delete("/tutor/aulas/{$this->lesson->id}")->assertNotFound();

        $this->assertNull($this->lesson->fresh()->cancelled_at);
    }

    public function test_another_student_can_book_the_time_right_after_the_cancel(): void
    {
        $this->actingAs($this->student)->delete("/aluno/aulas/{$this->lesson->id}");

        $this->actingAs(User::factory()->create());
        $this->book('2026-12-12T10:00:00-03:00')->assertInertiaFlash('message.type', 'success');
    }

    public function test_a_cancelled_lesson_stops_counting_toward_the_limit(): void
    {
        $this->lesson('2026-12-13 10:00');
        $this->lesson('2026-12-14 10:00');
        AvailabilitySlot::factory()->for($this->tutor, 'tutor')->at('2026-12-15 10:00')->create();
        $this->actingAs($this->student);

        $this->book('2026-12-15T10:00:00-03:00')->assertInertiaFlash('message.type', 'error');
        $this->delete("/aluno/aulas/{$this->lesson->id}");
        $this->book('2026-12-15T10:00:00-03:00')->assertInertiaFlash('message.type', 'success');
    }

    public function test_a_cancelled_lesson_leaves_its_lesson_request_as_accepted(): void
    {
        $request = LessonRequest::factory()->create(['status' => LessonRequestStatus::Accepted]);
        $this->lesson->update(['lesson_request_id' => $request->id]);

        $this->actingAs($this->student)->delete("/aluno/aulas/{$this->lesson->id}");

        $this->assertSame(LessonRequestStatus::Accepted, $request->fresh()->status);
    }

    private function book(string $startsAt)
    {
        return $this->post('/aluno/aulas', ['topic_id' => $this->topic->id, 'starts_at' => $startsAt, 'note' => 'Tenho prova.']);
    }

    private function lesson(string $startsAt, array $fields = []): Lesson
    {
        return Lesson::factory()->for($this->student, 'student')->for($this->topic)
            ->for(AvailabilitySlot::factory()->for($this->tutor, 'tutor')->at($startsAt), 'slot')->create($fields);
    }
}
