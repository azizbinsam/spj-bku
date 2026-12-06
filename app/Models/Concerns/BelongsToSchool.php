<?php

namespace App\Models\Concerns;

use App\Models\School;
use App\Support\Tenancy\CurrentSchool;
use App\Support\Tenancy\SchoolScope;
use App\Support\Tenancy\TenantViolationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pasang pada setiap model yang datanya milik satu sekolah
 * (tabelnya wajib punya kolom school_id).
 *
 * Jangan masukkan 'school_id' ke $fillable model yang memakai trait ini.
 */
trait BelongsToSchool
{
    public static function bootBelongsToSchool(): void
    {
        static::addGlobalScope(new SchoolScope);

        static::saving(function (Model $model): void {
            $currentId = app(CurrentSchool::class)->id();
            $schoolId = $model->getAttribute('school_id');

            if ($model->exists && $model->isDirty('school_id')) {
                throw new TenantViolationException('school_id tidak boleh diubah setelah data dibuat.');
            }

            if ($currentId !== null) {
                if ($schoolId === null) {
                    // Data baru otomatis menempel ke sekolah aktif.
                    $model->setAttribute('school_id', $currentId);
                } elseif ((int) $schoolId !== $currentId) {
                    throw new TenantViolationException('Data milik sekolah lain tidak boleh disimpan.');
                }

                return;
            }

            // Tidak ada sekolah aktif (misalnya perintah konsol atau tindakan admin):
            // school_id wajib diisi eksplisit oleh kode server.
            if ($schoolId === null) {
                throw new TenantViolationException('Tidak ada sekolah aktif, school_id wajib diisi eksplisit.');
            }
        });

        static::deleting(function (Model $model): void {
            $currentId = app(CurrentSchool::class)->id();

            if ($currentId !== null && (int) $model->getAttribute('school_id') !== $currentId) {
                throw new TenantViolationException('Data milik sekolah lain tidak boleh dihapus.');
            }
        });
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    /**
     * Satu-satunya cara resmi melewati scope sekolah (untuk panel admin
     * atau pekerjaan sistem). Mudah dicari di kode dengan nama ini.
     */
    public static function allSchools(): Builder
    {
        return static::withoutGlobalScope(SchoolScope::class);
    }
}
