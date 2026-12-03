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

class BookLessonTest extends TestCase
{
    use Mailbox;

    private User $student;

    private User $tutor;

    private Topic $topic;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-08 15:00');
        $this->topic = Topic::factory()->for(Subject::factory()->create(['name' => 'Matemática']))->create(['name' => 'Logaritmos']);
        $this->tutor = User::factory()->tutor($this->topic)->create(['name' => 'Carla Dias', 'email' => 'carla@example.com']);
        $this->student = User::factory()->create(['name' => 'Ana Souza', 'email' => 'ana@example.com', 'phone' => '21999998888']);
        $this->actingAs($this->student);
    }

    public function test_a_student_books_a_lesson_and_both_people_get_an_email(): void
    {
        $this->slot('2026-12-12 10:00');

        $this->book('2026-12-12 10:00', 'Não entendo a <b>mudança de base</b>.')
            ->assertRedirect('/aluno')
            ->assertInertiaFlash('message', [
                'type' => 'success',
                'text' => 'Aula marcada! Seu tutor é Carla Dias. Enviamos os detalhes para o seu e-mail.',
            ]);

        $emails = collect($this->newEmails())->keyBy($this->recipient(...));
        $this->assertEqualsCanonicalizing(['ana@example.com', 'carla@example.com'], $emails->keys()->all());

        $lesson = ['Matemática', 'Logaritmos', 'sábado, 12 de dezembro de 2026', '10h00 às 11h00'];
        $this->assertEmailSays($emails['ana@example.com'], 'Carla Dias', ...$lesson);
        $this->assertEmailSays($emails['carla@example.com'], 'Ana Souza', 'Ensino Médio, 2º ano', 'ana@example.com', '21999998888',
            'Não entendo a <b>mudança de base</b>.', ...$lesson);
        $this->assertStringNotContainsString('<b>mudança', $emails['carla@example.com']->getHtmlBody());
    }

    public function test_the_page_has_only_active_subjects_and_topics(): void
    {
        Topic::factory()->for($this->topic->subject)->inactive()->create();
        $hidden = Topic::factory()->for(Subject::factory()->inactive())->create();

        $this->get('/aluno')->assertInertia(fn (Page $page) => $page->component('Student')
            ->count('subjects', 1)
            ->where('subjects.0.topics', [['id' => $this->topic->id, 'name' => 'Logaritmos']])
            ->where('chosenTopicId', null)
            ->where('times', null)
            ->where('limits', ['upcomingLessons' => 3, 'pendingRequests' => 3]));
        $this->get("/aluno?conteudo={$hidden->id}")->assertInertia(fn (Page $page) => $page->where('chosenTopicId', null));
    }

    public function test_the_page_has_only_the_times_with_a_free_tutor_for_the_topic(): void
    {
        $this->slot('2026-12-12 10:00');
        $this->slot('2026-12-12 10:00', User::factory()->tutor($this->topic)->create());
        $this->slot('2026-12-10 07:00');
        $this->slot('2026-12-09 22:00');
        $this->slot('2026-12-13 10:00', User::factory()->tutor(Topic::factory()->create())->create());
        $this->slot('2026-12-14 10:00', User::factory()->tutor($this->topic)->suspended()->create());
        Lesson::factory()->for($this->slot('2026-12-15 10:00'), 'slot')->create();

        $this->get("/aluno?conteudo={$this->topic->id}")->assertInertia(fn (Page $page) => $page
            ->where('chosenTopicId', $this->topic->id)
            ->where('times', [
                ['startsAt' => '2026-12-10T07:00:00-03:00', 'endsAt' => '2026-12-10T08:00:00-03:00'],
                ['startsAt' => '2026-12-12T10:00:00-03:00', 'endsAt' => '2026-12-12T11:00:00-03:00'],
            ]));
    }

    #[TestWith(['2026-12-09 22:00', false])]
    #[TestWith(['2026-12-10 07:00', true])]
    public function test_a_lesson_is_at_least_two_days_ahead(string $startsAt, bool $accepted): void
    {
        $this->slot($startsAt);

        $this->assertBooked($accepted, $this->book($startsAt), 'Escolha uma data com pelo menos 2 dias de antecedência.');
    }

    #[TestWith([2, true])]
    #[TestWith([3, false])]
    public function test_a_student_can_have_three_lessons_that_have_not_ended(int $lessons, bool $accepted): void
    {
        $this->lesson('2026-12-08 14:00');
        $this->lesson('2026-12-20 10:00', ['cancelled_at' => now()]);
        for ($lesson = 0; $lesson < $lessons; $lesson++) {
            $this->lesson(['2026-12-08 14:30', '2026-12-14 10:00', '2026-12-15 10:00'][$lesson]);
        }
        $this->slot('2026-12-12 10:00');

        $this->assertBooked($accepted, $this->book('2026-12-12 10:00'),
            'Você já tem 3 aulas marcadas, que é o limite. Depois de uma delas, ou se você cancelar uma, pode marcar outra.');
    }

    #[TestWith(['2026-12-12 09:00', 60, true])]
    #[TestWith(['2026-12-12 08:30', 91, false])]
    #[TestWith(['2026-12-12 10:00', 60, false])]
    #[TestWith(['2026-12-12 10:59', 60, false])]
    #[TestWith(['2026-12-12 11:00', 60, true])]
    public function test_two_lessons_of_a_student_never_overlap(string $startsAt, int $minutes, bool $accepted): void
    {
        $this->lesson($startsAt, minutes: $minutes);
        $this->slot('2026-12-12 10:00');

        $this->assertBooked($accepted, $this->book('2026-12-12 10:00'), 'Você já tem outra aula neste horário.');
    }

    public function test_each_suitable_tutor_can_be_chosen_and_nobody_else(): void
    {
        $suitable = [$this->tutor, User::factory()->tutor($this->topic)->create(), User::factory()->tutor($this->topic)->create()];
        $others = [
            User::factory()->tutor(Topic::factory()->create())->create(),
            User::factory()->tutor($this->topic)->suspended()->create(),
        ];

        foreach ([...$suitable, ...$others] as $tutor) {
            $this->slot('2026-12-12 10:00', $tutor);
        }
        Lesson::factory()->for($this->slot('2026-12-12 10:00', User::factory()->tutor($this->topic)->create()), 'slot')->create();

        $chosen = [];

        for ($booking = 0; $booking < 60; $booking++) {
            $this->book('2026-12-12 10:00')->assertInertiaFlash('message.type', 'success');
            $lesson = Lesson::latest('id')->first();
            $chosen[] = $lesson->slot->tutor_id;
            $lesson->delete();
        }

        $this->assertEqualsCanonicalizing(array_column($suitable, 'id'), array_values(array_unique($chosen)));
    }

    public function test_a_taken_time_goes_to_another_free_tutor_and_then_asks_for_another_time(): void
    {
        $this->slot('2026-12-12 10:00');
        $this->slot('2026-12-12 10:00', User::factory()->tutor($this->topic)->create());

        $this->assertBooked(true, $this->book('2026-12-12 10:00'));
        $this->actingAs(User::factory()->create());
        $this->assertBooked(true, $this->book('2026-12-12 10:00'));
        $this->actingAs(User::factory()->create());
        $this->assertBooked(false, $this->book('2026-12-12 10:00'), 'Este horário acabou de ser ocupado. Escolha outro.');
    }

    public function test_an_inactive_topic_and_an_empty_note_are_refused(): void
    {
        $this->slot('2026-12-12 10:00');
        $this->book('2026-12-12 10:00', '')->assertSessionHasErrors('note');
        $this->book('2026-12-12 10:00', str_repeat('a', 501))->assertSessionHasErrors('note');

        $this->topic->update(['is_active' => false]);
        $this->book('2026-12-12 10:00')->assertNotFound();

        $this->assertSame(0, Lesson::count());
    }

    private function book(string $startsAt, string $note = 'Não entendo a mudança de base.')
    {
        return $this->from('/aluno')->post('/aluno/aulas', [
            'topic_id' => $this->topic->id,
            'starts_at' => str_replace(' ', 'T', $startsAt).':00-03:00',
            'note' => $note,
        ]);
    }

    private function assertBooked(bool $accepted, $answer, ?string $message = null): void
    {
        $accepted
            ? $answer->assertInertiaFlash('message.type', 'success')
            : $answer->assertInertiaFlash('message', ['type' => 'error', 'text' => $message]);
    }

    private function slot(string $startsAt, ?User $tutor = null): AvailabilitySlot
    {
        return AvailabilitySlot::factory()->for($tutor ?? $this->tutor, 'tutor')->at($startsAt)->create();
    }

    private function lesson(string $startsAt, array $fields = [], int $minutes = 60): Lesson
    {
        return Lesson::factory()->for($this->student, 'student')
            ->for(AvailabilitySlot::factory()->at($startsAt, $minutes), 'slot')->create($fields);
    }
}
