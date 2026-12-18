<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['code', 'name', 'category_id', 'is_active'])]
class Equipment extends Model
{
    protected $table = 'equipment';

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Case-insensitive match on name, and on code when $includeCode is true.
     *
     * Viewers search by name only: matching on code would let them discover codes they cannot see.
     *
     * `%` and `_` in the term are literal characters, not wildcards. The explicit
     * ESCAPE clause keeps this working on both MySQL and SQLite.
     */
    public function scopeSearch(Builder $query, string $term, bool $includeCode = true): Builder
    {
        $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term).'%';

        return $query->where(function (Builder $inner) use ($pattern, $includeCode): void {
            $inner->whereRaw("equipment.name LIKE ? ESCAPE '!'", [$pattern]);

            if ($includeCode) {
                $inner->orWhereRaw("equipment.code LIKE ? ESCAPE '!'", [$pattern]);
            }
        });
    }

    public function scopeInCategory(Builder $query, int $categoryId): Builder
    {
        return $query->where('category_id', $categoryId);
    }

    /**
     * @param  'active'|'inactive'|'all'  $status
     */
    public function scopeWithStatus(Builder $query, string $status): Builder
    {
        return match ($status) {
            'active' => $query->where('is_active', true),
            'inactive' => $query->where('is_active', false),
            default => $query,
        };
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
