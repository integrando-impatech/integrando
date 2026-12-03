<?php

namespace Tests\Web;

use App\Enums\EducationLevel;
use App\Enums\Role;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Page;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Mailbox;
use Tests\TestCase;

class SignUpTest extends TestCase
{
    use Mailbox;

    public function test_a_visitor_signs_up_confirms_the_address_and_logs_in(): void
    {
        $this->signUp(['email' => 'Ana.Souza@GMAIL.com'])->assertRedirect('/cadastro');
        $this->get('/cadastro')->assertInertia(fn (Page $page) => $page->where('sentTo', 'ana.souza@gmail.com'));
        $this->get('/')->assertInertia(fn (Page $page) => $page->where('studentCount', 0));

        $email = $this->newEmailTo('ana.souza@gmail.com');
        $this->assertSame([], $email->getBcc());
        $link = $this->linkIn($email);

        $this->get($link)->assertInertia(fn (Page $page) => $page->component('ConfirmEmail')->where('link', 'valid'));
        $this->assertFalse(User::sole()->isConfirmed());

        $this->post($link)->assertRedirect('/entrar')->assertInertiaFlash('message.type', 'success');
        $this->get('/')->assertInertia(fn (Page $page) => $page->where('studentCount', 1));

        $this->post('/entrar', ['email' => 'ana.souza@gmail.com', 'password' => '12345678'])->assertRedirect('/aluno');

        $student = User::sole();
        $this->assertSame(Role::Student, $student->role);
        $this->assertSame(
            ['Ana Souza', '21999998888', 'RJ', 'Niterói', EducationLevel::HighSchool, '2º', null],
            [$student->name, $student->phone, $student->state, $student->city, $student->education_level, $student->school_year, $student->course],
        );
    }

    public function test_an_undergraduate_gives_a_course_and_a_year_and_no_phone(): void
    {
        $this->signUp(['education_level' => 'undergraduate', 'school_year' => '5º', 'course' => 'Física', 'phone' => ''])
            ->assertSessionHasNoErrors();

        $student = User::sole();
        $this->assertSame(
            [EducationLevel::Undergraduate, '5º', 'Física', null],
            [$student->education_level, $student->school_year, $student->course, $student->phone],
        );
    }

    #[TestWith([['name' => ''], 'name'])]
    #[TestWith([['email' => 'ana@hotmail.com'], 'email'])]
    #[TestWith([['email' => 'ana@impatech.edu.br'], 'email'])]
    #[TestWith([['email' => 'ana@gmail.com.br'], 'email'])]
    #[TestWith([['password' => '1234567'], 'password'])]
    #[TestWith([['phone' => '99998888'], 'phone'])]
    #[TestWith([['phone' => 'não tenho'], 'phone'])]
    #[TestWith([['phone' => '---'], 'phone'])]
    #[TestWith([['state' => 'XX'], 'state'])]
    #[TestWith([['city' => ''], 'city'])]
    #[TestWith([['education_level' => ''], 'education_level'])]
    #[TestWith([['education_level' => 'postgraduate', 'course' => 'Física'], 'education_level'])]
    #[TestWith([['school_year' => ''], 'school_year'])]
    #[TestWith([['school_year' => '5º'], 'school_year'])]
    #[TestWith([['education_level' => 'undergraduate', 'course' => ''], 'course'])]
    #[TestWith([['terms' => false], 'terms'])]
    #[TestWith([['referral_code' => 'unknown'], 'referral_code'])]
    public function test_a_problem_has_its_message_beside_its_field(array $fields, string $field): void
    {
        $this->signUp($fields)->assertRedirect('/cadastro')->assertSessionHasErrors($field);

        $this->assertCount(1, session('errors')->getBag('default')->keys());
        $this->assertSame(0, User::count());
    }

    public function test_a_referral_link_keeps_the_tutor_who_invited_the_student(): void
    {
        $tutor = User::factory()->tutor()->create();
        $tutor->referralLink()->create(['code' => 'tutora-carla']);

        $this->get('/cadastro?af_link=tutora-carla')
            ->assertInertia(fn (Page $page) => $page->component('SignUp')->where('referralCode', 'tutora-carla')->where('sentTo', null));

        $this->signUp(['referral_code' => 'tutora-carla'])->assertSessionHasNoErrors();

        $this->assertSame($tutor->id, User::firstWhere('email', 'ana.souza@gmail.com')->referred_by_id);
    }

