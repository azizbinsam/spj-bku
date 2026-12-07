<?php

namespace App\Models;

use App\Enums\AdminPermission;
use App\Enums\SchoolRole;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements FilamentUser, MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    /**
     * Siapa yang boleh membuka panel admin Filament.
     * Syarat: email terverifikasi DAN punya izin admin.panel.access.
     * Pengguna sekolah tidak pernah diberi peran admin, jadi otomatis ditolak.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        if ($panel->getId() !== 'admin') {
            return false;
        }

        return $this->hasVerifiedEmail()
            && $this->can(AdminPermission::PanelAccess->value);
    }

    /**
     * Akun penyedia login (misalnya Google) yang tertaut ke pengguna ini.
     */
    public function socialAccounts(): HasMany
    {
        return $this->hasMany(SocialAccount::class);
    }

    /**
     * Keanggotaan sekolah pengguna ini (paling banyak satu).
     */
    public function schoolMember(): HasOne
    {
        return $this->hasOne(SchoolMember::class);
    }

    /**
     * Sekolah tempat pengguna ini menjadi anggota (lewat keanggotaan).
     */
    public function school(): HasOneThrough
    {
        return $this->hasOneThrough(
            School::class,
            SchoolMember::class,
            'user_id',   // kolom di school_members yang menunjuk ke users
            'id',        // kolom di schools yang dituju
            'id',        // kolom id di users
            'school_id'  // kolom di school_members yang menunjuk ke schools
        );
    }

    /**
     * Peran pengguna di sekolahnya. Null jika tidak punya keanggotaan aktif atau
     * nilai perannya tidak dikenal, sehingga semua kemampuan ditolak (gagal tertutup).
     */
    public function schoolRole(): ?SchoolRole
    {
        $member = $this->schoolMember;

        if ($member === null || $member->status !== SchoolMember::STATUS_ACTIVE) {
            return null;
        }

        return SchoolRole::tryFrom($member->role);
    }
}
