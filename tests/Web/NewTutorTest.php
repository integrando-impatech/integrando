<?php

namespace Tests\Web;

use App\Enums\Role;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Page;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Mailbox;
use Tests\TestCase;

class NewTutorTest extends TestCase
{
    use Mailbox;

    protected function setUp(): void
    {
        parent::setUp();

        config(['integrando.mail_copy_to' => 'copia@example.com']);
        $this->actingAs(User::factory()->admin()->create());
    }

    public function test_a_new_tutor_chooses_a_password_and_logs_in(): void
    {
        $this->freezeSecond();
        $this->create(['role' => 'admin', 'password' => 'chosen-by-admin', 'email_verified_at' => '2026-01-01'])->assertSessionHasNoErrors();

        $tutor = User::firstWhere('email', 'carla.dias@impatech.edu.br');
        $this->assertSame(['Carla Dias', Role::Tutor, null], [$tutor->name, $tutor->role, $tutor->email_verified_at]);

        $email = $this->newEmailTo('carla.dias@impatech.edu.br');
        $this->assertSame([], $email->getBcc());
        $link = $this->linkIn($email);
        $this->post('/sair');
        $this->logIn('chosen-by-admin')->assertSessionHasErrors('email');

        $this->travel(7)->days();
        $this->get($link)->assertInertia(fn (Page $page) => $page->component('ResetPassword')->where('link', 'valid'));
        $this->post($link, ['password' => 'senha5678', 'password_confirmation' => 'senha5678'])->assertRedirect('/entrar');
        $this->logIn('senha5678')->assertRedirect('/tutor');

        $this->get($link)->assertInertia(fn (Page $page) => $page->where('link', 'invalid'));
    }

    public function test_an_old_link_is_replaced_on_the_forgotten_password_page(): void
    {
        $this->create();
        $link = $this->linkIn($this->newEmailTo('carla.dias@impatech.edu.br'));
        $this->post('/sair');
        $this->travel(7 * 24 * 60 + 1)->minutes();
        $this->get($link)->assertInertia(fn (Page $page) => $page->where('link', 'invalid'));

        $this->post('/esqueci-a-senha', ['email' => 'carla.dias@impatech.edu.br']);
        $link = $this->linkIn($this->newEmailTo('carla.dias@impatech.edu.br'));

        $this->post($link, ['password' => 'senha5678', 'password_confirmation' => 'senha5678']);
        $this->logIn('senha5678')->assertRedirect('/tutor');
    }

    #[TestWith(['carla@gmail.com', true])]
    #[TestWith(['Carla@GMAIL.com', true])]
    #[TestWith(['carla@impatech.edu.br', true])]
    #[TestWith(['carla@impatech.org.br', false])]
    #[TestWith(['carla@sub.impatech.edu.br', false])]
    #[TestWith(['carla@gmail.com.br', false])]
    public function test_the_address_has_one_of_two_endings(string $email, bool $accepted): void
    {
        $answer = $this->create(['email' => $email]);

        $accepted ? $answer->assertSessionHasNoErrors() : $answer->assertSessionHasErrors('email');
    }

    public function test_an_address_that_has_an_account_gives_a_message(): void
    {
        User::factory()->unconfirmed()->create(['email' => 'carla.dias@impatech.edu.br']);

        $this->create()->assertSessionHasErrors(['email' => 'Este e-mail já tem uma conta.']);
    }

    public function test_the_place_and_the_education_are_required(): void
    {
        $this->create(['name' => '', 'state' => '', 'city' => '', 'education_level' => ''])
            ->assertSessionHasErrors(['name', 'state', 'city', 'education_level']);
        $this->create(['education_level' => 'postgraduate', 'school_year' => '1º', 'course' => 'Matemática'])->assertSessionHasNoErrors();
    }

    private function create(array $fields = [])
    {
        return $this->from('/admin/novo-tutor')->post('/admin/novo-tutor', [
            'name' => 'Carla Dias', 'email' => 'carla.dias@impatech.edu.br', 'phone' => '',
            'state' => 'RJ', 'city' => 'Rio de Janeiro',
            'education_level' => 'undergraduate', 'school_year' => '3º', 'course' => 'Matemática', ...$fields,
        ]);
    }

    private function logIn(string $password)
    {
        return $this->post('/entrar', ['email' => 'carla.dias@impatech.edu.br', 'password' => $password]);
    }
}
