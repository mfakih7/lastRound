<?php

namespace App\Policies;

use App\Models\GroupClass;
use App\Models\User;

class GroupClassPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, GroupClass $groupClass): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, GroupClass $groupClass): bool
    {
        return $user->isAdmin();
    }
}
