<?php

namespace Tests\Web;

use App\Enums\Role;
use App\Models\AvailabilitySlot;
use App\Models\Lesson;
use App\Models\LessonRequest;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Page;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Browsers;
use Tests\Support\Mailbox;
use Tests\TestCase;

class ManageAccountsTest extends TestCase
{
    use Browsers;
    use Mailbox;

    private User $admin;

    private User $ana;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-08 15:00');
        $this->admin = User::factory()->admin()->create(['name' => 'Elisa Moreira', 'email' => 'elisa@example.com']);
        $this->ana = User::factory()->create(['name' => 'Ana Araújo', 'email' => 'ana.a@example.com']);
    }

    #[TestWith(['araujo'])]
    #[TestWith(['ÁNA'])]
    #[TestWith(['ANA.A@'])]
    #[TestWith([' Ana Araújo '])]
    public function test_the_search_finds_a_part_of_a_name_or_of_an_address(string $search): void
    {
        User::factory()->create(['name' => 'Bruno Lima', 'email' => 'bruno@example.com']);

        $this->actingAs($this->admin)->get('/admin/contas?'.http_build_query(['busca' => $search]))
            ->assertInertia(fn (Page $page) => $page->component('Admin/Accounts')
                ->where('search', trim($search))
                ->where('more', false)
                ->where('accounts', [[
                    'id' => $this->ana->id, 'name' => 'Ana Araújo', 'email' => 'ana.a@example.com', 'phone' => '21999990000',
                    'role' => 'student', 'state' => 'RJ', 'city' => 'Rio de Janeiro',
                    'educationLevel' => 'high_school', 'schoolYear' => '2º', 'course' => null,
                    'confirmed' => true, 'suspendedUntil' => null, 'isSelf' => false,
                ]]));
    }

    public function test_the_search_has_no_special_characters_and_shows_50_accounts(): void
    {
        User::factory(50)->create(['name' => '100%']);
        $this->actingAs($this->admin);

        $this->get('/admin/contas')->assertInertia(fn (Page $page) => $page->where('accounts', null));
        $this->get('/admin/contas?busca=_')->assertInertia(fn (Page $page) => $page->where('accounts', []));
        $this->get('/admin/contas?busca=0%25')->assertInertia(fn (Page $page) => $page->count('accounts', 50)->where('more', false));
        User::factory()->create(['name' => '100%']);
        $this->get('/admin/contas?busca=0%25')->assertInertia(fn (Page $page) => $page->count('accounts', 50)->where('more', true));
        $this->get('/admin/contas?busca=elisa')->assertInertia(fn (Page $page) => $page->where('accounts.0.isSelf', true));
    }

    public function test_a_new_password_ends_the_open_sessions(): void
    {
        $this->logInWith('computer of Ana', $this->ana);
        $this->logInWith('computer of the admin', $this->admin);

        $this->inBrowser('computer of the admin', 'PUT', "/admin/contas/{$this->ana->id}/senha", ['password' => '12345678']);

        $this->assertLoggedOut('computer of Ana');
        $this->logInWith('computer of Ana', $this->ana, '12345678');
        $this->inBrowser('computer of the admin', 'GET', '/admin')->assertOk();
    }

    public function test_a_new_password_confirms_an_unconfirmed_account(): void
    {
        $tutor = User::factory()->tutor()->unconfirmed()->create();

        $this->actingAs($this->admin)->put("/admin/contas/{$tutor->id}/senha", ['password' => '12345678'])
            ->assertSessionHasNoErrors();

        $this->post('/sair');
        $this->post('/entrar', ['email' => $tutor->email, 'password' => '12345678'])->assertRedirect('/tutor');
    }

    public function test_a_password_has_8_characters_and_a_suspension_has_1_day(): void
    {
        $this->actingAs($this->admin);

        $this->put("/admin/contas/{$this->ana->id}/senha", ['password' => '1234567'])->assertSessionHasErrors('password');
        $this->put("/admin/contas/{$this->ana->id}/suspensao", ['days' => '0'])->assertSessionHasErrors('days');
        $this->put("/admin/contas/{$this->ana->id}/suspensao", ['days' => '1.5'])->assertSessionHasErrors('days');
    }

    public function test_a_suspension_ends_the_open_sessions_and_keeps_the_lessons(): void
    {
        $lesson = Lesson::factory()->for($this->ana, 'student')->create();
        $this->logInWith('computer of Ana', $this->ana);
        $this->logInWith('phone of Ana', $this->ana);
        $this->logInWith('computer of the admin', $this->admin);
        $address = "/admin/contas/{$this->ana->id}/suspensao";

        $this->inBrowser('computer of the admin', 'PUT', $address, ['days' => '1']);

        $this->assertLoggedOut('computer of Ana');
        $this->inBrowser('computer of Ana', 'POST', '/entrar', ['email' => 'ana.a@example.com', 'password' => 'senha1234']);
        $this->assertLoggedOut('computer of Ana');
        $this->inBrowser('computer of the admin', 'GET', '/admin/contas?busca=ana.a@')->assertInertia(fn (Page $page) => $page
            ->where('accounts.0.suspendedUntil', '2026-12-09T15:00:00-03:00'));
        $this->assertNull($lesson->fresh()->cancelled_at);

        $this->inBrowser('computer of the admin', 'DELETE', $address);
        $this->assertLoggedOut('phone of Ana');
        $this->logInWith('computer of Ana', $this->ana);
    }

    public function test_a_suspended_tutor_gets_no_new_lessons(): void
    {
        $topic = Topic::factory()->create();
        $tutor = User::factory()->tutor($topic)->create();
        AvailabilitySlot::factory()->for($tutor, 'tutor')->at('2026-12-12 10:00')->create();
        $times = fn () => $this->actingAs($this->ana)->get("/aluno?conteudo={$topic->id}")->inertiaProps('times');
        $this->assertCount(1, $times());

        $this->actingAs($this->admin)->put("/admin/contas/{$tutor->id}/suspensao", ['days' => 3]);

        $this->assertSame([], $times());
        $this->travel(3)->days();
        AvailabilitySlot::factory()->for($tutor, 'tutor')->at('2026-12-20 10:00')->create();
        $this->assertCount(1, $times());
    }

    public function test_a_removed_student_leaves_only_past_lessons_without_their_data(): void
    {
        $tutor = User::factory()->tutor()->create();
        $past = $this->lesson($tutor, '2026-12-05 10:00');
        $cancelled = $this->lesson($tutor, '2026-12-06 10:00', ['cancelled_at' => '2026-12-01 10:00', 'cancelled_by_id' => $this->ana->id]);
        $upcoming = $this->lesson($tutor, '2026-12-12 10:00');
        LessonRequest::factory()->for($this->ana, 'student')->create();
        DB::table('sessions')->insert(['id' => 'x', 'user_id' => $this->ana->id, 'payload' => '', 'last_activity' => 0]);
        $hours = fn () => $this->get('/admin/horas')->inertiaProps('tutors');
        $this->actingAs($this->admin);
        $before = $hours();

        $this->remove($this->ana, 'Ana.A@example.com')->assertSessionHasNoErrors()->assertInertiaFlash('message.type', 'success');

        $emails = collect($this->newEmails())->keyBy($this->recipient(...));
        $this->assertEqualsCanonicalizing(['ana.a@example.com', $tutor->email], $emails->keys()->all());
        $this->assertEmailSays($emails[$tutor->email], 'Ana Araújo', 'sábado, 12 de dezembro de 2026');

        $this->assertModelMissing($this->ana);
        $this->assertSame(0, LessonRequest::count());
        $this->assertSame(0, DB::table('sessions')->where('user_id', $this->ana->id)->count());
        foreach ([$past, $cancelled, $upcoming] as $lesson) {
            $this->assertSame([null, null], [$lesson->fresh()->student_id, $lesson->fresh()->note]);
        }
        $this->assertNull($past->fresh()->cancelled_at);
        $this->assertNotNull($upcoming->fresh()->cancelled_at);
        $this->assertSame($before, $hours());
    }

    public function test_a_tutor_without_past_slots_can_be_removed(): void
    {
        $tutor = User::factory()->tutor(Topic::factory()->create())->create(['email' => 'carla@example.com']);
        $lesson = $this->lesson($tutor, '2026-12-12 10:00');
        AvailabilitySlot::factory()->for($tutor, 'tutor')->at('2026-12-08 14:01')->create();
        User::factory()->create(['referred_by_id' => $tutor->id]);

        $this->actingAs($this->admin);
        $this->remove($tutor, 'carla@example.com')->assertSessionHasNoErrors();

        $this->assertEqualsCanonicalizing(['ana.a@example.com', 'carla@example.com'], array_map($this->recipient(...), $this->newEmails()));
        $this->assertModelMissing($tutor);
        $this->assertModelMissing($lesson);
        $this->assertSame(0, AvailabilitySlot::count());
    }

    public function test_a_tutor_with_a_past_slot_cannot_be_removed(): void
    {
        $tutor = User::factory()->tutor()->create(['email' => 'carla@example.com']);
        AvailabilitySlot::factory()->for($tutor, 'tutor')->at('2026-12-08 14:00')->create();
        $lesson = $this->lesson($tutor, '2026-12-12 10:00');

        $this->actingAs($this->admin);
        $errors = $this->remove($tutor, 'carla@example.com')->assertSessionHasErrors('account')->baseResponse->getSession()->get('errors');

        $this->assertStringContainsString('Suspenda a conta em vez de removê-la.', $errors->first('account'));
        $this->assertModelExists($tutor);
        $this->assertNull($lesson->fresh()->cancelled_at);
        $this->assertSame([], $this->newEmails());
    }

    public function test_a_removal_needs_the_address_of_the_account(): void
    {
        $this->actingAs($this->admin);

        $this->remove($this->ana, '')->assertSessionHasErrors('email');
        $this->remove($this->ana, 'elisa@example.com')->assertSessionHasErrors('email');

        $this->assertModelExists($this->ana);
    }

    public function test_admins_cannot_suspend_or_remove_their_own_account(): void
    {
        $this->actingAs($this->admin);
        $refusal = ['type' => 'error', 'text' => 'Você não pode suspender nem remover a sua própria conta.'];

        $this->put("/admin/contas/{$this->admin->id}/suspensao", ['days' => 1])->assertInertiaFlash('message', $refusal);
        $this->remove($this->admin, 'elisa@example.com')->assertInertiaFlash('message', $refusal);

        $this->assertFalse($this->admin->fresh()->isSuspended());
    }

    public function test_an_admin_can_remove_another_admin(): void
    {
        $other = User::factory()->create(['role' => Role::Admin, 'email' => 'other@example.com']);
        $this->lesson(User::factory()->tutor()->create(), '2026-12-05 10:00', ['cancelled_at' => '2026-12-01', 'cancelled_by_id' => $other->id]);

        $this->actingAs($this->admin);
        $this->remove($other, 'other@example.com')->assertSessionHasNoErrors();

        $this->assertModelMissing($other);
    }

    private function remove(User $user, string $email)
    {
        return $this->delete("/admin/contas/{$user->id}", ['email' => $email]);
    }

    private function lesson(User $tutor, string $startsAt, array $fields = []): Lesson
    {
        return Lesson::factory()->for($this->ana, 'student')
            ->for(AvailabilitySlot::factory()->for($tutor, 'tutor')->at($startsAt), 'slot')->create($fields);
    }
}
