<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Services\BillingService;
use Illuminate\Http\Request;

class ServiceController extends Controller
{
    public function index(Request $request)
    {
        return view('services.index', [
            'services' => $request->user()->services()->with('plan')->latest()->get(),
        ]);
    }

    public function show(Request $request, Service $service)
    {
        abort_unless($service->user_id === $request->user()->id, 403);

        return view('services.show', ['service' => $service->load('plan')]);
    }

    public function renew(Request $request, Service $service, BillingService $billing)
    {
        abort_unless($service->user_id === $request->user()->id, 403);
        abort_unless(in_array($service->status, ['active', 'suspended']), 422);

        $open = $service->invoices()->whereIn('status', ['unpaid', 'pending_verification'])->first();
        $invoice = $open ?? $billing->createRenewalInvoice($service);

        return redirect()->route('invoices.show', $invoice);
    }
}
