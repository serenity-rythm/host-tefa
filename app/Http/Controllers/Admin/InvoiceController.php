<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Services\BillingService;
use Illuminate\Http\Request;

class InvoiceController extends Controller
{
    public function index(Request $request)
    {
        $invoices = Invoice::with(['user', 'order.plan'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.invoices.index', compact('invoices'));
    }

    public function confirm(Invoice $invoice, BillingService $billing)
    {
        $billing->markPaid($invoice);

        return back()->with('success', "Invoice {$invoice->number} dikonfirmasi. Provisioning/perpanjangan diproses di queue.");
    }

    public function reject(Request $request, Invoice $invoice)
    {
        $data = $request->validate(['admin_note' => ['required', 'string', 'max:255']]);

        $invoice->update(['status' => 'unpaid', 'admin_note' => $data['admin_note']]);

        return back()->with('success', 'Bukti pembayaran ditolak, pelanggan diminta unggah ulang.');
    }
}
