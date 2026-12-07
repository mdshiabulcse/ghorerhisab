<?php

namespace App\Models;

use App\Enums\Direction;
use App\Enums\TransactionType;
use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    use BelongsToUser;

    protected $fillable = ['user_id', 'parent_id', 'name', 'direction', 'txn_type', 'icon', 'sort_order'];

    protected function casts(): array
    {
        return [
            'direction' => Direction::class,
            'txn_type' => TransactionType::class,
        ];
    }

    public static function includesSystemRows(): bool
    {
        return true;
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Category::class, 'parent_id');
    }
}
