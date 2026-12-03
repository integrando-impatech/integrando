<?php

namespace Tests\Web;

use App\Models\User;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as Routes;
use Tests\TestCase;

class AccessTest extends TestCase
{
    private const string EVERYONE = 'everyone';

    /** People who are logged in go to their own area instead. */
    private const string VISITORS = 'visitors';

    private const array PEOPLE = ['student', 'tutor', 'admin'];

    /** Every address of the site and who can use it. */
    private const array ACCESS = [
        'GET /' => self::EVERYONE,
        'GET linha-do-tempo' => self::EVERYONE,
        'GET up' => self::EVERYONE,

        'GET entrar' => self::VISITORS,
        'POST entrar' => self::VISITORS,
        'GET cadastro' => self::VISITORS,
        'POST cadastro' => self::VISITORS,
        'GET confirmar-email' => self::EVERYONE,
        'POST confirmar-email' => self::EVERYONE,
        'POST confirmar-email/reenviar' => self::EVERYONE,
        'GET esqueci-a-senha' => self::EVERYONE,
        'POST esqueci-a-senha' => self::EVERYONE,
        'GET redefinir-senha' => self::EVERYONE,
        'POST redefinir-senha' => self::EVERYONE,

        'POST sair' => self::PEOPLE,
        'GET meus-dados' => self::PEOPLE,
        'PUT meus-dados' => self::PEOPLE,
        'PUT meus-dados/senha' => self::PEOPLE,

        'GET aluno' => ['student'],
        'POST aluno/aulas' => ['student'],
        'DELETE aluno/aulas/{id}' => ['student'],
        'POST aluno/solicitacoes' => ['student'],
        'DELETE aluno/solicitacoes/{id}' => ['student'],

        'GET tutor' => ['tutor'],
        'PUT tutor/ensino' => ['tutor'],
        'PUT tutor/horarios' => ['tutor'],
        'DELETE tutor/horarios/{id}' => ['tutor'],
        'DELETE tutor/aulas/{id}' => ['tutor'],
        'GET solicitacoes' => ['tutor', 'admin'],
        'POST solicitacoes/{id}/aceitar' => ['tutor'],

        'GET admin' => ['admin'],
        'GET admin/aulas' => ['admin'],
        'DELETE admin/aulas/{id}' => ['admin'],
        'GET admin/horas' => ['admin'],
        'GET admin/tutores/{id}' => ['admin'],
        'GET admin/contas' => ['admin'],
        'PUT admin/contas/{id}/senha' => ['admin'],
        'PUT admin/contas/{id}/suspensao' => ['admin'],
        'DELETE admin/contas/{id}/suspensao' => ['admin'],
        'DELETE admin/contas/{id}' => ['admin'],
        'GET admin/novo-tutor' => ['admin'],
        'POST admin/novo-tutor' => ['admin'],
    ];

    public function test_the_list_has_every_address(): void
    {
        $addresses = collect(Routes::getRoutes()->getRoutes())
            ->reject(fn (Route $route) => $route->isFallback)
            ->map(fn (Route $route) => $route->methods()[0].' '.$route->uri());

        $this->assertEqualsCanonicalizing($addresses->all(), array_keys(self::ACCESS));
    }

    public function test_each_address_answers_only_the_right_people(): void
    {
        foreach (self::ACCESS as $address => $allowed) {
            $this->assertSame($this->expectedAnswer('visitor', $allowed), $this->answer(null, $address), "{$address} as a visitor");

            foreach (self::PEOPLE as $role) {
                $user = User::factory()->create(['role' => $role]);

                $this->assertSame($this->expectedAnswer($role, $allowed), $this->answer($user, $address), "{$address} as {$role}");
            }
        }
    }

    private function expectedAnswer(string $person, string|array $allowed): string
    {
        return match (true) {
            $allowed === self::EVERYONE => 'yes',
            $allowed === self::VISITORS => $person === 'visitor' ? 'yes' : 'own area',
            $person === 'visitor' => 'login',
            default => in_array($person, $allowed, true) ? 'yes' : 'no',
        };
    }

    private function answer(?User $user, string $address): string
    {
        $this->app['auth']->forgetGuards();
        $this->flushSession();

        if ($user) {
            $this->actingAs($user);
        }

        [$method, $path] = explode(' ', $address);
        $response = $this->call($method, '/'.str_replace('{id}', '1', ltrim($path, '/')));

        return match (true) {
            $response->status() === 403 => 'no',
            $response->isServerError() => 'error '.$response->status(),
            $address !== 'POST entrar' && $address !== 'GET entrar' && $response->isRedirect(url('/entrar')) => 'login',
            $user !== null && $response->isRedirect(route($user->role->home())) => 'own area',
            default => 'yes',
        };
    }
}
