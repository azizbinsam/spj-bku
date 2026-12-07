<?php

namespace App\Support\Authorization;

use App\Enums\SchoolAbility;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

class SchoolAbilities
{
    /**
     * Daftarkan setiap SchoolAbility sebagai Gate. Dua lapisan:
     * 1. peran pengguna di sekolahnya harus mengizinkan kemampuan itu;
     * 2. bila sebuah data disertakan, data itu harus milik sekolah pengguna.
     */
    public static function register(): void
    {
        foreach (SchoolAbility::cases() as $ability) {
            Gate::define(
                $ability->value,
                function (User $user, ?Model $model = null) use ($ability): bool {
                    $role = $user->schoolRole();

                    if ($role === null || ! $role->can($ability)) {
                        return false;
                    }

                    return $model === null || SchoolAccess::sameSchool($user, $model);
                }
            );
        }
    }
}
