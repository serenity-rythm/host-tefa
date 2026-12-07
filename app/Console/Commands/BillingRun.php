<?php

namespace App\Console\Commands;

use App\Jobs\ProvisionServiceJob;
use App\Models\Invoice;
use App\Models\Service;
use App\Services\BillingService;
use Illuminate\Console\Command;

class BillingRun extends Command
{
    protected $signature = 'tefa:billing';

    protected $description = 'Invoice perpanjangan, suspend, terminate, dan pembatalan invoice kedaluwarsa';

    public function handle(BillingService $billing): int
    {
        // 1. Invoice order baru yang lewat jatuh tempo -> batal
        Invoice::whereNull('service_id')
            ->where('status', 'unpaid')
            ->where('due_at', '<', now())
            ->get()
            ->each(function (Invoice $inv) {
                $inv->update(['status' => 'cancelled']);
                $inv->order->update(['status' => 'cancelled']);
            });

        // 2. Buat invoice perpanjangan (H-7)
        Service::where('status', 'active')
            ->where('expires_at', '<=', now()->addDays(config('tefa.renewal_notice_days')))
            ->whereDoesntHave('invoices', fn ($q) => $q->whereIn('status', ['unpaid', 'pending_verification']))
            ->get()
            ->each(function (Service $s) use ($billing) {
                $billing->createRenewalInvoice($s);
            });

        // 3. Suspend layanan yang lewat masa tenggang
        Service::where('status', 'active')
            ->where('expires_at', '<', now()->subDays(config('tefa.grace_days')))
            ->get()
            ->each(function (Service $s) {
                ProvisionServiceJob::dispatch($s->id, 'suspend');
            });

        // 4. Terminate layanan yang lama suspended
        Service::where('status', 'suspended')
            ->where('expires_at', '<', now()->subDays(config('tefa.terminate_after_days')))
            ->get()
            ->each(function (Service $s) {
                ProvisionServiceJob::dispatch($s->id, 'terminate');
            });

        $this->info('Billing selesai.');

        return self::SUCCESS;
    }
}
