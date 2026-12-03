<?php

namespace App\Http\Controllers;

use App\Hours\ExtensionHours;
use App\Lessons\AvailableTutors;
use App\Lessons\CancelLesson;
use App\Lessons\OpenSlots;
use App\Lessons\SlotTimes;
use App\Lessons\SubjectNumbers;
use App\Models\AvailabilitySlot;
use App\Models\Lesson;
use App\Models\Subject;
use App\Models\Topic;
use App\Models\User;
use App\Support\Flash;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TutorController
{
    public function show(Request $request): Response
    {
        $tutor = $request->user();

        return Inertia::render('Tutor', [
            'hours' => [
                'total' => ExtensionHours::of($tutor, null, today())['hours'],
                'until' => today()->subDay()->toDateString(),
            ],
            'subjects' => Subject::choices(),
            'teaching' => ['topicIds' => $tutor->topics()->active()->pluck('topics.id'), 'meetLink' => $tutor->meet_link],
            'openingWindow' => ['from' => SlotTimes::firstDay()->toDateString(), 'until' => SlotTimes::lastDay()->toDateString()],
            'slotTimes' => $this->slotTimes(),
            'slots' => $this->slots($tutor),
            'otherTutors' => AvailableTutors::byDay(except: $tutor),
            'lessons' => $this->lessons($tutor),
            'subjectNumbers' => SubjectNumbers::all(),
        ]);
    }

    public function saveTeaching(Request $request): RedirectResponse
    {
        if ($request->filled('meet_link') && ! preg_match('#^https?://#i', $request->string('meet_link'))) {
            $request->merge(['meet_link' => 'https://'.$request->string('meet_link')]);
        }

        $data = $request->validate([
            'topic_ids' => 'present|array',
            'topic_ids.*' => ['integer', Rule::in(Topic::active()->pluck('id'))],
            'meet_link' => ['nullable', 'string', 'max:200', 'regex:#^https://meet\.google\.com/[^\s]+$#i'],
        ], [
            'topic_ids.*' => 'Um dos conteúdos não está mais disponível. Recarregue a página.',
            'meet_link.regex' => 'Informe um link do Google Meet, como https://meet.google.com/abc-defg-hij.',
        ], ['meet_link' => 'link do Google Meet']);

        DB::transaction(function () use ($request, $data) {
            $tutor = $request->user();
            $tutor->update(['meet_link' => $data['meet_link']]);

            // The tutor doesn't see inactive topics, so a save can't remove them.
            $inactive = $tutor->topics()->whereNotIn('topics.id', Topic::active()->select('id'))->pluck('topics.id');
            $tutor->topics()->sync([...$data['topic_ids'], ...$inactive]);
        });
        Flash::success('Suas matérias e seu link foram salvos.');

        return back();
    }

    public function openSlots(Request $request, OpenSlots $openSlots): RedirectResponse
    {
        $data = $request->validate([
            'day' => [
                'required', 'date_format:Y-m-d',
                'after_or_equal:'.SlotTimes::firstDay()->toDateString(),
                'before_or_equal:'.SlotTimes::lastDay()->toDateString(),
            ],
            'times' => 'present|array',
            'times.*' => ['distinct', Rule::in(SlotTimes::STARTS)],
        ], [
            'day' => 'Escolha uma data entre 3 e 21 dias a partir de hoje.',
            'times.*' => 'Escolha apenas os horários da lista.',
        ]);

        $openSlots->save($request->user(), CarbonImmutable::parse($data['day']), $data['times']);
        Flash::success('Seus horários de '.CarbonImmutable::parse($data['day'])->format('d/m/Y').' foram salvos.');

        return back();
    }

    public function removeSlot(Request $request, int $id, OpenSlots $openSlots): RedirectResponse
    {
        $openSlots->remove($request->user()->slots()->findOrFail($id));
        Flash::success('Horário removido.');

        return back();
    }

    public function cancelLesson(Request $request, int $id, CancelLesson $cancelLesson): RedirectResponse
    {
        $lesson = Lesson::whereRelation('slot', 'tutor_id', $request->user()->id)->findOrFail($id);
        $cancelLesson->cancel($lesson, $request->user());
        Flash::success('Aula cancelada. Avisamos o aluno por e-mail.');

        return back();
    }

    /** @return list<array{startsAt: string, endsAt: string}> */
    private function slotTimes(): array
    {
        return array_map(fn (string $time) => [
            'startsAt' => $time,
            'endsAt' => SlotTimes::endOf(CarbonImmutable::parse($time))->format('H:i'),
        ], SlotTimes::STARTS);
    }

    private function slots(User $tutor): Collection
    {
        return $tutor->slots()->where('ends_at', '>', now())->withExists('activeLesson')->orderBy('starts_at')->get()
            ->map(fn (AvailabilitySlot $slot) => [
                'id' => $slot->id,
                ...$slot->times(),
                'booked' => $slot->active_lesson_exists,
            ]);
    }

    private function lessons(User $tutor): Collection
    {
        return Lesson::upcoming()->whereRelation('slot', 'tutor_id', $tutor->id)
            ->with('slot', 'student', 'subject', 'topic')->get()
            ->sortBy('slot.starts_at')
            ->map(fn (Lesson $lesson) => [
                'id' => $lesson->id,
                'student' => [
                    ...$lesson->student->only('name', 'email', 'phone'),
                    ...$lesson->student->education(),
                ],
                'subject' => $lesson->subject->label(),
                'topic' => $lesson->topic?->name,
                'note' => $lesson->note,
                ...$lesson->slot->times(),
                'canCancel' => CancelLesson::isAllowed($lesson, $tutor),
            ])
            ->values();
    }
}
