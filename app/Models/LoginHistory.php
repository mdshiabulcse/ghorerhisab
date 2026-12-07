<?php

namespace App\Models;

use App\Enums\LoginStatus;
use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;

class LoginHistory extends Model
{
    use BelongsToUser;

    protected $fillable = [
        'user_id', 'ip', 'user_agent', 'browser', 'os', 'device_type', 'status',
        'login_at', 'logout_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => LoginStatus::class,
            'login_at' => 'datetime',
            'logout_at' => 'datetime',
        ];
    }
}
