<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Lessons\BookLesson;
use App\Models\AvailabilitySlot;
use App\Models\LessonRequest;
use App\Support\Flash;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LessonRequestController
{
    /** The page never receives the email or the phone of a student without a lesson. */
    public function index(Request $request): Response
    {
        $user = $request->user();
        $isTutor = $user->role === Role::Tutor;

        return Inertia::render('LessonRequests', [
            'requests' => LessonRequest::pending()->with('student', 'subject', 'topic')->oldest()->oldest('id')->get()
                ->map(fn (LessonRequest $lessonRequest) => [
                    ...$lessonRequest->wish(),
                    'student' => ['name' => $lessonRequest->student->name, ...$lessonRequest->student->education()],
                    'canAccept' => $isTutor && $lessonRequest->canBeAcceptedBy($user),
                ]),
            'freeSlots' => $isTutor
                ? $user->slots()->free()->where('starts_at', '>=', today()->addDay())->orderBy('starts_at')->get()
                    ->map(fn (AvailabilitySlot $slot) => ['id' => $slot->id, ...$slot->times()])
                : null,
        ]);
    }

    public function accept(Request $request, int $id, BookLesson $bookLesson): RedirectResponse
    {
        $data = $request->validate(['availability_slot_id' => 'required|integer'], attributes: ['availability_slot_id' => 'horário']);

        $lesson = $bookLesson->forRequest(LessonRequest::findOrFail($id), $request->user(), $data['availability_slot_id']);
        Flash::success("Aula marcada com {$lesson->student->name}. O contato está na sua lista de aulas.");

        return back();
    }
}
