<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A booking of one availability slot. It is active until someone cancels it.
 */
class Lesson extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return ['cancelled_at' => 'immutable_datetime'];
    }

    /** @return BelongsTo<AvailabilitySlot, $this> */
    public function slot(): BelongsTo
    {
        return $this->belongsTo(AvailabilitySlot::class, 'availability_slot_id');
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

    #[Scope]
    protected function active(Builder $query): void
    {
        $query->whereNull('lessons.cancelled_at');
    }

    /** Active lessons that have not ended. These count toward the limit of a student. */
    #[Scope]
    protected function upcoming(Builder $query): void
    {
        $query->active()->whereRelation('slot', 'ends_at', '>', now());
    }

    /** Active lessons that have ended. */
    #[Scope]
    protected function given(Builder $query): void
    {
        $query->active()->whereRelation('slot', 'ends_at', '<=', now());
    }
}
