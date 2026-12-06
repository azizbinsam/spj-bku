<?php

namespace App\Http\Middleware;

use App\Support\Tenancy\CurrentSchool;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menolak akses jika pengguna belum terhubung ke sekolah.
 * (Di TASK-023, penolakan ini diganti dengan pengalihan ke onboarding.)
 */
class RequireSchool
{
    public function __construct(private CurrentSchool $currentSchool) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->currentSchool->has()) {
            abort(403, 'Akun Anda belum terhubung ke sekolah.');
        }

        return $next($request);
    }
}
