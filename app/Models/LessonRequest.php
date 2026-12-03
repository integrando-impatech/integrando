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

    #[Scope]
    protected function pending(Builder $query): void
    {
        $query->where('status', LessonRequestStatus::Pending);
    }
}
