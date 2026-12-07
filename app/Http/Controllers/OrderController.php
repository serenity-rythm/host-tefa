<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Services\BillingService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function create(Request $request, Plan $plan)
    {
        abort_unless($plan->is_active, 404);

        return view('orders.create', [
            'plan' => $plan,
            'price' => $plan->priceFor($request->user()),
        ]);
    }

    public function store(Request $request, Plan $plan, BillingService $billing)
    {
        abort_unless($plan->is_active, 404);

        $labelRule = $plan->isVps()
            ? ['required', 'regex:/^[a-zA-Z0-9-]{3,40}$/']
            : ['required', 'regex:/^(?!-)([a-z0-9-]+\.)+[a-z]{2,}$/i'];

        $data = $request->validate([
            'cycle_months' => ['required', 'in:1,3,6,12'],
            'label' => [
                ...$labelRule,
                Rule::unique('services', 'label')->where(fn ($q) => $q->where('status', '!=', 'terminated')),
                // cegah dua order pending dengan nama yang sama
                Rule::unique('orders', 'label')->where(fn ($q) => $q->where('status', 'pending')),
            ],
        ], [
            'label.regex' => $plan->isVps()
                ? 'Hostname hanya huruf, angka, dan tanda minus (3-40 karakter).'
                : 'Format domain tidak valid (contoh: situsku.com).',
            'label.unique' => 'Nama ini sudah dipakai.',
        ]);

        $invoice = $billing->createOrder(
            $request->user(),
            $plan,
            strtolower($data['label']),
            (int) $data['cycle_months'],
        );

        return redirect()->route('invoices.show', $invoice)
            ->with('success', 'Pesanan dibuat. Silakan lakukan pembayaran dan unggah bukti transfer.');
    }
}
