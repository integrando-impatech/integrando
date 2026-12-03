<?php

namespace App\Console\Commands;

use App\Enums\EducationLevel;
use App\Enums\LessonRequestStatus;
use App\Enums\Role;
use App\Enums\Weekday;
use App\Models\AvailabilitySlot;
use App\Models\Lesson;
use App\Models\LessonRequest;
use App\Models\Subject;
use App\Models\Topic;
use App\Models\User;
use App\Support\LiveSite;
use Carbon\CarbonImmutable;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

#[Signature('demo:fill')]
#[Description('Create the tables and fill them with an invented project')]
class FillDemo extends Command
{
    /** The invented accounts use a domain that nobody can own. */
    private const string DOMAIN = '@example.com';

    private const array ACCOUNTS = ['admin', 'aluna', 'aluno', 'suspenso', 'tutora', 'tutor', 'tutora2'];

    private const array SUBJECTS = [
        'Matemática' => ['#ff8aef', ['Trigonometria', 'Logaritmos', 'Análise Combinatória', 'Outros - Matemática'], ['Teoria dos Conjuntos']],
        'Física' => ['#beff8b', ['Cinemática', 'Dinâmica', 'Eletromagnetismo', 'Outros - Física'], []],
        'Ciência de Dados' => ['#ecf47a', ['Estatística Descritiva', 'Visualização de Dados'], []],
        'Computação' => ['#ffc555', ['Algoritmos', 'Python', 'Estruturas de Dados'], ['Hardware']],
    ];

    public function handle(): int
    {
        if (app()->isProduction() || LiveSite::isLive()) {
            $this->error('This is the live site. Invented data would replace real records.');

            return self::FAILURE;
        }

        if (! $this->password()) {
            $this->error('Set DEMO_PASSWORD first. The password of the README works on a local computer only.');

            return self::FAILURE;
        }

        $this->call('migrate', ['--force' => true]);

        if (User::whereNotIn('email', array_map(fn (string $name) => $name.self::DOMAIN, self::ACCOUNTS))->exists()) {
            $this->error('The database has accounts that this command did not create.');

            return self::FAILURE;
        }

        DB::transaction(function () {
            $this->clear();
            $this->fill();
        });

        $this->table(['Role', 'Email'], User::orderBy('role')->orderBy('email')->get()
            ->map(fn (User $user) => [$user->role->value, $user->email])->all());

        return self::SUCCESS;
    }

    private function password(): ?string
    {
        return config('integrando.demo_password') ?? (app()->environment('local', 'testing') ? 'senha1234' : null);
    }

    private function clear(): void
    {
        foreach (['sessions', 'referral_links', 'lessons', 'lesson_requests', 'availability_slots', 'topic_user', 'topics', 'subjects', 'users'] as $table) {
            DB::table($table)->delete();
        }
    }

