<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['project_id', 'triggered_by', 'action', 'status', 'message', 'output'])]
class DeploymentLog extends Model
{
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function triggeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'triggered_by');
    }

    /**
     * Ringkasan aman untuk mahasiswa. Pesan mentah (path server, error aaPanel, dsb.)
     * hanya boleh dilihat admin, jadi mahasiswa hanya menerima teks ramah ini.
     * Mengembalikan null untuk entri teknis yang tidak perlu ditampilkan ke mahasiswa.
     *
     * @return array{text: string, tone: 'info'|'success'|'danger'}|null
     */
    public function studentSummary(): ?array
    {
        $failed = in_array($this->status, ['failed', 'error'], true);

        return match ($this->action) {
            'submit' => ['text' => 'Pengajuan hosting dikirim.', 'tone' => 'info'],
            'resubmit' => ['text' => 'Pengajuan diperbarui dan dikirim ulang.', 'tone' => 'info'],
            'approve' => ['text' => 'Pengajuan disetujui admin.', 'tone' => 'success'],
            'reject' => ['text' => 'Pengajuan ditolak admin.', 'tone' => 'danger'],
            'service_change' => ['text' => 'Perubahan subdomain/layanan diajukan.', 'tone' => 'info'],
            'update_request' => ['text' => 'Upload ulang kode diajukan.', 'tone' => 'info'],
            'update_approve' => ['text' => 'Upload ulang kode disetujui admin.', 'tone' => 'success'],
            'update_reject' => ['text' => 'Upload ulang kode ditolak admin.', 'tone' => 'danger'],
            'update_cancel' => ['text' => 'Pengajuan upload ulang dibatalkan.', 'tone' => 'info'],
            'provision', 'redeploy' => match (true) {
                $failed => ['text' => 'Proses deploy gagal. Admin akan menindaklanjuti.', 'tone' => 'danger'],
                $this->status === 'success' => [
                    'text' => $this->action === 'provision' ? 'Situs aktif.' : 'Kode terbaru berhasil di-deploy.',
                    'tone' => 'success',
                ],
                default => null,
            },
            default => null,
        };
    }
}
