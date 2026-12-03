<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * A period in which one tutor can give one lesson. It is free while it has no active lesson,
 * and no column stores that: activeLesson() is the only answer.
 */
class AvailabilitySlot extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function tutor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tutor_id');
    }

    /** @return HasMany<Lesson, $this> */
    public function lessons(): HasMany
    {
        return $this->hasMany(Lesson::class);
    }

    /** @return HasOne<Lesson, $this> */
    public function activeLesson(): HasOne
    {
        return $this->hasOne(Lesson::class, 'active_slot_id');
    }

    #[Scope]
    protected function free(Builder $query): void
    {
        $query->whereDoesntHave('activeLesson');
    }

    /** Slots of the tutors who can give a lesson about this topic. */
    #[Scope]
    protected function offering(Builder $query, Topic $topic): void
    {
        $query->whereHas('tutor', fn (Builder $tutor) => $tutor
            ->notSuspended()
            ->whereHas('topics', fn (Builder $topics) => $topics->whereKey($topic->id)));
    }

    #[Scope]
    protected function overlapping(Builder $query, self $other): void
    {
        $query->where('starts_at', '<', $other->ends_at)->where('ends_at', '>', $other->starts_at);
    }

    /** The start and the end in the shape that the pages receive. */
    public function times(): array
    {
        return [
            'startsAt' => $this->starts_at->toIso8601String(),
            'endsAt' => $this->ends_at->toIso8601String(),
        ];
    }

    public function isFree(): bool
    {
        return ! $this->activeLesson()->exists();
    }
}
