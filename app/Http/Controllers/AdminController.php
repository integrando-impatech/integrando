<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Lessons\AvailableTutors;
use App\Lessons\CancelLesson;
use App\Lessons\SubjectNumbers;
use App\Models\Lesson;
use App\Models\User;
use App\Support\Flash;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;
use Inertia\Response;

class AdminController
{
    public function dashboard(): Response
    {
        return Inertia::render('Admin/Dashboard', [
            'numbers' => [
                'upcomingLessons' => Lesson::upcoming()->count(),
                'availableTutors' => AvailableTutors::count(),
                'tutors' => User::where('role', Role::Tutor)->count(),
                'students' => User::where('role', Role::Student)->confirmed()->count(),
            ],
            'availableTutors' => AvailableTutors::byDay(),
            'subjectNumbers' => SubjectNumbers::all(),
        ]);
    }

    public function lessons(Request $request): Response
    {
        $day = Validator::make($request->query(), ['data' => 'required|date_format:Y-m-d'])->passes()
            ? CarbonImmutable::parse($request->query('data'))
            : today();

        return Inertia::render('Admin/Lessons', [
            'day' => $day->toDateString(),
            'lessons' => Lesson::with('slot.tutor', 'student', 'subject', 'topic')
                ->whereHas('slot', fn ($slot) => $slot->where('starts_at', '>=', $day)->where('starts_at', '<', $day->addDay()))
                ->orderBy('id')->get()
                ->sortBy('slot.starts_at')
                ->map(fn (Lesson $lesson) => [
                    'id' => $lesson->id,
                    ...$lesson->slot->times(),
                    'subject' => $lesson->subject->label(),
                    'topic' => $lesson->topic?->name,
                    'cancelledAt' => $lesson->cancelled_at?->toIso8601String(),
                    'tutor' => $lesson->slot->tutor->only('name', 'email', 'phone'),
                    'student' => $lesson->student ? [
                        ...$lesson->student->only('name', 'email', 'phone'),
                        ...$lesson->student->education(),
                    ] : null,
                ])
                ->values(),
        ]);
    }

    public function cancelLesson(Request $request, int $id, CancelLesson $cancelLesson): RedirectResponse
    {
        $cancelLesson->cancel(Lesson::findOrFail($id), $request->user());
        Flash::success('Aula cancelada. Avisamos o aluno e o tutor por e-mail.');

        return back();
    }
}
