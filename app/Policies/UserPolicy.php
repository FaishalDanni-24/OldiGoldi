<?php

namespace App\Policies;

use App\Models\Users\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, User $target): bool
    {
        return $user->user_id === $target->user_id || $user->isAdmin();
    }

    public function update(User $user, User $target): bool
    {
        return $user->user_id === $target->user_id || $user->isAdmin();
    }

    public function delete(User $user, User $target): bool
    {
        return $user->isAdmin() && $user->user_id !== $target->user_id;
    }
}
