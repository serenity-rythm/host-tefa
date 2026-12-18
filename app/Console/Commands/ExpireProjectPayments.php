<?php

namespace App\Console\Commands;

use App\Models\Order;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ExpireProjectPayments extends Command
{
    protected $signature = 'payments:expire-pending';

    protected $description = 'Expire unpaid Midtrans project orders past their expiry time';

    public function handle(): int
    {
        Order::query()
            ->whereNotNull('project_id')
            ->where('status', 'pending')
            ->where('expires_at', '<=', now())
            ->chunkById(100, function ($orders): void {
                foreach ($orders as $order) {
                    DB::transaction(function () use ($order): void {
                        $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->first();
                        if (! $lockedOrder || $lockedOrder->status !== 'pending' || $lockedOrder->expires_at?->isFuture()) {
                            return;
                        }

                        $lockedOrder->update(['status' => 'expired']);
                        $lockedOrder->payments()->where('status', 'pending')->update(['status' => 'expired']);
                        $lockedOrder->project()->where('payment_status', 'menunggu_pembayaran')->update([
                            'payment_status' => 'expired',
                        ]);
                    });
                }
            });

        $this->info('Pesanan Midtrans yang melewati batas waktu telah diperiksa.');

        return self::SUCCESS;
    }
}
