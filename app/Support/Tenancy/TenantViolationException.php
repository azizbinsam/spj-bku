<?php

namespace App\Support\Tenancy;

use RuntimeException;

/**
 * Dilempar saat ada upaya melanggar batas antar sekolah.
 */
class TenantViolationException extends RuntimeException
{
}