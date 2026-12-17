<?php

namespace App\Policies;

use App\Models\PregnancyProfile;
use App\Models\User;

class PregnancyProfilePolicy
{
    public function view(User $user, PregnancyProfile $profile): bool
    {
        return $user->role === 'mother' && (int) $profile->user_id === (int) $user->id;
    }

    public function update(User $user, PregnancyProfile $profile): bool
    {
        return $this->view($user, $profile);
    }
}
