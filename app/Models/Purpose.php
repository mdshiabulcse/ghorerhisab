<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;

class Purpose extends Model
{
    use BelongsToUser;

    protected $fillable = ['user_id', 'name', 'sort_order'];

    public static function includesSystemRows(): bool
    {
        return true;
    }
}