    private function fill(): void
    {
        $topics = $this->topics();

        $this->user('admin', 'Elisa Moreira', ['role' => Role::Admin, 'education_level' => EducationLevel::NotGiven, 'school_year' => '']);

        $ana = $this->user('aluna', 'Ana Souza');
        $bruno = $this->user('aluno', "Bruno D'Ávila", [
            'education_level' => EducationLevel::Undergraduate, 'school_year' => '1º', 'course' => 'Física', 'state' => 'SP', 'city' => 'Campinas', 'phone' => null,
        ]);
        $this->user('suspenso', 'Caio Nunes', ['suspended_until' => now()->addDays(30)]);

        $carla = $this->tutor('tutora', 'Carla Dias', $topics->only(['Trigonometria', 'Logaritmos', 'Teoria dos Conjuntos', 'Algoritmos', 'Python']));
        $davi = $this->tutor('tutor', 'Davi Reis', $topics->only(['Trigonometria', 'Cinemática', 'Dinâmica', 'Outros - Física']));
        $this->tutor('tutora2', 'Eva Lima', $topics->only(['Estatística Descritiva', 'Visualização de Dados']));

        $carla->referralLink()->create(['code' => 'tutora-carla']);

        // Extension hours count in another way in 2025, and the slots of that time last 1.5 hours.
        $this->lesson($this->slot($carla, '2025-10-06 08:30', 90), $bruno, $topics['Algoritmos']);
        $this->slot($carla, '2025-10-08 15:30', 90);

        $this->lesson($this->slot($carla, $this->day(-20, '19:00')), $ana, $topics['Logaritmos']);
        $this->lesson($this->slot($carla, $this->day(-9, '10:00')), $ana, $topics['Teoria dos Conjuntos']);
        $this->lesson($this->slot($davi, $this->day(-6, '14:30')), $bruno, $topics['Cinemática']);
        $this->slot($davi, $this->day(-4, '16:00'));
        $this->lesson($this->slot($carla, $this->day(-2, '17:30')), $bruno, $topics['Python'], [
            'cancelled_at' => now()->subDays(5), 'cancelled_by_id' => $bruno->id,
        ]);

        $this->lesson($this->slot($carla, $this->day(1, '19:00')), $ana, $topics['Trigonometria']);
        $this->lesson($this->slot($davi, $this->day(5, '10:00')), $bruno, $topics['Dinâmica']);
        $this->lesson($this->slot($carla, $this->day(6, '08:30')), $ana, $topics['Python'], [
            'cancelled_at' => now()->subDay(), 'cancelled_by_id' => $carla->id,
        ]);

        foreach ([3, 4, 7, 10, 14, 18] as $days) {
            $this->slot($carla, $this->day($days, '10:00'));
            $this->slot($carla, $this->day($days, '20:30'));
            $this->slot($davi, $this->day($days + 1, '14:30'));
        }

        $this->request($ana, $topics['Logaritmos'], ['weekday' => Weekday::Saturday, 'from_time' => '10:00', 'until_time' => '12:30', 'note' => 'Tenho prova na segunda-feira.']);
        $this->request($ana, $topics['Cinemática'], ['topic_id' => null]);
        $this->request($bruno, $topics['Estatística Descritiva'], ['weekday' => Weekday::Tuesday]);
        $this->request($bruno, $topics['Python'], ['status' => LessonRequestStatus::Cancelled]);
    }

    /** @return Collection<string, Topic> */
    private function topics()
    {
        return collect(self::SUBJECTS)->flatMap(function (array $subject, string $name) {
            [$color, $active, $inactive] = $subject;
            $subject = Subject::create(['name' => $name, 'color' => $color]);

            return collect([...$active, ...$inactive])->mapWithKeys(fn (string $topic) => [
                $topic => $subject->topics()->create(['name' => $topic, 'is_active' => in_array($topic, $active, true)]),
            ]);
        });
    }

    private function user(string $address, string $name, array $fields = []): User
    {
        return User::create([
            'name' => $name,
            'email' => $address.self::DOMAIN,
            'email_verified_at' => now(),
            'password' => $this->password(),
            'role' => Role::Student,
            'phone' => '21999990000',
            'state' => 'RJ',
            'city' => 'Rio de Janeiro',
            'education_level' => EducationLevel::HighSchool,
            'school_year' => '2º',
            ...$fields,
        ]);
    }

    private function tutor(string $address, string $name, iterable $topics): User
    {
        $tutor = $this->user($address, $name, [
            'role' => Role::Tutor,
            'education_level' => EducationLevel::Undergraduate,
            'course' => 'Matemática da Tecnologia e Inovação',
            'meet_link' => 'https://meet.google.com/abc-defg-hij',
        ]);
        $tutor->topics()->attach($topics);

        return $tutor;
    }

    private function day(int $days, string $time): string
    {
        return today()->addDays($days)->format('Y-m-d ').$time;
    }

    private function slot(User $tutor, string $startsAt, int $minutes = 60): AvailabilitySlot
    {
        $startsAt = CarbonImmutable::parse($startsAt);

        return $tutor->slots()->create(['starts_at' => $startsAt, 'ends_at' => $startsAt->addMinutes($minutes)]);
    }

    private function lesson(AvailabilitySlot $slot, User $student, Topic $topic, array $fields = []): Lesson
    {
        return $slot->lessons()->create([
            'student_id' => $student->id,
            'subject_id' => $topic->subject_id,
            'topic_id' => $topic->id,
            'note' => 'Quero resolver alguns exercícios da lista.',
            ...$fields,
        ]);
    }

    private function request(User $student, Topic $topic, array $fields = []): LessonRequest
    {
        return $student->lessonRequests()->create(['subject_id' => $topic->subject_id, 'topic_id' => $topic->id, ...$fields]);
    }
}
