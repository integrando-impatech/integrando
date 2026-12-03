<?php

namespace App\Console\Commands;

use App\Enums\EducationLevel;
use App\Enums\Role;
use App\Lessons\BookLesson;
use App\Models\AvailabilitySlot;
use App\Models\Lesson;
use App\Models\Subject;
use App\Models\Topic;
use App\Models\User;
use App\Support\LiveSite;
use GuzzleHttp\Cookie\CookieJar;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Pool;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

#[Signature('check:bookings {address? : The address of the running site. APP_URL is the default.}')]
#[Description('Send 20 bookings of one slot to the running site at the same time, and expect one lesson')]
class CheckBookings extends Command
{
    private const int STUDENTS = 20;

    private string $mark;

    private string $password;

    public function handle(): int
    {
        if (LiveSite::isLive()) {
            $this->error('This is the live site. The command creates invented accounts.');

            return self::FAILURE;
        }

        $this->mark = 'bookings-'.Str::lower(Str::random(8));
        $this->password = Str::random(20);

        try {
            return $this->check();
        } finally {
            $this->removeRecords();
        }
    }

    private function check(): int
    {
        $topic = Subject::create(['name' => $this->mark, 'color' => '#cccccc', 'is_active' => true])
            ->topics()->create(['name' => $this->mark, 'is_active' => true]);
        $tutor = $this->user('tutor', Role::Tutor);
        $tutor->topics()->attach($topic);
        $startsAt = BookLesson::firstDay()->setTime(7, 0);
        $slot = $tutor->slots()->create(['starts_at' => $startsAt, 'ends_at' => $startsAt->addHour()]);

        $this->info('Logging in '.self::STUDENTS.' students...');
        $browsers = array_map(fn (int $number) => $this->logIn($this->user("student-{$number}", Role::Student)), range(1, self::STUDENTS));

        $answers = Http::pool(fn (Pool $pool) => array_map(fn (CookieJar $cookies) => $this->browser($pool->newRequest(), $cookies)
            ->post($this->address('/aluno/aulas'), [
                'topic_id' => $topic->id,
                'starts_at' => $startsAt->toIso8601String(),
                'note' => $this->mark,
            ]), $browsers));

        $failed = collect($answers)->reject(fn ($answer) => method_exists($answer, 'redirect') && $answer->redirect());
        $lessons = Lesson::whereBelongsTo($slot, 'slot')->count();
        $this->line(self::STUDENTS." bookings sent, {$failed->count()} without a normal answer, {$lessons} lessons created.");

        return $failed->isEmpty() && $lessons === 1 ? self::SUCCESS : self::FAILURE;
    }

    private function logIn(User $user): CookieJar
    {
        $cookies = new CookieJar;
        $this->browser(Http::createPendingRequest(), $cookies)->get($this->address('/entrar'))->throw();
        $this->browser(Http::createPendingRequest(), $cookies)
            ->post($this->address('/entrar'), ['email' => $user->email, 'password' => $this->password])->throw();

        return $cookies;
    }

    private function browser(PendingRequest $request, CookieJar $cookies): PendingRequest
    {
        $token = $cookies->getCookieByName('XSRF-TOKEN')?->getValue();

        return $request->withOptions(['cookies' => $cookies])->withoutRedirecting()->timeout(60)
            ->withHeaders($token ? ['X-XSRF-TOKEN' => urldecode($token)] : []);
    }

    private function address(string $path): string
    {
        return rtrim($this->argument('address') ?? config('app.url'), '/').$path;
    }

    private function user(string $name, Role $role): User
    {
        return User::create([
            'role' => $role,
            'name' => $this->mark,
            'email' => "{$this->mark}-{$name}@example.com",
            'password' => $this->password,
            'email_verified_at' => now(),
            'education_level' => EducationLevel::HighSchool,
            'school_year' => '1º',
            'state' => 'RJ',
            'city' => 'Rio de Janeiro',
        ]);
    }

    private function removeRecords(): void
    {
        $users = User::whereLike('email', "{$this->mark}-%")->select('id');

        Lesson::whereIn('student_id', $users)->delete();
        AvailabilitySlot::whereIn('tutor_id', $users)->delete();
        User::whereLike('email', "{$this->mark}-%")->delete();
        Topic::where('name', $this->mark)->delete();
        Subject::where('name', $this->mark)->delete();
    }
}
