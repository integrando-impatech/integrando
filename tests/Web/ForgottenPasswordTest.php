<?php

namespace Tests\Web;

use App\Models\User;
use Inertia\Testing\AssertableInertia as Page;
use Tests\Support\Browsers;
use Tests\Support\Mailbox;
use Tests\TestCase;

class ForgottenPasswordTest extends TestCase
{
    use Browsers;
    use Mailbox;

    public function test_a_person_chooses_a_new_password_and_logs_in(): void
    {
        $user = User::factory()->create(['email' => 'ana@gmail.com']);

        $link = $this->askForLink('Ana@gmail.com');
        $this->get($link)->assertInertia(fn (Page $page) => $page
            ->component('ResetPassword')->where('link', 'valid')->where('email', 'ana@gmail.com'));

        $this->choose($link, 'newpass8')->assertRedirect('/entrar');

        $this->post('/entrar', ['email' => $user->email, 'password' => 'senha1234'])->assertSessionHasErrors('email');
        $this->post('/entrar', ['email' => $user->email, 'password' => 'newpass8'])->assertRedirect('/aluno');
    }

    public function test_the_answer_is_the_same_for_every_address(): void
    {
        User::factory()->create(['email' => 'ana@gmail.com']);

        $answers = array_map(function (string $email) {
            $answer = $this->post('/esqueci-a-senha', ['email' => $email]);

            return [$answer->status(), $answer->headers->get('Location'), session()->pull('inertia.flash_data')];
        }, ['ana@gmail.com', 'unknown@gmail.com']);

        $this->assertNotNull($answers[0][2]);
        $this->assertSame($answers[0], $answers[1]);
        $this->assertSame([], $this->newEmailTo('ana@gmail.com')->getBcc());
    }

    public function test_an_address_has_a_limit_of_emails_per_minute(): void
    {
        for ($request = 1; $request <= 3; $request++) {
            $this->post('/esqueci-a-senha', ['email' => 'ana@gmail.com'])->assertSessionHasNoErrors();
        }

        $this->post('/esqueci-a-senha', ['email' => 'ana@gmail.com'])->assertSessionHasErrors('email');
        $this->post('/esqueci-a-senha', ['email' => 'other@gmail.com'])->assertSessionHasNoErrors();
    }

    public function test_the_link_works_for_one_hour_and_only_once(): void
    {
        $this->freezeSecond();
        User::factory()->create(['email' => 'ana@gmail.com']);
        $link = $this->askForLink('ana@gmail.com');

        $this->travel(61)->minutes();
        $this->get($link)->assertInertia(fn (Page $page) => $page->where('link', 'invalid')->where('email', null));
        $this->choose($link, 'newpass8')->assertRedirectContains('/redefinir-senha');

        $this->travel(-2)->minutes();
        $this->choose($link, 'newpass8')->assertRedirect('/entrar');
        $this->choose($link, 'another-one')->assertRedirectContains('/redefinir-senha');
        $this->post('/entrar', ['email' => 'ana@gmail.com', 'password' => 'newpass8'])->assertRedirect('/aluno');
    }

    public function test_the_new_password_has_at_least_8_characters_and_is_typed_twice(): void
    {
        User::factory()->create(['email' => 'ana@gmail.com']);
        $link = $this->askForLink('ana@gmail.com');

        $this->choose($link, '1234567')->assertSessionHasErrors('password');
        $this->choose($link, '12345678', 'different')->assertSessionHasErrors('password');
        $this->choose($link, '12345678')->assertSessionHasNoErrors();
    }

    public function test_a_new_password_ends_the_open_sessions(): void
    {
        $user = User::factory()->create();
        $link = $this->askForLink($user->email);
        $this->logInWith('phone', $user);
        $this->logInWith('computer', $user);

        $this->inBrowser('other', 'POST', $link, ['password' => 'newpass8', 'password_confirmation' => 'newpass8']);

        $this->assertLoggedOut('phone');
        $this->assertLoggedOut('computer');
    }

    public function test_a_suspended_person_can_choose_a_password_but_not_log_in(): void
    {
        $user = User::factory()->suspended()->create();

        $this->choose($this->askForLink($user->email), 'newpass8')->assertRedirect('/entrar');

        $this->post('/entrar', ['email' => $user->email, 'password' => 'newpass8'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    private function askForLink(string $email): string
    {
        $this->post('/esqueci-a-senha', ['email' => $email])->assertRedirect('/esqueci-a-senha');

        return $this->linkIn($this->newEmailTo(strtolower($email)));
    }

    private function choose(string $link, string $password, ?string $confirmation = null)
    {
        return $this->from($link)->post($link, ['password' => $password, 'password_confirmation' => $confirmation ?? $password]);
    }
}
