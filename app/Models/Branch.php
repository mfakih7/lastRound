<?php

namespace App\Models;

use Database\Factories\BranchFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

#[Fillable(['name', 'phone', 'address', 'is_active'])]
class Branch extends Model
{
    /** @use HasFactory<BranchFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function coaches(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'branch_coach');
    }

    public function clients(): HasMany
    {
        return $this->hasMany(Client::class, 'preferred_branch_id');
    }

    public function trainingSessions(): HasMany
    {
        return $this->hasMany(TrainingSession::class);
    }

    public function groupClasses(): HasMany
    {
        return $this->hasMany(GroupClass::class);
    }

    public function canBeDeleted(): bool
    {
        $clients = $this->clients_count ?? $this->clients()->count();
        $coaches = $this->coaches_count ?? $this->coaches()->count();
        $sessions = $this->training_sessions_count ?? $this->trainingSessions()->count();
        $classes = $this->group_classes_count ?? $this->groupClasses()->count();

        return (int) $clients === 0 && (int) $coaches === 0 && (int) $sessions === 0 && (int) $classes === 0;
    }

    public function deactivationWarning(): string
    {
        $classes = $this->active_classes_count ?? $this->groupClasses()->active()->count();

        return $classes > 0
            ? "Deactivate this branch? It still has {$classes} active class(es). They are not changed automatically."
            : 'Deactivate this branch? It will no longer be available for new assignments.';
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        $like = '%'.addcslashes(mb_strtolower($term), '%_\\').'%';

        return $query->where(function (Builder $inner) use ($like) {
            $inner->whereRaw('lower(name) like ?', [$like])
                ->orWhereRaw("lower(coalesce(address, '')) like ?", [$like])
                ->orWhereRaw("lower(coalesce(phone, '')) like ?", [$like]);
        });
    }

    /**
     * Active branches for selectors, plus any already-assigned branches so they stay visible.
     *
     * @param  array<int, int|string|null>  $includeIds
     * @return Collection<int, Branch>
     */
    public static function options(array $includeIds = []): Collection
    {
        $includeIds = array_values(array_filter(array_map('intval', $includeIds)));

        return static::query()
            ->where(fn (Builder $query) => $query->where('is_active', true)->orWhereIn('id', $includeIds))
            ->orderBy('name')
            ->get(['id', 'name', 'is_active']);
    }
}
