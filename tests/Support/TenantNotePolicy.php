<?php

namespace Tests\Support;

use App\Models\User;
use App\Policies\Concerns\ChecksSchoolOwnership;

class TenantNotePolicy
{
    use ChecksSchoolOwnership;

    public function view(User $user, TenantNote $note): bool
    {
        return $this->sameSchool($user, $note);
    }
}
