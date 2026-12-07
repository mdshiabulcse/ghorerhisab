<?php

namespace App\Models;

use App\Enums\RelationGroup;
use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RelationType extends Model
{
    use BelongsToUser;

    protected $fillable = ['user_id', 'name', 'group', 'sort_order'];

    protected function casts(): array
    {
        return [
            'group' => RelationGroup::class,
        ];
    }

    public static function includesSystemRows(): bool
    {
        return true;
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(Contact::class);
    }
}
