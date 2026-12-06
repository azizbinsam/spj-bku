<?php

namespace App\Models;

use Database\Factories\SchoolFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class School extends Model
{
    /** @use HasFactory<SchoolFactory> */
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_VERIFIED = 'verified';

    public const STATUS_REJECTED = 'rejected';

    /**
     * Hanya data profil biasa yang boleh diisi massal.
     * status, verified_*, dan onboarding_completed_at sengaja TIDAK ada di sini
     * supaya tidak bisa diubah lewat form; kode kita yang mengubahnya secara eksplisit.
     */
    protected $fillable = [
        'name',
        'npsn',
        'education_level',
        'address',
        'village',
        'district',
        'regency',
        'province',
        'phone',
        'whatsapp_number',
        'email',
        'logo_path',
    ];

    protected function casts(): array
    {
        return [
            'onboarding_completed_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    public function members(): HasMany
    {
        return $this->hasMany(SchoolMember::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'school_members');
    }

    public function isVerified(): bool
    {
        return $this->status === self::STATUS_VERIFIED;
    }
}