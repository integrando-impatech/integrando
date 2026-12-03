<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Topic extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /** @return BelongsTo<Subject, $this> */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    /** Topics that people can choose today. Old lessons keep the others. */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('topics.is_active', true)->whereRelation('subject', 'is_active', true);
    }

    /** By name, with the topics for everything else at the end. */
    #[Scope]
    protected function listed(Builder $query): void
    {
        $query->orderByRaw("name like 'Outros%'")->orderBy('name');
    }
}
