<?php

namespace App\Policies\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Lapisan keamanan kedua untuk data milik sekolah. Berbeda dari scope, pemeriksaan
 * ini memakai keanggotaan pengguna sendiri, bukan konteks permintaan, sehingga tetap
 * melindungi bila sebuah data dimuat lewat jalur yang melewati scope.
 */
trait ChecksSchoolOwnership
{
    protected function sameSchool(User $user, Model $model): bool
    {
        $schoolId = $user->school?->id;

        // Pengguna tanpa sekolah tidak pernah berhak atas data sekolah.
        if ($schoolId === null) {
            return false;
        }

        return (int) $model->getAttribute('school_id') === $schoolId;
    }
}
