<?php

namespace App\Enums;

enum ProjectStatus: string
{
    case PendingApproval = 'pending_approval';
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
            self::Rejected => 'bg-rose-100 text-rose-800 border-rose-200',
            self::Queued => 'bg-sky-100 text-sky-800 border-sky-200',
            self::Provisioning => 'bg-indigo-100 text-indigo-800 border-indigo-200',
            self::Running => 'bg-emerald-100 text-emerald-800 border-emerald-200',
            self::Failed => 'bg-red-100 text-red-800 border-red-200',
            self::Deleting => 'bg-slate-200 text-slate-700 border-slate-300',
        };
    }
}
