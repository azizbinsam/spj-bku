<?php

namespace App\Http\Middleware;

use App\Support\Tenancy\CurrentSchool;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menentukan sekolah aktif dari keanggotaan pengguna yang login.
 * Sekolah aktif TIDAK PERNAH diambil dari input permintaan (URL, form, header).
 */
class SetCurrentSchool
{
    public function __construct(private CurrentSchool $currentSchool) {}

    public function handle(Request $request, Closure $next): Response
    {
        // Mulai dari kosong, supaya tidak ada sisa dari permintaan sebelumnya.
        $this->currentSchool->forget();

        $user = $request->user();

        if ($user !== null) {
            $this->currentSchool->set($user->school);
        }

        return $next($request);
    }
}
