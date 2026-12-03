<?php

namespace App\Lessons;

use App\Models\AvailabilitySlot;
use App\Models\Lesson;
use App\Models\Subject;
use App\Models\Topic;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * How many lessons each subject and topic offers and gave, as totals without names. A slot counts
 * for every topic that its tutor teaches.
 */
class SubjectNumbers
{
    private const int OFFER_DAYS = 30;

    public static function all(): Collection
    {
        $now = self::slotsOfEachTutor(AvailabilitySlot::free()
            ->whereBetween('starts_at', [now(), now()->addDays(self::OFFER_DAYS)])
            ->whereHas('tutor', fn (Builder $tutor) => $tutor->notSuspended()));
        $ever = self::slotsOfEachTutor(AvailabilitySlot::query());
        $tutors = DB::table('topic_user')->get()->groupBy('topic_id')->map->pluck('user_id');
        $lessons = Lesson::given()->select('subject_id', 'topic_id')->selectRaw('count(*) as total')
            ->groupBy('subject_id', 'topic_id')->toBase()->get();

        $numbers = fn (Collection $tutorIds, Collection $given) => [
            'offeredNow' => $tutorIds->sum(fn (int $id) => $now[$id] ?? 0),
            'offeredEver' => $tutorIds->sum(fn (int $id) => $ever[$id] ?? 0),
            'lessonsGiven' => (int) $given->sum('total'),
        ];

        return Subject::active()->with(['topics' => fn ($topics) => $topics->active()->listed()])->orderBy('name')->get()
            ->map(fn (Subject $subject) => [
                'id' => $subject->id,
                ...$subject->label(),
                ...$numbers(
                    $subject->topics->flatMap(fn (Topic $topic) => $tutors[$topic->id] ?? [])->unique(),
                    $lessons->where('subject_id', $subject->id),
                ),
                'topics' => $subject->topics->map(fn (Topic $topic) => [
                    ...$topic->only('id', 'name'),
                    ...$numbers($tutors[$topic->id] ?? collect(), $lessons->where('topic_id', $topic->id)),
                ]),
            ]);
    }

    /** @return Collection<int, int> */
    private static function slotsOfEachTutor(Builder $slots): Collection
    {
        return $slots->groupBy('tutor_id')->selectRaw('tutor_id, count(*) as total')->toBase()->pluck('total', 'tutor_id');
    }
}
