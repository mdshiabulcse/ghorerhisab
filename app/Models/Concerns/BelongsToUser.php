<?php

namespace App\Models\Concerns;

use App\Models\Scopes\UserScope;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

/**
 * Limits every query to the logged-in user's rows and fills user_id on create.
 * Models whose user_id is nullable for system defaults override includesSystemRows().
 */
trait BelongsToUser
{
    public static function bootBelongsToUser(): void
    {
        static::addGlobalScope(new UserScope(static::includesSystemRows()));

        static::creating(function (Model $model) {
            if ($model->user_id === null && Auth::check()) {
                $model->user_id = Auth::id();
            }
        });
    }

    public static function includesSystemRows(): bool
    {
        return false;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isSystemRow(): bool
    {
        return $this->user_id === null;
    }

    public function scopeOwnedBy(Builder $query, User|int $user): Builder
    {
        $id = $user instanceof User ? $user->id : $user;
        $column = $this->qualifyColumn('user_id');

        $query = $query->withoutGlobalScope(UserScope::class);

        return static::includesSystemRows()
            ? $query->where(fn (Builder $q) => $q->where($column, $id)->orWhereNull($column))
            : $query->where($column, $id);
    }
}
