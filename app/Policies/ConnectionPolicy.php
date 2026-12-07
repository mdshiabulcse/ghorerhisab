<?php

namespace App\Policies;

use App\Models\Connection;
use App\Models\User;

class ConnectionPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Connection $connection): bool
    {
        return $connection->involves($user);
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Connection $connection): bool
    {
        return $connection->involves($user);
    }

    public function delete(User $user, Connection $connection): bool
    {
        return $connection->involves($user);
    }
}
