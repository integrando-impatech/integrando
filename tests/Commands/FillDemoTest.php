<?php

namespace Tests\Commands;

use App\Enums\LessonRequestStatus;
use App\Enums\Role;
use App\Models\AvailabilitySlot;
use App\Models\Lesson;
use App\Models\LessonRequest;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FillDemoTest extends TestCase
{
    public function test_it_fills_the_tables_with_an_invented_project(): void
    {
        $this->artisan('demo:fill')->assertSuccessful();

        foreach (Role::cases() as $role) {
            $this->assertTrue(User::where('role', $role)->confirmed()->notSuspended()->exists(), $role->value);
        }

        $this->assertTrue(User::where('suspended_until', '>', now())->exists(), 'a suspended account');
        $this->assertTrue(Lesson::given()->exists(), 'a lesson in the past');
        $this->assertTrue(Lesson::upcoming()->exists(), 'a lesson in the future');
        $this->assertTrue(Lesson::whereNotNull('cancelled_at')->exists(), 'a cancelled lesson');
        $this->assertTrue(Topic::where('is_active', false)->exists(), 'an inactive topic');
        $this->assertTrue(LessonRequest::where('status', LessonRequestStatus::Pending)->exists(), 'a pending request');
        $this->assertSame(
            [60, 90],
            AvailabilitySlot::all()->map(fn ($slot) => (int) $slot->starts_at->diffInMinutes($slot->ends_at))->unique()->sort()->values()->all(),
        );
    }

    public function test_a_second_run_starts_again_from_the_same_data(): void
    {
        $this->artisan('demo:fill');
        $accounts = User::count();
        User::where('role', Role::Student)->delete();

        $this->artisan('demo:fill')->assertSuccessful();

        $this->assertSame($accounts, User::count());
    }

    public function test_staging_takes_the_password_from_a_private_setting(): void
    {
        $this->app['env'] = 'staging';

        $this->artisan('demo:fill')->assertFailed();
        $this->assertSame(0, User::count());

        config(['integrando.demo_password' => 'private-password']);

        $this->artisan('demo:fill')->assertSuccessful();
        $this->assertTrue(Hash::check('private-password', User::first()->password));
    }

    public function test_it_refuses_to_run_when_there_are_other_accounts(): void
    {
        $person = User::factory()->create(['email' => 'other@example.com']);

        $this->artisan('demo:fill')->assertFailed();

        $this->assertSame([$person->id], User::pluck('id')->all());
    }

    public function test_it_refuses_to_run_on_the_live_site(): void
    {
        Storage::fake('local')->put('live', '');
        $this->artisan('demo:fill')->assertFailed();

        Storage::fake('local');
        $this->app['env'] = 'production';
        $this->artisan('demo:fill')->assertFailed();

        $this->assertSame(0, User::count());
    }
}
