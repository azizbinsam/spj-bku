<?php

namespace App\Support\Tenancy;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Filter otomatis: setiap query hanya melihat data sekolah yang sedang aktif.
 */
class SchoolScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $schoolId = app(CurrentSchool::class)->id();

        if ($schoolId === null) {
            // Gagal tertutup: tanpa sekolah aktif, tidak ada data yang terlihat.
            $builder->whereRaw('1 = 0');

            return;
        }

        $builder->where($model->qualifyColumn('school_id'), $schoolId);
    }
}
