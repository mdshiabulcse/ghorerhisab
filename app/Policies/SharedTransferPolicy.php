<?php

namespace App\Policies;

use App\Models\SharedTransfer;
use App\Models\User;

class SharedTransferPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, SharedTransfer $sharedTransfer): bool
    {
        return (int) $sharedTransfer->sender_id === (int) $user->id
            || (int) $sharedTransfer->receiver_id === (int) $user->id;
    }

    public function update(User $user, SharedTransfer $sharedTransfer): bool
    {
        return (int) $sharedTransfer->receiver_id === (int) $user->id;
    }
}
