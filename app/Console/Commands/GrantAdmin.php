<?php

namespace App\Console\Commands;

use App\Enums\AdminRole;
use App\Models\User;
use App\Support\Admin\AdminRoleSynchronizer;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class GrantAdmin extends Command
{
    protected $signature = 'app:grant-admin
        {email : Email akun yang akan diberi peran}
        {role : super_admin, school_manager, school_verifier, payment_verifier, atau fiscal_year_manager}
        {--verify-email : Tandai email akun ini sebagai terverifikasi}';

    protected $description = 'Beri peran admin kepada sebuah akun (hanya bisa dari konsol server)';

    public function handle(): int
    {
        $role = AdminRole::tryFrom((string) $this->argument('role'));

        if ($role === null) {
            $this->error('Peran tidak dikenal. Pilihan: '.implode(', ', array_column(AdminRole::cases(), 'value')));

            return self::FAILURE;
        }

        $user = User::where('email', Str::lower((string) $this->argument('email')))->first();

        if ($user === null) {
            $this->error('Tidak ada akun dengan email itu. Daftarkan akunnya dulu.');

            return self::FAILURE;
        }

        if (! $user->hasVerifiedEmail()) {
            if (! $this->option('verify-email')) {
                $this->error(
                    'Email akun ini belum terverifikasi. Jalankan ulang dengan --verify-email '
                    .'jika Anda yakin akun ini milik orang yang tepat.'
                );

                return self::FAILURE;
            }

            $user->markEmailAsVerified();
        }

        if ($user->schoolMember()->exists()) {
            $this->warn('Peringatan: akun ini juga anggota sebuah sekolah. Sebaiknya akun admin dipisahkan dari akun sekolah.');
        }

        // Pastikan peran dan izinnya ada sebelum diberikan.
        AdminRoleSynchronizer::sync();

        $user->assignRole($role->value);

        $this->info("Peran {$role->value} diberikan kepada {$user->email}.");

        return self::SUCCESS;
    }
}