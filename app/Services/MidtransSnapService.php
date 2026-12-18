<?php

namespace App\Services;

use App\Enums\ProjectStatus;
use App\Models\Order;
use App\Models\Project;
use App\Models\User;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

class MidtransSnapService
{
    /**
     * Create or resume the active Snap checkout for a paid PBL project.
     *
     * @return array{order: Order, token: string}
     */
    public function checkout(Project $project, User $user): array
    {
        abort_unless($user->isUmum() && $project->user_id === $user->id, 403);
        abort_unless($project->plan_id && $project->plan, 422, 'Paket berbayar tidak ditemukan.');
        abort_unless($project->payment_status !== 'lunas', 422, 'Pesanan ini sudah dibayar.');

        $checkout = DB::transaction(function () use ($project, $user): array {
            $lockedProject = Project::query()->whereKey($project->id)->lockForUpdate()->firstOrFail();
            $activeOrder = $lockedProject->paymentOrder()
                ->where('status', 'pending')
                ->where('expires_at', '>', now())
                ->with('payments')
                ->first();

            if ($activeOrder) {
                $payment = $activeOrder->payments->sortByDesc('id')->first();
                if ($payment?->snap_token) {
                    return ['order' => $activeOrder, 'payment' => $payment, 'token' => $payment->snap_token];
                }

                $activeOrder->update(['status' => 'failed']);
                $payment?->update(['status' => 'failed']);
                $activeOrder = null;
                $payment = null;
            }

            if (! $activeOrder) {
                $price = $lockedProject->plan->priceFor($user);
                abort_if($price < 1, 422, 'Harga paket tidak valid untuk pembayaran.');

                $activeOrder = Order::create([
                    'user_id' => $user->id,
                    'plan_id' => $lockedProject->plan_id,
                    'cycle_months' => 1,
                    'label' => $lockedProject->subdomain,
                    'status' => 'pending',
                    'project_id' => $lockedProject->id,
                    'gateway_order_id' => 'TEFA-'.Str::uuid(),
                    'amount' => $price,
                    'expires_at' => now()->addHours(max(1, (int) config('midtrans.expiry_hours', 24))),
                ]);
                $lockedProject->update([
                    'price' => $price,
                    'status' => ProjectStatus::PendingPayment,
                    'payment_status' => 'menunggu_pembayaran',
                ]);
            }

            $payment ??= $activeOrder->payments()->create([
                'user_id' => $user->id,
                'amount' => $activeOrder->amount,
                'status' => 'pending',
            ]);

            return ['order' => $activeOrder, 'payment' => $payment, 'token' => null];
        });

        if ($checkout['token']) {
            return ['order' => $checkout['order'], 'token' => $checkout['token']];
        }

        try {
            $token = $this->requestSnapToken($checkout['order'], $user);
        } catch (\Throwable $exception) {
            DB::transaction(function () use ($checkout, $project): void {
                $order = Order::query()->whereKey($checkout['order']->id)->lockForUpdate()->firstOrFail();
                $order->update(['status' => 'failed']);
                $checkout['payment']->update(['status' => 'failed']);
                $project->update(['payment_status' => 'failed']);
            });

            throw $exception;
        }

        $checkout['payment']->update(['snap_token' => $token]);

        return ['order' => $checkout['order'], 'token' => $token];
    }

