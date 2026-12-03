<?php

namespace Database\Factories;

use App\Enums\EducationLevel;
use App\Enums\Role;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * A confirmed student whose password is "senha1234".
 *
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    private static ?string $password = null;

    public function definition(): array
    {
        return [
            'name' => fake()->firstName().' '.fake()->lastName(),
            // It contains no name, so a search for the address of one person never finds another one.
            'email' => fake()->unique()->numerify('person-######@example.com'),
            'email_verified_at' => now(),
            'password' => self::$password ??= Hash::make('senha1234'),
            'role' => Role::Student,
            'phone' => '21999990000',
            'state' => 'RJ',
            'city' => 'Rio de Janeiro',
            'education_level' => EducationLevel::HighSchool,
            'school_year' => '2º',
            'course' => null,
            'meet_link' => null,
            'referred_by_id' => null,
            'suspended_until' => null,
        ];
    }

    public function tutor(Topic ...$topics): static
    {
        return $this->state([
            'role' => Role::Tutor,
            'education_level' => EducationLevel::Undergraduate,
            'course' => 'Matemática da Tecnologia e Inovação',
            'meet_link' => 'https://meet.google.com/abc-defg-hij',
        ])->hasAttached($topics);
    }

    public function admin(): static
    {
        return $this->state(['role' => Role::Admin]);
    }

    public function unconfirmed(): static
    {
        return $this->state(['email_verified_at' => null]);
    }

    public function suspended(): static
    {
        return $this->state(['suspended_until' => now()->addDays(5)]);
    }
}
