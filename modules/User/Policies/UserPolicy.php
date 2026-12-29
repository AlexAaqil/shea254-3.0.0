<?php

namespace Modules\User\Policies;

use Modules\User\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, User $target): bool
    {
        return $user->isAdmin() || $user->id === $target->id;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, User $target): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->isAdmin() && ! $target->isSuperAdmin();
    }

    public function delete(User $user, User $target): bool
    {
        if ($user->isSuperAdmin()) {
            return $user->id !== $target->id;
        }

        return $user->isAdmin() && ! $target->isSuperAdmin() && ! $target->isAdmin();
    }
}
