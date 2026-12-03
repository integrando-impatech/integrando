<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Subject extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /** @return HasMany<Topic, $this> */
    public function topics(): HasMany
    {
        return $this->hasMany(Topic::class);
    }

    /** The active subjects with their active topics, in the shape that the pages receive. */
    public static function choices(): Collection
    {
        return self::query()->active()->with(['topics' => fn ($topics) => $topics->active()->listed()])->orderBy('name')->get()
            ->map(fn (self $subject) => [
                'id' => $subject->id,
                ...$subject->label(),
                'topics' => $subject->topics->map->only('id', 'name'),
            ]);
    }

    /** @return array{name: string, color: string} */
    public function label(): array
    {
        return $this->only('name', 'color');
    }

    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }
}
