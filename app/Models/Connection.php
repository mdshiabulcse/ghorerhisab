<?php

namespace App\Models;

use App\Enums\ConnectionStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Connection extends Model
{
    protected $fillable = [
        'requester_id',
        'addressee_id',
        'user_low_id',
        'user_high_id',
        'requester_relation_id',
        'addressee_relation_id',
        'status',
        'blocked_by',
        'note',
        'responded_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => ConnectionStatus::class,
            'responded_at' => 'datetime',
        ];
    }

    public static function pairIds(int $a, int $b): array
    {
        return $a < $b ? [$a, $b] : [$b, $a];
    }

    public function involves(User|int $user): bool
    {
        $id = $user instanceof User ? $user->id : $user;

        return (int) $this->requester_id === (int) $id || (int) $this->addressee_id === (int) $id;
    }

    public function otherUser(User|int $user): User
    {
        $id = $user instanceof User ? $user->id : $user;

        return (int) $this->requester_id === (int) $id ? $this->addressee : $this->requester;
    }

    /** Relation this user chose for the other person (বাবা, স্ত্রী …). */
    public function relationFor(User|int $user): ?RelationType
    {
        $id = $user instanceof User ? $user->id : $user;

        return (int) $this->requester_id === (int) $id
            ? $this->requesterRelation
            : $this->addresseeRelation;
    }

    public function scopeForUser(Builder $query, User|int $user): Builder
    {
        $id = $user instanceof User ? $user->id : $user;

        return $query->where(fn (Builder $q) => $q->where('requester_id', $id)->orWhere('addressee_id', $id));
    }

    public function scopeAccepted(Builder $query): Builder
    {
        return $query->where('status', ConnectionStatus::Accepted);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function addressee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'addressee_id');
    }

    public function blockedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'blocked_by');
    }

    public function requesterRelation(): BelongsTo
    {
        return $this->belongsTo(RelationType::class, 'requester_relation_id')->withoutGlobalScopes();
    }

    public function addresseeRelation(): BelongsTo
    {
        return $this->belongsTo(RelationType::class, 'addressee_relation_id')->withoutGlobalScopes();
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(Contact::class);
    }
}
