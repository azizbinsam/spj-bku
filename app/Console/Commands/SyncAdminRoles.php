<?php

namespace App\Console\Commands;

use App\Support\Admin\AdminRoleSynchronizer;
use Illuminate\Console\Command;

class SyncAdminRoles extends Command
{
    protected $signature = 'app:sync-admin-roles';

    protected $description = 'Buat atau sinkronkan peran dan izin admin sesuai definisi di kode';

    public function handle(): int
    {
        AdminRoleSynchronizer::sync();

        $this->info('Peran dan izin admin sudah disinkronkan.');

        return self::SUCCESS;
    }
}
