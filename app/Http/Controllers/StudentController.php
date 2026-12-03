<?php

namespace App\Http\Controllers;

use App\Enums\LessonRequestStatus;
use App\Enums\Weekday;
use App\Lessons\BookLesson;
use App\Lessons\CancelLesson;
use App\Lessons\SendLessonRequest;
use App\Models\AvailabilitySlot;
use App\Models\Lesson;
use App\Models\LessonRequest;
use App\Models\Subject;
use App\Models\Topic;
use App\Models\User;
use App\Support\Flash;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class StudentController
{
    /** Minutes before the start of a lesson at which the student receives the Meet link. */
    private const int MEET_LINK_MINUTES = 15;

    public function show(Request $request): Response
    {
        $topic = Topic::active()->find($request->query('conteudo'));

        return Inertia::render('Student', [
            'subjects' => Subject::choices(),
            'chosenTopicId' => $topic?->id,
            'times' => $topic ? $this->freeTimes($topic) : null,
            'lessons' => $this->lessons($request->user()),
            'lessonRequests' => $this->lessonRequests($request->user()),
            'limits' => ['upcomingLessons' => BookLesson::UPCOMING_LESSONS, 'pendingRequests' => SendLessonRequest::PENDING_PER_SUBJECT],
        ]);
    }

    public function bookLesson(Request $request, BookLesson $bookLesson): RedirectResponse
    {
        $data = $request->validate([
            'topic_id' => 'required|integer',
            'starts_at' => 'required|date',
            'note' => 'required|string|max:500',
        ], attributes: ['topic_id' => 'conteúdo', 'starts_at' => 'horário', 'note' => 'recado para o tutor']);

        $lesson = $bookLesson->atTime(
            $request->user(),
            Topic::active()->findOrFail($data['topic_id']),
            CarbonImmutable::parse($data['starts_at'])->setTimezone(config('app.timezone')),
            $data['note'],
        );
        Flash::success("Aula marcada! Seu tutor é {$lesson->slot->tutor->name}. Enviamos os detalhes para o seu e-mail.");

        return redirect()->route('student');
    }

    public function cancelLesson(Request $request, int $id, CancelLesson $cancelLesson): RedirectResponse
    {
        $cancelLesson->cancel($request->user()->lessons()->findOrFail($id), $request->user());
        Flash::success('Aula cancelada. Avisamos o tutor por e-mail.');

        return back();
    }

    public function sendLessonRequest(Request $request, SendLessonRequest $sendLessonRequest): RedirectResponse
    {
        $fields = $request->validate([
            'subject_id' => ['required', Rule::exists('subjects', 'id')->where('is_active', true)],
            'topic_id' => ['nullable', Rule::exists('topics', 'id')->where('is_active', true)->where('subject_id', $request->integer('subject_id'))],
            'weekday' => ['nullable', Rule::enum(Weekday::class)],
            'from_time' => 'nullable|date_format:H:i',
            'until_time' => ['nullable', 'date_format:H:i', Rule::when($request->filled('from_time'), 'after:from_time')],
            'note' => 'nullable|string|max:500',
        ], [
            'until_time.after' => 'O horário final deve ser depois do inicial.',
        ], [
            'subject_id' => 'matéria', 'topic_id' => 'conteúdo', 'weekday' => 'dia da semana',
            'from_time' => 'horário inicial', 'until_time' => 'horário final', 'note' => 'observação',
        ]);

        $sendLessonRequest->send($request->user(), $fields);
        Flash::success('Solicitação enviada. Você recebe um e-mail quando um tutor aceitar.');

        return back();
    }

    public function cancelLessonRequest(Request $request, int $id): RedirectResponse
    {
        $cancelled = $request->user()->lessonRequests()->whereKey($id)->pending()
            ->update(['status' => LessonRequestStatus::Cancelled]);

        $cancelled
            ? Flash::success('Solicitação cancelada.')
            : Flash::error('Esta solicitação não está mais pendente.');

        return back();
    }

    private function freeTimes(Topic $topic): Collection
    {
        return AvailabilitySlot::free()->offering($topic)
            ->where('starts_at', '>=', BookLesson::firstDay())
            ->select('starts_at', 'ends_at')->distinct()
            ->orderBy('starts_at')
            ->get()
            ->map->times();
    }

    private function lessons(User $student): Collection
    {
        return $student->lessons()->upcoming()->with('slot.tutor', 'subject', 'topic')->get()
            ->sortBy('slot.starts_at')
            ->map(fn (Lesson $lesson) => [
                'id' => $lesson->id,
                'tutorName' => $lesson->slot->tutor->name,
                'subject' => $lesson->subject->label(),
                'topic' => $lesson->topic?->name,
                ...$lesson->slot->times(),
                'meetLink' => now() >= $lesson->slot->starts_at->subMinutes(self::MEET_LINK_MINUTES)
                    ? $lesson->slot->tutor->meet_link
                    : null,
                'canCancel' => CancelLesson::isAllowed($lesson, $student),
            ])
            ->values();
    }

    private function lessonRequests(User $student): Collection
    {
        return $student->lessonRequests()->with('subject', 'topic')
            ->orderByRaw("status = 'pending' desc")->latest()->latest('id')
            ->get()
            ->map(fn (LessonRequest $request) => [
                ...$request->wish(),
                'status' => $request->status,
            ]);
    }
}
