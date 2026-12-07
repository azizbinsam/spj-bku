<?php

namespace App\Enums;

/**
 * Daftar izin admin. Semuanya berawalan "admin." supaya tidak pernah
 * tertukar dengan kemampuan pengguna sekolah.
 */
enum AdminPermission: string
{
    case PanelAccess = 'admin.panel.access';
    case SchoolsView = 'admin.schools.view';
    case SchoolsManage = 'admin.schools.manage';
    case SchoolsVerify = 'admin.schools.verify';
    case FiscalYearsManage = 'admin.fiscal_years.manage';
    case PlansManage = 'admin.plans.manage';
    case PaymentsVerify = 'admin.payments.verify';
    case EntitlementsManage = 'admin.entitlements.manage';
    case PaymentMethodsManage = 'admin.payment_methods.manage';
    case MessagesManage = 'admin.messages.manage';
    case NotificationsView = 'admin.notifications.view';
    case AuditView = 'admin.audit.view';
    case SystemManage = 'admin.system.manage';
}