<?php

namespace App\Policies;

use App\Models\ClassSession;
use App\Models\User;

class ClassSessionPolicy
{
    public function update(User $user, ClassSession $classSession): bool
    {
        return $user->isAdmin();
    }

    /**
     * Admins, the occurrence coach (including a substitute) and the class's main coach.
     */
    public function manageAttendance(User $user, ClassSession $classSession): bool
    {
        return $user->isAdmin()
            || (int) $classSession->coach_user_id === $user->id
            || (int) $classSession->groupClass?->coach_user_id === $user->id;
    }
}
