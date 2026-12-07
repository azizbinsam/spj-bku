<?php

namespace App\Policies\Concerns;

use App\Models\User;
use App\Support\Authorization\SchoolAccess;
use Illuminate\Database\Eloquent\Model;

/**
 * Pembungkus tipis untuk policy: memakai SchoolAccess sebagai satu-satunya
 * sumber aturan kepemilikan.
 */
trait ChecksSchoolOwnership
{
    protected function sameSchool(User $user, Model $model): bool
    {
        return SchoolAccess::sameSchool($user, $model);
    }
}
