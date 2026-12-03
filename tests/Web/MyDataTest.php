<?php

namespace Tests\Web;

use App\Enums\Role;
use App\Models\AvailabilitySlot;
use App\Models\Lesson;
use App\Models\Subject;
use App\Models\Topic;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Page;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Browsers;
use Tests\TestCase;

class MyDataTest extends TestCase
{
    use Browsers;

    private const array DATA = [
        'name' => 'Ana Lima',
        'phone' => '(11) 98888-7777',
        'state' => 'SP',
        'city' => 'Campinas',
        'education_level' => 'undergraduate',
        'school_year' => '1º',
        'course' => 'Estatística',
    ];

    #[TestWith(['student'])]
    #[TestWith(['tutor'])]
    #[TestWith(['admin'])]
    public function test_a_person_corrects_their_data(string $role): void
    {
        $user = User::factory()->create(['role' => $role, 'email' => 'ana@example.com']);

        $this->actingAs($user)->put('/meus-dados', self::DATA)->assertSessionHasNoErrors();

        $this->get('/meus-dados')->assertInertia(fn (Page $page) => $page->component('MyData')->where('account', [
            'name' => 'Ana Lima',
            'email' => 'ana@example.com',
            'phone' => '11988887777',
            'state' => 'SP',
            'city' => 'Campinas',
            'educationLevel' => 'undergraduate',
            'schoolYear' => '1º',
            'course' => 'Estatística',
        ]));
    }

    public function test_the_address_and_the_role_never_change_here(): void
    {
        $user = User::factory()->create(['email' => 'ana@example.com']);

        $this->actingAs($user)->put('/meus-dados', [...self::DATA, 'email' => 'other@example.com', 'role' => 'admin']);

        $this->assertSame(['ana@example.com', Role::Student], [$user->fresh()->email, $user->fresh()->role]);
    }

    public function test_the_education_rules_are_those_of_the_sign_up(): void
    {
        $this->actingAs(User::factory()->create());

        $this->put('/meus-dados', [...self::DATA, 'course' => ''])->assertSessionHasErrors('course');
        $this->put('/meus-dados', [...self::DATA, 'school_year' => ''])->assertSessionHasErrors('school_year');
        $this->put('/meus-dados', [...self::DATA, 'education_level' => 'high_school', 'school_year' => '5º'])->assertSessionHasErrors('school_year');
        $this->put('/meus-dados', [...self::DATA, 'education_level' => 'postgraduate'])->assertSessionHasErrors('education_level');
        $this->put('/meus-dados', [...self::DATA, 'education_level' => ''])->assertSessionHasErrors('education_level');
        $this->put('/meus-dados', [...self::DATA, 'phone' => 'não tenho'])->assertSessionHasErrors('phone');

        $this->actingAs(User::factory()->tutor()->create())
            ->put('/meus-dados', [...self::DATA, 'education_level' => 'postgraduate'])
            ->assertSessionHasNoErrors();
    }

    public function test_an_admin_needs_no_place_and_no_education(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->put('/meus-dados', ['name' => 'Elisa', 'phone' => '', 'state' => '', 'city' => '', 'education_level' => '', 'school_year' => '', 'course' => ''])
            ->assertSessionHasNoErrors();
    }

    public function test_a_new_password_needs_the_current_one(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->changePassword('wrong-password', 'newpass8')->assertSessionHasErrors('current_password');
        $this->changePassword('senha1234', '1234567')->assertSessionHasErrors('password');
        $this->changePassword('senha1234', 'newpass8', 'different')->assertSessionHasErrors('password');
        $this->changePassword('senha1234', 'newpass8')->assertSessionHasNoErrors();

        $this->post('/sair');
        $this->post('/entrar', ['email' => $user->email, 'password' => 'newpass8'])->assertRedirect('/aluno');
    }

    public function test_a_new_password_ends_the_other_sessions_and_keeps_the_current_one(): void
    {
        $user = User::factory()->create();
        $this->logInWith('phone', $user);
        $this->logInWith('computer', $user);

        $this->inBrowser('computer', 'PUT', '/meus-dados/senha', [
            'current_password' => 'senha1234', 'password' => 'newpass8', 'password_confirmation' => 'newpass8',
        ])->assertSessionHasNoErrors();

        $this->inBrowser('computer', 'GET', '/meus-dados')->assertOk();
        $this->assertLoggedOut('phone');
    }

    public function test_a_student_sees_the_lessons_that_ended_and_that_nobody_cancelled(): void
    {
        $this->travelTo('2026-12-08 15:00');
        $student = User::factory()->create();
        [$mathematics, $physics, $computing] = Subject::factory(3)->create();

        foreach ([
            ['2026-12-01 10:00', $mathematics, null],
            ['2026-12-02 10:00', $mathematics, null],
            ['2026-12-08 14:00', $physics, null],
            ['2026-12-08 14:30', $computing, null],
            ['2026-12-03 10:00', $computing, '2026-12-02 10:00'],
        ] as [$startsAt, $subject, $cancelledAt]) {
            Lesson::factory()
                ->for(AvailabilitySlot::factory()->at($startsAt), 'slot')
                ->for($student, 'student')
                ->for(Topic::factory()->for($subject))
                ->create(['cancelled_at' => $cancelledAt]);
        }

        Lesson::factory()->for(AvailabilitySlot::factory()->at('2026-12-01 10:00'), 'slot')->create();

        $this->actingAs($student)->get('/meus-dados')
            ->assertInertia(fn (Page $page) => $page->where('lessonNumbers', ['lessons' => 3, 'subjects' => 2]));
        $this->actingAs(User::factory()->tutor()->create())->get('/meus-dados')
            ->assertInertia(fn (Page $page) => $page->where('lessonNumbers', null));
    }

    private function changePassword(string $current, string $new, ?string $confirmation = null)
    {
        return $this->put('/meus-dados/senha', [
            'current_password' => $current, 'password' => $new, 'password_confirmation' => $confirmation ?? $new,
        ]);
    }
}
