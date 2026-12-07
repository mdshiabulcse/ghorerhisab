<?php

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;

class UserScope implements Scope
{
    public function __construct(private readonly bool $includeSystemRows = false)
    {
    }

    public function apply(Builder $builder, Model $model): void
    {
        // Console commands, seeders and queued jobs have no logged-in user; they must filter explicitly.
        if (! Auth::check()) {
            return;
        }

        $column = $model->qualifyColumn('user_id');

        if ($this->includeSystemRows) {
            $builder->where(fn (Builder $q) => $q->where($column, Auth::id())->orWhereNull($column));

            return;
        }

        $builder->where($column, Auth::id());
    }
}
