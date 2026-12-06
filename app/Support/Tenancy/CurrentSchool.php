<?php

namespace App\Support\Tenancy;

use App\Models\School;
use Closure;

/**
 * Satu-satunya tempat resmi yang menyimpan "sekolah yang sedang aktif".
 * Semua bagian aplikasi membaca dari sini, tidak ada yang menebak sendiri.
 */
class CurrentSchool
{
    private ?School $school = null;

    public function set(?School $school): void
    {
        $this->school = $school;
    }

    public function get(): ?School
    {
        return $this->school;
    }

    public function id(): ?int
    {
        return $this->school?->id;
    }

    public function has(): bool
    {
        return $this->school !== null;
    }

    public function forget(): void
    {
        $this->school = null;
    }

    /**
     * Jalankan $callback seolah-olah $school sedang aktif, lalu kembalikan
     * keadaan semula (meskipun terjadi error). Dipakai oleh queue job dan tes,
     * karena di sana tidak ada pengguna yang login.
     */
    public function runFor(School $school, Closure $callback): mixed
    {
        $previous = $this->school;
        $this->school = $school;

        try {
            return $callback();
        } finally {
            $this->school = $previous;
        }
    }
}