<?php

namespace App\Enums;

/**
 * Daftar kemampuan di dalam sebuah sekolah. Nilainya dipakai sebagai nama
 * izin di route (can:...) dan di controller (Gate::authorize(...)).
 */
enum SchoolAbility: string
{
    case ViewData = 'data.view';
    case PreviewDocuments = 'documents.preview';
    case DownloadGenerated = 'documents.download';
    case ViewPackages = 'packages.view';
    case ImportBku = 'bku.import';
    case EditTransactions = 'transactions.edit';
    case UploadDocuments = 'documents.upload';
    case ManagePayments = 'payments.manage';
    case GenerateSpj = 'spj.generate';
    case PurchasePackages = 'packages.purchase';
    case EditSchoolProfile = 'school.profile.update';
    case ManageMembers = 'members.manage';
}