    public function test_the_confirmation_link_works_for_one_hour(): void
    {
        $this->freezeSecond();
        $this->signUp();
        $link = $this->linkIn($this->newEmailTo('ana.souza@gmail.com'));

        $this->travel(61)->minutes();
        $this->get($link)->assertInertia(fn (Page $page) => $page->where('link', 'invalid'));
        $this->followingRedirects()->post($link)->assertInertia(fn (Page $page) => $page->where('link', 'invalid'));
        $this->assertFalse(User::sole()->isConfirmed());

        $this->travel(-2)->minutes();
        $this->post($link);
        $this->assertTrue(User::sole()->isConfirmed());
    }

    public function test_the_confirmation_link_works_once_and_only_for_its_account(): void
    {
        $this->signUp();
        $link = $this->linkIn($this->newEmailTo('ana.souza@gmail.com'));
        $other = User::factory()->unconfirmed()->create();

        $this->get(preg_replace('/conta=\d+/', 'conta='.$other->id, $link))
            ->assertInertia(fn (Page $page) => $page->where('link', 'invalid'));

        $this->post($link)->assertRedirect('/entrar');
        $this->get($link)->assertInertia(fn (Page $page) => $page->where('link', 'invalid'));
        $this->get('/confirmar-email')->assertInertia(fn (Page $page) => $page->where('link', null));
    }

    public function test_a_person_asks_for_another_confirmation_email(): void
    {
        $this->signUp();
        $this->newEmails();

        $this->resend('Ana.Souza@gmail.com');

        $this->post($this->linkIn($this->newEmailTo('ana.souza@gmail.com')));
        $this->assertTrue(User::sole()->isConfirmed());
    }

    public function test_the_answer_to_the_request_is_the_same_for_every_address(): void
    {
        User::factory()->create(['email' => 'confirmed@example.com']);
        User::factory()->unconfirmed()->create(['email' => 'waiting@example.com']);

        $answers = array_map(function (string $email) {
            $answer = $this->resend($email);

            return [$answer->status(), $answer->headers->get('Location'), session()->pull('inertia.flash_data')];
        }, ['confirmed@example.com', 'waiting@example.com', 'unknown@example.com']);

        $this->assertNotNull($answers[0][2]);
        $this->assertSame([$answers[0], $answers[0], $answers[0]], $answers);
        $this->newEmailTo('waiting@example.com');
    }

    public function test_an_address_has_a_limit_of_emails_per_minute(): void
    {
        foreach (['ana@example.com', 'unknown@example.com'] as $email) {
            for ($request = 1; $request <= 3; $request++) {
                $this->resend($email)->assertSessionHasNoErrors();
            }

            $this->resend($email)->assertSessionHasErrors('email');
        }

        $this->travel(1)->minutes();
        $this->resend('ana@example.com')->assertSessionHasNoErrors();
    }

    public function test_a_new_sign_up_replaces_an_account_that_nobody_confirmed(): void
    {
        $this->signUp(['name' => 'Someone else', 'password' => 'not-the-owner']);
        $oldLink = $this->linkIn($this->newEmailTo('ana.souza@gmail.com'));

        $this->signUp(['name' => 'Ana Souza'])->assertSessionHasNoErrors();
        $newLink = $this->linkIn($this->newEmailTo('ana.souza@gmail.com'));

        $this->get($oldLink)->assertInertia(fn (Page $page) => $page->where('link', 'invalid'));
        $this->post($newLink);
        $this->assertSame('Ana Souza', User::sole()->name);
        $this->post('/entrar', ['email' => 'ana.souza@gmail.com', 'password' => 'not-the-owner'])->assertSessionHasErrors('email');
    }

    public function test_a_sign_up_never_replaces_a_confirmed_account_or_a_tutor(): void
    {
        User::factory()->create(['email' => 'confirmed@gmail.com', 'name' => 'Owner']);
        User::factory()->tutor()->unconfirmed()->create(['email' => 'tutor@gmail.com', 'name' => 'Owner']);

        foreach (['confirmed@gmail.com', 'tutor@gmail.com'] as $email) {
            $this->signUp(['email' => $email])->assertSessionHasErrors(['email' => 'Este e-mail já tem uma conta.']);
            $this->assertSame('Owner', User::firstWhere('email', $email)->name);
        }

        $this->assertSame([], $this->newEmails());
    }

    private function signUp(array $fields = [])
    {
        return $this->from('/cadastro')->post('/cadastro', [
            'name' => 'Ana Souza',
            'email' => 'ana.souza@gmail.com',
            'password' => '12345678',
            'phone' => '+55 (21) 99999-8888',
            'state' => 'RJ',
            'city' => 'Niterói',
            'education_level' => 'high_school',
            'school_year' => '2º',
            'course' => '',
            'referral_code' => '',
            'terms' => true,
            ...$fields,
        ]);
    }

    private function resend(string $email)
    {
        return $this->from('/confirmar-email')->post('/confirmar-email/reenviar', ['email' => $email]);
    }
}
