<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Notifications\ResetPasswordBn;
use App\Notifications\VerifyEmailBn;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        $this->notify(new ResetPasswordBn($token));
    }

    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new VerifyEmailBn);
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'role',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'pin_hash',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isGeneral(): bool
    {
        return $this->role === UserRole::General;
    }

    public function books(): HasMany
    {
        return $this->hasMany(Book::class);
    }

    public function currentBook(): BelongsTo
    {
        return $this->belongsTo(Book::class, 'current_book_id');
    }

    public function accounts(): HasMany
    {
        return $this->hasMany(Account::class);
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(Contact::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class);
    }

    public function loginHistories(): HasMany
    {
        return $this->hasMany(LoginHistory::class);
    }

    public function notificationSettings(): HasMany
    {
        return $this->hasMany(NotificationSetting::class);
    }

    public function connections(): HasMany
    {
        return $this->hasMany(Connection::class, 'requester_id');
    }

    public function conversations(): BelongsToMany
    {
        return $this->belongsToMany(Conversation::class)
            ->withPivot(['role', 'last_read_message_id', 'muted_until'])
            ->withTimestamps();
    }

    public function sharedTransfersSent(): HasMany
    {
        return $this->hasMany(SharedTransfer::class, 'sender_id');
    }

    public function sharedTransfersReceived(): HasMany
    {
        return $this->hasMany(SharedTransfer::class, 'receiver_id');
    }
}
