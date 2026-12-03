<?php

namespace App\Models;

use App\Enums\LessonRequestStatus;
use App\Enums\Weekday;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A student's request for a lesson on a weekday and time with no suitable free slot.
 */
class LessonRequest extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'weekday' => Weekday::class,
            'status' => LessonRequestStatus::class,
            'created_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    /** @return BelongsTo<Subject, $this> */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    /** @return BelongsTo<Topic, $this> */
    public function topic(): BelongsTo
    {
        return $this->belongsTo(Topic::class);
    }

    /** The tutor must teach the topic, or any active topic of the subject when the request has none. */
    public function canBeAcceptedBy(User $tutor): bool
    {
        return $this->topic_id === null
            ? $tutor->topics->where('is_active', true)->contains('subject_id', $this->subject_id)
            : $tutor->topics->contains($this->topic_id);
    }

    /** What the student asked for, in the shape that the pages receive. */
    public function wish(): array
    {
        return [
            'id' => $this->id,
            'subject' => $this->subject->label(),
            'topic' => $this->topic?->name,
            'weekday' => $this->weekday,
            'fromTime' => $this->from_time ? substr($this->from_time, 0, 5) : null,
            'untilTime' => $this->until_time ? substr($this->until_time, 0, 5) : null,
            'note' => $this->note,
            'createdAt' => $this->created_at->toIso8601String(),
        ];
    }

    #[Scope]
    protected function pending(Builder $query): void
    {
        $query->where('status', LessonRequestStatus::Pending);
    }
}
