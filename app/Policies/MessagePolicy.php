<?php

namespace App\Policies;

use App\Models\Message;
use App\Models\User;

class MessagePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Message $message): bool
    {
        return $message->conversation()->whereHas('users', fn ($q) => $q->where('users.id', $user->id))->exists();
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Message $message): bool
    {
        return (int) $message->user_id === (int) $user->id;
    }

    public function delete(User $user, Message $message): bool
    {
        return (int) $message->user_id === (int) $user->id;
    }
}
