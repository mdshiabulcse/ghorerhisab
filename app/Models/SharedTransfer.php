<?php

namespace App\Models;

use App\Enums\SharedTransferStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SharedTransfer extends Model
{
    protected $fillable = [
        'transaction_id',
        'sender_id',
        'receiver_id',
        'receiver_transaction_id',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'status' => SharedTransferStatus::class,
        ];
    }

    public function scopeForUser(Builder $query, User|int $user): Builder
    {
        $id = $user instanceof User ? $user->id : $user;

        return $query->where(fn (Builder $q) => $q->where('sender_id', $id)->orWhere('receiver_id', $id));
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'receiver_id');
    }

    public function receiverTransaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'receiver_transaction_id');
    }
}
