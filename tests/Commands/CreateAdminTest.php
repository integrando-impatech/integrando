<?php

namespace Tests\Commands;

use App\Enums\Role;
use App\Models\User;
use Tests\TestCase;

class CreateAdminTest extends TestCase
{
    public function test_it_creates_an_admin_who_can_log_in(): void
    {
        $this->artisan('admin:create')
            ->expectsQuestion('Name', 'Elisa Moreira')
            ->expectsQuestion('Email address', 'Elisa@impatech.edu.br')
            ->expectsQuestion('Password, with at least 8 characters', 'segredo123')
            ->doesntExpectOutputToContain('segredo123')
            ->assertSuccessful();

        $this->post('/entrar', ['email' => 'elisa@impatech.edu.br', 'password' => 'segredo123'])->assertRedirect('/admin');
    }

    public function test_it_refuses_an_address_in_use_and_a_short_password(): void
    {
        User::factory()->create(['email' => 'ana@example.com']);

        $this->artisan('admin:create')
            ->expectsQuestion('Name', 'Ana')
            ->expectsQuestion('Email address', 'ana@example.com')
            ->expectsQuestion('Password, with at least 8 characters', '1234567')
            ->assertFailed();

        $this->assertSame(0, User::where('role', Role::Admin)->count());
    }
}
