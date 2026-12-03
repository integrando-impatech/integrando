<?php

namespace App\Models;

use App\Enums\EducationLevel;
use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

#[Hidden(['password'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    // The site has no "remember me", so there is no column for it.
    protected $rememberTokenName = '';

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'immutable_datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'education_level' => EducationLevel::class,
            'suspended_until' => 'immutable_datetime',
        ];
    }

    /** @return BelongsToMany<Topic, $this> */
    public function topics(): BelongsToMany
    {
        return $this->belongsToMany(Topic::class);
    }

    /** @return HasMany<AvailabilitySlot, $this> */
    public function slots(): HasMany
    {
        return $this->hasMany(AvailabilitySlot::class, 'tutor_id');
    }

    /** @return HasMany<Lesson, $this> */
    public function lessons(): HasMany
    {
        return $this->hasMany(Lesson::class, 'student_id');
    }

    /** @return HasMany<LessonRequest, $this> */
    public function lessonRequests(): HasMany
    {
        return $this->hasMany(LessonRequest::class, 'student_id');
    }

    /** @return HasOne<ReferralLink, $this> */
    public function referralLink(): HasOne
    {
        return $this->hasOne(ReferralLink::class, 'tutor_id');
    }

    #[Scope]
    protected function confirmed(Builder $query): void
    {
        $query->whereNotNull('email_verified_at');
    }

    #[Scope]
    protected function notSuspended(Builder $query): void
    {
        $query->where(fn (Builder $query) => $query->whereNull('suspended_until')->orWhere('suspended_until', '<=', now()));
    }

    public static function findByEmail(string $email): ?self
    {
        $user = self::firstWhere('email', $email);

        return $user && $user->email === $email ? $user : null;
    }

    public function isSuspended(): bool
    {
        return $this->suspended_until !== null && $this->suspended_until->isFuture();
    }

    public function isConfirmed(): bool
    {
        return $this->email_verified_at !== null;
    }

    public function endSessions(): void
    {
        DB::table('sessions')->where('user_id', $this->id)->delete();
    }

    /** The education in the shape that the pages receive. */
    public function education(): array
    {
        return [
            'educationLevel' => $this->education_level,
            'schoolYear' => $this->school_year,
            'course' => $this->course,
        ];
    }

    /** The education as the emails show it. */
    public function educationText(): string
    {
        return implode(', ', array_filter([
            $this->education_level->label(),
            $this->course,
            $this->school_year ? "{$this->school_year} ano" : null,
        ]));
    }

    public function firstName(): string
    {
        return Str::before(trim($this->name), ' ');
    }
}
