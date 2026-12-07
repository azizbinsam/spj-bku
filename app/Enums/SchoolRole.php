<?php

namespace App\Enums;

/**
 * Peran pengguna di dalam sekolahnya (disimpan di school_members.role).
 * Matriks izin ada di method abilities(); lihat PRD.md bagian 3.1.
 */
enum SchoolRole: string
{
    case Owner = 'owner';
    case Principal = 'principal';
    case Treasurer = 'treasurer';
    case Operator = 'operator';
    case Viewer = 'viewer';

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Owner / Admin Sekolah',
            self::Principal => 'Kepala Sekolah',
            self::Treasurer => 'Bendahara',
            self::Operator => 'Operator',
            self::Viewer => 'Viewer',
        };
    }

    /**
     * @return array<int, SchoolAbility>
     */
    public function abilities(): array
    {
        $readOnly = [
            SchoolAbility::ViewData,
            SchoolAbility::PreviewDocuments,
            SchoolAbility::DownloadGenerated,
            SchoolAbility::ViewPackages,
        ];

        return match ($this) {
            // Owner memegang semua kemampuan, termasuk yang ditambahkan nanti.
            self::Owner => SchoolAbility::cases(),

            // Bendahara memakai daftar eksplisit, supaya kemampuan baru
            // tidak otomatis ikut terbuka baginya.
            self::Treasurer => [
                ...$readOnly,
                SchoolAbility::ImportBku,
                SchoolAbility::EditTransactions,
                SchoolAbility::UploadDocuments,
                SchoolAbility::ManagePayments,
                SchoolAbility::GenerateSpj,
                SchoolAbility::PurchasePackages,
            ],

            self::Operator => [
                ...$readOnly,
                SchoolAbility::ImportBku,
                SchoolAbility::EditTransactions,
                SchoolAbility::UploadDocuments,
            ],

            self::Principal, self::Viewer => $readOnly,
        };
    }

    public function can(SchoolAbility $ability): bool
    {
        return in_array($ability, $this->abilities(), true);
    }
}
