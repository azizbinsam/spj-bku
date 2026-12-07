<?php

namespace App\Enums;

use App\Enums\AdminPermission;

/**
 * Peran admin dan izin yang dibawa masing-masing.
 * Definisi ini adalah sumber kebenaran; database hanya salinannya
 * (disinkronkan oleh perintah app:sync-admin-roles).
 */
enum AdminRole: string
{
    case SuperAdmin = 'super_admin';
    case SchoolManager = 'school_manager';
    case SchoolVerifier = 'school_verifier';
    case PaymentVerifier = 'payment_verifier';
    case FiscalYearManager = 'fiscal_year_manager';

    /**
     * @return array<int, AdminPermission>
     */
    public function permissions(): array
    {
        return match ($this) {
            self::SuperAdmin => AdminPermission::cases(),

            self::SchoolManager => [
                AdminPermission::PanelAccess,
                AdminPermission::SchoolsView,
                AdminPermission::SchoolsManage,
                AdminPermission::MessagesManage,
                AdminPermission::NotificationsView,
            ],

            self::SchoolVerifier => [
                AdminPermission::PanelAccess,
                AdminPermission::SchoolsView,
                AdminPermission::SchoolsVerify,
                AdminPermission::MessagesManage,
            ],

            self::PaymentVerifier => [
                AdminPermission::PanelAccess,
                AdminPermission::SchoolsView,
                AdminPermission::PaymentsVerify,
                AdminPermission::MessagesManage,
            ],

            self::FiscalYearManager => [
                AdminPermission::PanelAccess,
                AdminPermission::FiscalYearsManage,
            ],
        };
    }
}