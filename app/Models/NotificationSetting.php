<?php

namespace App\Models;

use App\Enums\NotificationEvent;
use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;

class NotificationSetting extends Model
{
    use BelongsToUser;

    protected $fillable = ['user_id', 'event_key', 'in_app', 'email', 'threshold_amount', 'remind_days_before'];

    protected function casts(): array
    {
        return [
            'event_key' => NotificationEvent::class,
            'in_app' => 'boolean',
            'email' => 'boolean',
            'threshold_amount' => 'decimal:2',
            'remind_days_before' => 'integer',
        ];
    }
}
