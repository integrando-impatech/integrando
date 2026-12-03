<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Hours\ExtensionHours;
use App\Models\Lesson;
use App\Models\Topic;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class HoursController
{
    private const array PERIODS = ['7', '30', '365', 'inicio'];

    public function report(Request $request): Response
    {
        $period = [
            'inicio' => $request->query('inicio') ?: today()->subDays(7)->toDateString(),
            'fim' => $request->query('fim') ?: today()->toDateString(),
        ];
        $validator = Validator::make($period, [
            'inicio' => 'date_format:Y-m-d',
            'fim' => 'date_format:Y-m-d|after:inicio',
        ], ['fim.after' => 'A data final precisa ser depois da data inicial.'], ['inicio' => 'data inicial', 'fim' => 'data final']);

        if ($validator->fails()) {
            // The address before this one can be the same wrong period, so "back" could go round forever.
            throw (new ValidationException($validator))->redirectTo(route('hours-report'));
        }

        return Inertia::render('Admin/HoursReport', [
            'from' => $period['inicio'],
            'until' => $period['fim'],
            'tutors' => ExtensionHours::ofEveryTutor(CarbonImmutable::parse($period['inicio']), CarbonImmutable::parse($period['fim'])),
        ]);
    }

    public function tutor(Request $request, int $id): Response
    {
        $tutor = User::where('role', Role::Tutor)->findOrFail($id);
        $period = in_array($request->query('periodo'), self::PERIODS, true) ? $request->query('periodo') : self::PERIODS[0];
        $from = $period === 'inicio' ? null : today()->subDays((int) $period);

        return Inertia::render('Admin/TutorDetails', [
            'tutor' => [
                ...$tutor->only('id', 'name', 'email', 'phone', 'state', 'city'),
                ...$tutor->education(),
                'meetLink' => $tutor->meet_link,
                'teaching' => $this->teaching($tutor),
            ],
            'period' => $period,
            'from' => $from?->toDateString(),
            'until' => today()->toDateString(),
            'hours' => ExtensionHours::of($tutor, $from, today()),
            'slots' => ExtensionHours::slotsOf($tutor, $from, today()),
            'lessons' => $this->lessons($tutor, $from, today()),
        ]);
    }

    private function teaching(User $tutor): Collection
    {
        return $tutor->topics()->active()->with('subject')->listed()->get()
            ->groupBy('subject.name')->sortKeys()
            ->map(fn (Collection $topics) => [
                ...$topics[0]->subject->label(),
                'topics' => $topics->map(fn (Topic $topic) => $topic->name),
            ])
            ->values();
    }

    private function lessons(User $tutor, ?CarbonImmutable $from, CarbonImmutable $until): Collection
    {
        return Lesson::with('slot', 'student', 'subject', 'topic')
            ->whereHas('slot', fn ($slot) => $slot->whereBelongsTo($tutor, 'tutor')->where('starts_at', '<', $until)
                ->when($from, fn ($slot) => $slot->where('starts_at', '>=', $from)))
            ->orderByDesc('id')->get()
            ->sortByDesc('slot.starts_at')
            ->map(fn (Lesson $lesson) => [
                'id' => $lesson->id,
                ...$lesson->slot->times(),
                'student' => $lesson->student?->name,
                'subject' => $lesson->subject->label(),
                'topic' => $lesson->topic?->name,
                'cancelledAt' => $lesson->cancelled_at?->toIso8601String(),
            ])
            ->values();
    }
}
