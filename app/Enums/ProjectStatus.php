<?php

namespace App\Enums;

enum ProjectStatus: string
{
    case PendingApproval = 'pending_approval';
    case PendingPayment = 'pending_payment';
    case Rejected = 'rejected';
    case Queued = 'queued';
    case Provisioning = 'provisioning';
    case Running = 'running';
    case Failed = 'failed';
    case Deleting = 'deleting';

    public function label(): string
    {
        return match ($this) {
            self::PendingApproval => 'Menunggu Persetujuan Admin',
            self::PendingPayment => 'Menunggu Pembayaran',
            self::Rejected => 'Ditolak',
            self::Queued => 'Dalam Antrean (Queued)',
            self::Provisioning => 'Sedang Diproses (Provisioning)',
            self::Running => 'Aktif (Running)',
            self::Failed => 'Gagal Deploy',
            self::Deleting => 'Sedang Dihapus',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::PendingApproval => 'bg-amber-100 text-amber-800 border-amber-200',
            self::PendingPayment => 'bg-orange-100 text-orange-800 border-orange-200',
            self::Rejected => 'bg-rose-100 text-rose-800 border-rose-200',
            self::Queued => 'bg-sky-100 text-sky-800 border-sky-200',
            self::Provisioning => 'bg-indigo-100 text-indigo-800 border-indigo-200',
            self::Running => 'bg-emerald-100 text-emerald-800 border-emerald-200',
            self::Failed => 'bg-red-100 text-red-800 border-red-200',
            self::Deleting => 'bg-slate-200 text-slate-700 border-slate-300',
        };
    }

    /** Label pendek untuk daftar admin. */
    public function shortLabel(): string
    {
        return match ($this) {
            self::PendingApproval => 'Menunggu',
            self::PendingPayment => 'Belum Bayar',
            self::Rejected => 'Ditolak',
            self::Queued => 'Antrean',
            self::Provisioning => 'Diproses',
            self::Running => 'Aktif',
            self::Failed => 'Gagal',
            self::Deleting => 'Dihapus',
        };
    }

    /** Kelas chip (latar pucat + titik berwarna) untuk daftar admin. */
    public function chipClasses(): string
    {
        return match ($this) {
            self::PendingApproval => 'bg-amber-50 text-amber-800',
            self::PendingPayment => 'bg-orange-50 text-orange-800',
            self::Rejected, self::Failed => 'bg-rose-50 text-rose-700',
            self::Queued => 'bg-sky-50 text-sky-800',
            self::Provisioning => 'bg-indigo-50 text-indigo-800',
            self::Running => 'bg-emerald-50 text-emerald-700',
            self::Deleting => 'bg-slate-100 text-slate-600',
        };
    }

    public function dotClasses(): string
    {
        return match ($this) {
            self::PendingApproval => 'bg-amber-500',
            self::PendingPayment => 'bg-orange-500',
            self::Rejected, self::Failed => 'bg-rose-500',
            self::Queued => 'bg-sky-500',
            self::Provisioning => 'bg-indigo-500',
            self::Running => 'bg-emerald-500',
            self::Deleting => 'bg-slate-400',
        };
    }
}
