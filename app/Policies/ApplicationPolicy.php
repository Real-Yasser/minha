<?php

namespace App\Policies;

use App\Models\Application;
use App\Models\User;

class ApplicationPolicy
{
    public function manage(User $user, Application $application): bool
    {
        return $application->user_id === $user->id;
    }
}
