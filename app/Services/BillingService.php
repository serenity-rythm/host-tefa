<?php

namespace App\Services;

use App\Jobs\ProvisionServiceJob;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Plan;
use App\Models\Service;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class BillingService
{
    public function createOrder(User $user, Plan $plan, string $label, int $cycleMonths): Invoice
    {
        return DB::transaction(function () use ($user, $plan, $label, $cycleMonths) {
            $order = Order::create([
                'user_id' => $user->id,
                'plan_id' => $plan->id,
                'cycle_months' => $cycleMonths,
                'label' => $label,
            ]);

            return $this->newInvoice($order, null, $plan->priceFor($user) * $cycleMonths);
        });
    }

    public function createRenewalInvoice(Service $service): Invoice
    {
        $order = $service->order;
        $amount = $service->plan->priceFor($service->user) * $order->cycle_months;

        return $this->newInvoice($order, $service, $amount);
    }

    private function newInvoice(Order $order, ?Service $service, int $amount): Invoice
    {
        $invoice = Invoice::create([
            'user_id'    => $order->user_id,
            'order_id'   => $order->id,
            'service_id' => $service?->id,
            'amount'     => $amount,
            'status'     => 'unpaid',
            'due_at'     => now()->addDays(config('tefa.invoice_due_days')),
        ]);

        $invoice->update([
            'number' => 'INV-' . now()->format('Ymd') . '-' . str_pad((string) $invoice->id, 5, '0', STR_PAD_LEFT),
        ]);

        return $invoice;
    }

    /** Dipanggil admin saat pembayaran dikonfirmasi. */
    public function markPaid(Invoice $invoice): void
    {
        if ($invoice->status === 'paid') {
            return;
        }

        $service = null;
        $isNew = false;

        DB::transaction(function () use ($invoice, &$service, &$isNew) {
            $order = $invoice->order;

            $invoice->update([
                'status'  => 'paid',
                'paid_at' => now(),
            ]);

            // Check if a service already exists for this order (Perpanjangan vs Order baru)
            $existingService = Service::where('order_id', $order->id)->first();

            if ($existingService) {
                // Perpanjangan
                $service = $existingService;
                $base = $service->expires_at && $service->expires_at->isFuture() ? $service->expires_at : now();
                $service->update(['expires_at' => $base->copy()->addMonths($order->cycle_months)]);
            } else {
                // Order baru
                $isNew = true;
                $order->update(['status' => 'active']);
                $service = Service::create([
                    'user_id'    => $order->user_id,
                    'plan_id'    => $order->plan_id,
                    'order_id'   => $order->id,
                    'type'       => $order->plan->type,
                    'label'      => $order->label,
                    'expires_at' => now()->addMonths($order->cycle_months),
                ]);
            }
        });

        if ($isNew) {
            ProvisionServiceJob::dispatch($service->id, 'provision');
        } elseif ($service && $service->status === 'suspended') {
            ProvisionServiceJob::dispatch($service->id, 'unsuspend');
        }
    }
}