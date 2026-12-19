<?php

namespace App\Policies;

use App\Models\Lampiran;
use App\Models\User;

class LampiranPolicy
{
    /** Hak unduh lampiran mengikuti hak melihat proposal induknya. */
    public function view(User $user, Lampiran $lampiran): bool
    {
        return $user->can('view', $lampiran->proposal);
    }
}