    /**
     * @param  array<string, mixed>  $notification
     */
    public function handleNotification(array $notification): void
    {
        $serverKey = (string) config('midtrans.server_key');
        abort_if($serverKey === '', 503, 'Midtrans belum dikonfigurasi.');

        foreach (['order_id', 'status_code', 'gross_amount', 'signature_key', 'transaction_status'] as $field) {
            abort_unless(isset($notification[$field]) && is_scalar($notification[$field]), 422, 'Notifikasi Midtrans tidak lengkap.');
        }

        $expectedSignature = hash('sha512',
            $notification['order_id'].$notification['status_code'].$notification['gross_amount'].$serverKey
        );
        abort_unless(hash_equals($expectedSignature, (string) $notification['signature_key']), 403, 'Signature Midtrans tidak valid.');

        $order = Order::query()->where('gateway_order_id', $notification['order_id'])->first();
        abort_unless($order, 404, 'Pesanan tidak ditemukan.');
        abort_unless($this->amountMatches((int) $order->amount, (string) $notification['gross_amount']), 422, 'Jumlah transaksi tidak sesuai pesanan.');

        DB::transaction(function () use ($order, $notification): void {
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            $transactionStatus = (string) $notification['transaction_status'];
            $orderStatus = match ($transactionStatus) {
                'settlement' => 'paid',
                'capture' => ($notification['fraud_status'] ?? null) === 'accept' ? 'paid' : 'pending',
                'pending' => 'pending',
                'deny', 'cancel' => 'failed',
                'expire' => 'expired',
                default => null,
            };

            $payment = $lockedOrder->payments()->latest('id')->first();
            if (! $payment) {
                $payment = $lockedOrder->payments()->create([
                    'user_id' => $lockedOrder->user_id,
                    'amount' => $lockedOrder->amount,
                    'status' => 'pending',
                ]);
            }

            $transactionId = isset($notification['transaction_id']) && is_scalar($notification['transaction_id'])
                ? (string) $notification['transaction_id']
                : null;
            $paymentStatus = $lockedOrder->status !== 'pending' && $orderStatus !== 'paid'
                ? $payment->status
                : ($orderStatus ?? $payment->status);
            $payment->update([
                'transaction_id' => $transactionId ?? $payment->transaction_id,
                'payment_type' => isset($notification['payment_type']) ? (string) $notification['payment_type'] : $payment->payment_type,
                'status' => $paymentStatus,
                'paid_at' => $orderStatus === 'paid' ? ($payment->paid_at ?? now()) : $payment->paid_at,
            ]);

            if ($orderStatus === null || ($lockedOrder->status !== 'pending' && $orderStatus !== 'paid')) {
                return;
            }

            $lockedOrder->update(['status' => $orderStatus]);
            $project = $lockedOrder->project;

            if (! $project) {
                return;
            }

            if ($orderStatus === 'paid') {
                $project->update([
                    'payment_status' => 'lunas',
                    'paid_at' => $project->paid_at ?? now(),
                    'status' => $project->status === ProjectStatus::PendingPayment
                        ? ProjectStatus::PendingApproval
                        : $project->status,
                ]);
                if ($project->wasChanged('payment_status')) {
                    $project->recordLog('payment', 'success', 'Pembayaran Midtrans terverifikasi. Pengajuan dikirim untuk persetujuan admin.', null, $project->user_id);
                }
            } elseif ($orderStatus === 'expired' || $orderStatus === 'failed') {
                $project->update(['payment_status' => $orderStatus]);
            }
        });
    }

    private function requestSnapToken(Order $order, User $user): string
    {
        $serverKey = (string) config('midtrans.server_key');
        if ($serverKey === '') {
            throw new RuntimeException('MIDTRANS_SERVER_KEY belum dikonfigurasi.');
        }
        if ((string) config('midtrans.client_key') === '') {
            throw new RuntimeException('MIDTRANS_CLIENT_KEY belum dikonfigurasi.');
        }

        $itemTotal = (int) $order->amount;
        $payload = [
            'transaction_details' => [
                'order_id' => $order->gateway_order_id,
                'gross_amount' => $itemTotal,
            ],
            'item_details' => [[
                'id' => (string) $order->plan_id,
                'price' => $itemTotal,
                'quantity' => 1,
                'name' => Str::limit($order->plan?->name ?? $order->label, 50, ''),
            ]],
            'customer_details' => [
                'first_name' => $user->name,
                'email' => $user->email,
            ],
            'expiry' => [
                'start_time' => now()->format('Y-m-d H:i:s O'),
                'unit' => 'hour',
                'duration' => max(1, (int) config('midtrans.expiry_hours', 24)),
            ],
        ];

        $enabledMethods = (array) config('midtrans.enabled_methods', []);
        if ($enabledMethods !== []) {
            $payload['enabled_payments'] = $enabledMethods;
        }

        $baseUrl = config('midtrans.is_production')
            ? 'https://app.midtrans.com'
            : 'https://app.sandbox.midtrans.com';

        try {
            $response = Http::withBasicAuth($serverKey, '')
                ->acceptJson()
                ->post($baseUrl.'/snap/v1/transactions', $payload)
                ->throw()
                ->json();
        } catch (RequestException $exception) {
            Log::error('Midtrans Snap token request failed.', [
                'exception_message' => str_replace($serverKey, '[REDACTED]', $exception->getMessage()),
                'response_body' => str_replace($serverKey, '[REDACTED]', $exception->response->body()),
            ]);

            throw new RuntimeException('Midtrans gagal membuat sesi pembayaran. Periksa konfigurasi dan coba lagi.');
        }

        if (! is_array($response) || ! isset($response['token']) || ! is_string($response['token'])) {
            throw new RuntimeException('Midtrans tidak mengembalikan token pembayaran yang valid.');
        }

        return $response['token'];
    }

    private function amountMatches(int $expected, string $received): bool
    {
        if (! preg_match('/^(\d+)(?:\.(\d{1,2}))?$/', $received, $parts)) {
            return false;
        }

        $receivedMinorUnits = ((int) $parts[1] * 100) + (int) str_pad($parts[2] ?? '', 2, '0');

        return $expected * 100 === $receivedMinorUnits;
    }
}
