<?php

namespace Tests\Support;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

/**
 * Model khusus tes untuk membuktikan isolasi antar sekolah. Tabelnya
 * dibuat sementara di dalam tes, bukan di database aplikasi.
 */
class TenantNote extends Model
{
    use BelongsToSchool;

    protected $table = 'tenant_notes';

    // school_id sengaja TIDAK ada di sini.
    protected $fillable = ['title'];
}
