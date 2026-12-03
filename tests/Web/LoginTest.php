<?php

namespace Tests\Web;

use App\Models\User;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class LoginTest extends TestCase
{
    #[TestWith(['student', '/aluno'])]
    #[TestWith(['tutor', '/tutor'])]
    #[TestWith(['admin', '/admin'])]
    public function test_a_person_goes_to_the_area_of_their_role(string $role, string $area): void
    {
        $user = User::factory()->create(['role' => $role]);

        $this->login($user->email)->assertRedirect($area);
        $this->assertAuthenticatedAs($user);
    }

    public function test_a_password_of_the_old_site_works(): void
    {
        User::factory()->create(['email' => 'ana@example.com']);

        // The old site saved this text for the password "antiga".
        User::query()->update(['password' => '$2y$10$mv.vBMWJIjSXwcliY/Rn5ewbPvbteaJhs3FZ4uK52MJN41Kc2YFbi']);

        $this->login('ana@example.com', 'antiga')->assertRedirect('/aluno');
    }

    public function test_the_address_works_in_capital_letters_and_with_spaces(): void
    {
        User::factory()->create(['email' => 'ana@example.com']);

        $this->login(' Ana@Example.com ')->assertRedirect('/aluno');
    }

    public function test_a_person_goes_to_the_page_they_asked_for_first(): void
    {
        $user = User::factory()->create();

        $this->get('/meus-dados')->assertRedirect('/entrar');
        $this->login($user->email)->assertRedirect('/meus-dados');
    }

    public function test_a_wrong_password_and_an_unknown_address_give_the_same_message(): void
    {
        User::factory()->create(['email' => 'ana@example.com']);

        foreach (['ana@example.com', 'nobody@example.com'] as $email) {
            $this->login($email, 'wrong-password')->assertSessionHasErrors(['email' => 'E-mail ou senha incorretos.']);
        }

        $this->assertGuest();
    }

    public function test_after_5_failed_attempts_the_next_one_must_wait(): void
    {
        $this->freezeSecond();
        $user = User::factory()->create();

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->login($user->email, 'wrong-password')->assertSessionHasErrors(['email' => 'E-mail ou senha incorretos.']);
        }

        $this->travel(20)->seconds();
        $this->login($user->email)
            ->assertSessionHasErrors(['email' => 'Muitas tentativas. Espere 40 segundos e tente de novo.']);
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.9'])->login($user->email)->assertRedirect('/aluno');
        $this->post('/sair');

        $this->travel(40)->seconds();
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])->login($user->email)->assertRedirect('/aluno');
    }

    public function test_similar_unicode_addresses_cannot_match_an_account(): void
    {
        User::factory()->create(['email' => 'ana@example.com']);

        foreach (["an\u{00AD}a@example.com", "an\u{200D}a@example.com", 'ãna@example.com', 'ａna@example.com'] as $variant) {
            $this->login($variant)->assertSessionHasErrors(['email' => 'E-mail ou senha incorretos.']);
        }

        $this->assertGuest();
    }

    public function test_a_suspended_person_sees_until_when_the_suspension_lasts(): void
    {
        $this->travelTo('2026-12-08 10:00');
        $user = User::factory()->create(['suspended_until' => '2026-12-10 14:30']);

        $this->login($user->email, 'wrong-password')->assertSessionHasErrors(['email' => 'E-mail ou senha incorretos.']);
        $this->login($user->email)
            ->assertSessionHasErrors(['email' => 'Sua conta está suspensa até 10/12/2026, 14h30. Se precisar de ajuda, escreva para extensao@impatech.edu.br.']);
        $this->assertGuest();

        $this->travelTo('2026-12-10 14:30');
        $this->login($user->email)->assertRedirect('/aluno');
    }

    public function test_a_person_who_did_not_confirm_the_address_cannot_log_in(): void
    {
        $user = User::factory()->unconfirmed()->create();

        $this->login($user->email)
            ->assertSessionHasErrors(['email' => 'Confirme seu e-mail antes de entrar. O link está na mensagem que enviamos para você.']);
        $this->assertGuest();
    }

    public function test_logging_out_ends_the_session(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post('/sair')->assertRedirect('/');

        $this->assertGuest();
        $this->get('/meus-dados')->assertRedirect('/entrar');
    }

    public function test_a_person_who_is_logged_in_skips_the_login_page(): void
    {
        $this->actingAs(User::factory()->tutor()->create());

        $this->get('/entrar')->assertRedirect('/tutor');
    }

    private function login(string $email, string $password = 'senha1234')
    {
        return $this->from('/entrar')->post('/entrar', ['email' => $email, 'password' => $password]);
    }
}
