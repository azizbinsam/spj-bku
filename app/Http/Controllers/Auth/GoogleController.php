<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Socialite\Contracts\User as ProviderUser;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class GoogleController extends Controller
{
    /**
     * Langkah 1: kirim pengguna ke halaman login Google.
     */
    public function redirect(): Response
    {
        return Socialite::driver('google')->redirect();
    }

    /**
     * Langkah 2: Google mengembalikan pengguna ke sini setelah login.
     */
    public function callback(Request $request): RedirectResponse
    {
        // Pengguna menekan "Batal" di halaman Google.
        if ($request->has('error')) {
            return $this->fail('Login dengan Google dibatalkan.');
        }

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable $e) {
            report($e);

            return $this->fail('Login dengan Google gagal. Silakan coba lagi.');
        }

        $email = Str::lower((string) $googleUser->getEmail());

        // Hanya percaya email yang ditandai terverifikasi oleh Google.
        $emailVerified = filter_var(
            $googleUser->user['email_verified'] ?? false,
            FILTER_VALIDATE_BOOLEAN
        );

        if ($email === '' || ! $emailVerified) {
            return $this->fail('Email akun Google Anda belum terverifikasi oleh Google.');
        }

        try {
            $user = $this->resolveUser($googleUser, $email);
        } catch (UniqueConstraintViolationException $e) {
            // Dua permintaan bersamaan mencoba membuat data yang sama.
            report($e);

            return $this->fail('Terjadi bentrokan data. Silakan coba lagi.');
        }

        if ($user === null) {
            return $this->fail(
                'Email ini sudah terdaftar tetapi belum diverifikasi. '
                    . 'Verifikasi email Anda lewat tautan yang dikirim saat mendaftar, '
                    . 'lalu coba lagi.'
            );
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    /**
     * Cari atau buat pengguna, lalu pastikan akun Google tertaut.
     * Mengembalikan null jika akun lama dengan email itu belum terverifikasi.
     */
    private function resolveUser(ProviderUser $googleUser, string $email): ?User
    {
        $providerId = (string) $googleUser->getId();

        // Aturan 1: akun Google ini sudah pernah ditautkan.
        $linked = SocialAccount::where('provider', 'google')
            ->where('provider_user_id', $providerId)
            ->first();

        if ($linked) {
            return $linked->user;
        }

        // Semua perubahan database dilakukan bersama-sama atau tidak sama sekali.
        return DB::transaction(function () use ($googleUser, $email, $providerId) {
            $user = User::where('email', $email)->first();

            if ($user) {
                // Aturan 4: jangan menautkan ke akun yang emailnya belum terverifikasi.
                if (! $user->hasVerifiedEmail()) {
                    return null;
                }
            } else {
                // Aturan 2: buat akun baru. Password acak yang tidak pernah dipakai.
                $user = User::create([
                    'name' => $googleUser->getName() ?: Str::before($email, '@'),
                    'email' => $email,
                    'password' => Str::random(64),
                ]);

                $user->markEmailAsVerified();
            }

            // Aturan 3: tautkan akun Google ke pengguna.
            SocialAccount::create([
                'user_id' => $user->id,
                'provider' => 'google',
                'provider_user_id' => $providerId,
                'provider_email' => $email,
            ]);

            return $user;
        });
    }

    private function fail(string $message): RedirectResponse
    {
        return redirect()->route('login')->withErrors(['google' => $message]);
    }
}
