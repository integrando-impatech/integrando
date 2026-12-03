<?php

namespace Tests\Web;

use App\Enums\LessonRequestStatus;
use App\Enums\Weekday;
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

class LessonRequestTest extends TestCase
{
    use Mailbox;

    private User $student;

    private Topic $topic;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-08 15:00');
        $this->topic = Topic::factory()->for(Subject::factory()->create(['name' => 'Matemática']))->create(['name' => 'Logaritmos']);
        $this->student = User::factory()->create(['name' => 'Ana Souza', 'email' => 'ana@example.com', 'phone' => '21999998888']);
    }

    public function test_a_student_sends_a_request_with_every_wish(): void
    {
        $this->send([
            'topic_id' => $this->topic->id, 'weekday' => 'saturday', 'from_time' => '10:00', 'until_time' => '12:00', 'note' => 'Tenho prova.',
        ])->assertSessionHasNoErrors();

        $this->get('/aluno')->assertInertia(fn (Page $page) => $page->where('lessonRequests', [[
            'id' => LessonRequest::sole()->id,
            'subject' => ['name' => 'Matemática', 'color' => '#ff8aef'],
            'topic' => 'Logaritmos',
            'weekday' => 'saturday',
            'fromTime' => '10:00',
            'untilTime' => '12:00',
            'note' => 'Tenho prova.',
            'createdAt' => '2026-12-08T15:00:00-03:00',
            'status' => 'pending',
        ]]));
    }

    public function test_only_the_subject_is_required(): void
    {
        $this->send([])->assertSessionHasNoErrors();
        $this->send(['subject_id' => null])->assertSessionHasErrors('subject_id');

        $request = LessonRequest::sole();
        $this->assertSame([null, null, null, null, null],
            [$request->topic_id, $request->weekday, $request->from_time, $request->until_time, $request->note]);
    }

    public function test_the_subject_and_the_topic_must_be_active_and_belong_together(): void
    {
        $inactive = Topic::factory()->for($this->topic->subject)->inactive()->create();
        $ofAnotherSubject = Topic::factory()->create();

        $this->send(['topic_id' => $inactive->id])->assertSessionHasErrors('topic_id');
        $this->send(['topic_id' => $ofAnotherSubject->id])->assertSessionHasErrors('topic_id');
        $this->send(['subject_id' => Subject::factory()->inactive()->create()->id])->assertSessionHasErrors('subject_id');
        $this->send(['weekday' => 'segunda'])->assertSessionHasErrors('weekday');
    }

    public function test_the_end_of_the_hours_must_be_after_the_start(): void
    {
        $this->send(['from_time' => '10:00', 'until_time' => '10:00'])->assertSessionHasErrors('until_time');
        $this->send(['from_time' => '10:00', 'until_time' => '09:00'])->assertSessionHasErrors('until_time');
        $this->send(['from_time' => '10:00', 'until_time' => '11:00'])->assertSessionHasNoErrors();
        $this->send(['until_time' => '11:00'])->assertSessionHasNoErrors();
    }

    public function test_a_student_can_have_three_pending_requests_for_a_subject(): void
    {
        $this->send([]);
        $this->send([]);
        LessonRequest::factory()->for($this->student, 'student')->for($this->topic)->create(['status' => LessonRequestStatus::Cancelled]);
        LessonRequest::factory()->for($this->student, 'student')->create();
        LessonRequest::factory()->for($this->topic)->create();

        $this->send([])->assertInertiaFlash('message.type', 'success');
        $this->send([])->assertInertiaFlash('message', [
            'type' => 'error',
            'text' => 'Você já tem 3 solicitações pendentes desta matéria, que é o limite. Cancele uma para enviar outra.',
        ]);
        $this->send(['subject_id' => Subject::factory()->create()->id])->assertInertiaFlash('message.type', 'success');
    }

    public function test_a_student_sees_only_their_own_requests_the_pending_ones_first(): void
    {
        $pending = LessonRequest::factory()->for($this->student, 'student')->create(['created_at' => '2026-11-01']);
        $accepted = LessonRequest::factory()->for($this->student, 'student')->create(['created_at' => '2026-12-01', 'status' => LessonRequestStatus::Accepted]);
        LessonRequest::factory()->create();

        $this->actingAs($this->student)->get('/aluno')->assertInertia(fn (Page $page) => $page
            ->where('lessonRequests', fn ($requests) => collect($requests)->pluck('id')->all() === [$pending->id, $accepted->id]));
    }

    public function test_a_student_cancels_only_their_own_pending_request(): void
    {
        $pending = LessonRequest::factory()->for($this->student, 'student')->create();
        $accepted = LessonRequest::factory()->for($this->student, 'student')->create(['status' => LessonRequestStatus::Accepted]);
        $other = LessonRequest::factory()->create();
        $this->actingAs($this->student);

        $this->delete("/aluno/solicitacoes/{$pending->id}")->assertInertiaFlash('message.type', 'success');
        $this->delete("/aluno/solicitacoes/{$accepted->id}")->assertInertiaFlash('message.type', 'error');
        $this->delete("/aluno/solicitacoes/{$other->id}")->assertInertiaFlash('message.type', 'error');

        $this->assertSame(
            [LessonRequestStatus::Cancelled, LessonRequestStatus::Accepted, LessonRequestStatus::Pending],
            [$pending->fresh()->status, $accepted->fresh()->status, $other->fresh()->status],
        );
    }

    public function test_a_tutor_sees_the_pending_requests_without_contact_details(): void
    {
        $tutor = User::factory()->tutor($this->topic)->create();
        $slot = $this->slot($tutor, '2026-12-09 07:00');
        $this->slot($tutor, '2026-12-08 22:00');
        Lesson::factory()->for($this->slot($tutor, '2026-12-10 10:00'), 'slot')->create();
        $request = LessonRequest::factory()->for($this->student, 'student')->for($this->topic)->create(['weekday' => Weekday::Saturday]);
        LessonRequest::factory()->create(['status' => LessonRequestStatus::Cancelled]);

        $this->actingAs($tutor)->get('/solicitacoes')
            ->assertDontSee('ana@example.com')
            ->assertDontSee('21999998888')
            ->assertInertia(fn (Page $page) => $page->component('LessonRequests')
                ->where('requests', [[
                    'id' => $request->id,
                    'subject' => ['name' => 'Matemática', 'color' => '#ff8aef'],
                    'topic' => 'Logaritmos',
                    'weekday' => 'saturday',
                    'fromTime' => null,
                    'untilTime' => null,
                    'note' => null,
                    'createdAt' => '2026-12-08T15:00:00-03:00',
                    'student' => ['name' => 'Ana Souza', 'educationLevel' => 'high_school', 'schoolYear' => '2º', 'course' => null],
                    'canAccept' => true,
                ]])
                ->where('freeSlots', [
                    ['id' => $slot->id, 'startsAt' => '2026-12-09T07:00:00-03:00', 'endsAt' => '2026-12-09T08:00:00-03:00'],
                ]));
    }

    public function test_an_admin_sees_the_requests_but_cannot_accept_them(): void
    {
        LessonRequest::factory()->for($this->student, 'student')->create();

        $this->actingAs(User::factory()->admin()->create())->get('/solicitacoes')
            ->assertDontSee('ana@example.com')
            ->assertDontSee('21999998888')
            ->assertInertia(fn (Page $page) => $page->count('requests', 1)->where('requests.0.canAccept', false)->where('freeSlots', null));
    }

    public function test_the_tutor_must_teach_the_topic_or_any_topic_of_the_subject(): void
    {
        $sameSubject = User::factory()->tutor(Topic::factory()->for($this->topic->subject)->create())->create();
        $otherSubject = User::factory()->tutor(Topic::factory()->create())->create();
        $withTopic = LessonRequest::factory()->for($this->topic)->create();
        $withoutTopic = LessonRequest::factory()->create(['subject_id' => $this->topic->subject_id, 'topic_id' => null]);

        foreach ([[$sameSubject, [false, true]], [$otherSubject, [false, false]]] as [$tutor, $expected]) {
            $this->actingAs($tutor)->get('/solicitacoes')->assertInertia(fn (Page $page) => $page
                ->where('requests.0.canAccept', $expected[0])
                ->where('requests.1.canAccept', $expected[1]));
        }

        $slot = $this->slot($sameSubject, '2026-12-12 10:00');
        $this->accept($sameSubject, $withTopic, $slot)
            ->assertInertiaFlash('message', ['type' => 'error', 'text' => 'Você não ensina este conteúdo.']);
        $this->accept($sameSubject, $withoutTopic, $slot)->assertInertiaFlash('message.type', 'success');
    }

    public function test_an_inactive_topic_does_not_count_for_a_request_without_a_topic(): void
    {
        $inactive = Topic::factory()->for($this->topic->subject)->inactive()->create();
        $tutor = User::factory()->tutor($inactive)->create();
        $request = LessonRequest::factory()->create(['subject_id' => $this->topic->subject_id, 'topic_id' => null]);

        $this->actingAs($tutor)->get('/solicitacoes')
            ->assertInertia(fn (Page $page) => $page->where('requests.0.canAccept', false));
        $this->accept($tutor, $request, $this->slot($tutor, '2026-12-12 10:00'))
            ->assertInertiaFlash('message', ['type' => 'error', 'text' => 'Você não ensina este conteúdo.']);
    }

    public function test_accepting_a_request_books_the_lesson_and_both_people_get_an_email(): void
    {
        $tutor = User::factory()->tutor($this->topic)->create([
            'name' => 'Carla Dias', 'email' => 'carla@example.com', 'meet_link' => 'https://meet.google.com/abc-defg-hij',
        ]);
        $request = LessonRequest::factory()->for($this->student, 'student')->for($this->topic)->create(['note' => 'Tenho prova.']);
        $stranger = User::factory()->create();

        $this->accept($tutor, $request, $this->slot($tutor, '2026-12-12 10:00'), [
            'student_id' => $stranger->id, 'subject_id' => 0, 'topic_id' => 0, 'aluno_email' => $stranger->email,
        ])->assertInertiaFlash('message', ['type' => 'success', 'text' => 'Aula marcada com Ana Souza. O contato está na sua lista de aulas.']);

        $lesson = Lesson::sole();
        $this->assertSame(
            [$this->student->id, $this->topic->subject_id, $this->topic->id, $request->id, 'Tenho prova.'],
            [$lesson->student_id, $lesson->subject_id, $lesson->topic_id, $lesson->lesson_request_id, $lesson->note],
        );
        $this->assertSame(LessonRequestStatus::Accepted, $request->fresh()->status);

        $this->get('/tutor')->assertInertia(fn (Page $page) => $page
            ->where('lessons.0.student.email', 'ana@example.com')->where('lessons.0.student.phone', '21999998888'));

        $emails = collect($this->newEmails())->keyBy($this->recipient(...));
        $this->assertEqualsCanonicalizing(['ana@example.com', 'carla@example.com'], $emails->keys()->all());
        $this->assertEmailSays($emails['ana@example.com'], 'Carla Dias', 'sábado, 12 de dezembro de 2026', '10h00 às 11h00', 'https://meet.google.com/abc-defg-hij');
        $this->assertEmailSays($emails['carla@example.com'], 'Ana Souza', 'Tenho prova.');
    }

    #[TestWith(['2026-12-08 22:00', false])]
    #[TestWith(['2026-12-09 07:00', true])]
    public function test_the_slot_starts_tomorrow_or_later(string $startsAt, bool $accepted): void
    {
        $tutor = User::factory()->tutor($this->topic)->create();

        $this->accept($tutor, LessonRequest::factory()->for($this->topic)->create(), $this->slot($tutor, $startsAt))
            ->assertInertiaFlash('message.type', $accepted ? 'success' : 'error');
    }

    public function test_the_slot_is_free_and_belongs_to_the_tutor(): void
    {
        [$tutor, $other] = User::factory(2)->tutor($this->topic)->create();
        $booked = $this->slot($tutor, '2026-12-12 10:00');
        Lesson::factory()->for($booked, 'slot')->create();
        $request = LessonRequest::factory()->for($this->topic)->create();

        foreach ([$booked, $this->slot($other, '2026-12-12 10:00')] as $slot) {
            $this->accept($tutor, $request, $slot)
                ->assertInertiaFlash('message', ['type' => 'error', 'text' => 'Este horário não está mais livre. Escolha outro.']);
        }

        $this->assertSame(LessonRequestStatus::Pending, $request->fresh()->status);
    }

    public function test_the_student_has_no_other_lesson_at_that_time_but_may_have_three_others(): void
    {
        $tutor = User::factory()->tutor($this->topic)->create();
        $request = LessonRequest::factory()->for($this->student, 'student')->for($this->topic)->create();

        foreach (['2026-12-12 10:00', '2026-12-13 10:00', '2026-12-14 10:00'] as $startsAt) {
            Lesson::factory()->for($this->student, 'student')->for(AvailabilitySlot::factory()->at($startsAt), 'slot')->create();
        }

        $this->accept($tutor, $request, $this->slot($tutor, '2026-12-12 10:00'))
            ->assertInertiaFlash('message', ['type' => 'error', 'text' => 'O aluno já tem outra aula neste horário.']);
        $this->accept($tutor, $request, $this->slot($tutor, '2026-12-09 10:00'))->assertInertiaFlash('message.type', 'success');
    }

    public function test_two_tutors_who_accept_the_same_request_create_one_lesson(): void
    {
        [$first, $second] = User::factory(2)->tutor($this->topic)->create();
        $request = LessonRequest::factory()->for($this->topic)->create();

        $this->accept($first, $request, $this->slot($first, '2026-12-12 10:00'));
        $this->accept($second, $request, $this->slot($second, '2026-12-13 10:00'))->assertInertiaFlash('message', [
            'type' => 'error',
            'text' => 'Esta solicitação não está mais pendente. Outra pessoa a aceitou ou o aluno a cancelou.',
        ]);

        $this->assertSame($first->id, Lesson::sole()->slot->tutor_id);
    }

    private function send(array $fields)
    {
        return $this->actingAs($this->student)->from('/aluno')->post('/aluno/solicitacoes', [
            'subject_id' => $this->topic->subject_id, 'topic_id' => null, 'weekday' => '', 'from_time' => '', 'until_time' => '', 'note' => '', ...$fields,
        ]);
    }

    private function accept(User $tutor, LessonRequest $request, AvailabilitySlot $slot, array $fields = [])
    {
        return $this->actingAs($tutor)->post("/solicitacoes/{$request->id}/aceitar", ['availability_slot_id' => $slot->id, ...$fields]);
    }

    private function slot(User $tutor, string $startsAt): AvailabilitySlot
    {
        return AvailabilitySlot::factory()->for($tutor, 'tutor')->at($startsAt)->create();
    }
}
