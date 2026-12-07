<?php

namespace App\Support\Authorization;

use App\Models\School;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Satu-satunya tempat yang menjawab: "apakah data ini milik sekolah pengguna?"
 * Memakai keanggotaan pengguna sendiri, bukan konteks permintaan.
 */
class SchoolAccess
{
    public static function sameSchool(User $user, Model $model): bool
    {
        $schoolId = $user->school?->id;

        // Pengguna tanpa sekolah tidak pernah berhak atas data sekolah.
        if ($schoolId === null) {
            return false;
        }

        // Untuk model School itu sendiri, kuncinya adalah id, bukan school_id.
        if ($model instanceof School) {
            return $model->id === $schoolId;
        }

        return (int) $model->getAttribute('school_id') === $schoolId;
    }
}
