<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class InvoiceController extends Controller
{
    public function index(Request $request)
    {
        return view('invoices.index', [
            'invoices' => $request->user()->invoices()->with('order.plan')->latest()->paginate(15),
        ]);
    }

    public function show(Request $request, Invoice $invoice)
    {
        abort_unless($invoice->user_id === $request->user()->id, 403);

        return view('invoices.show', ['invoice' => $invoice->load('order.plan')]);
    }

    public function proof(Request $request, Invoice $invoice)
    {
        abort_unless($invoice->user_id === $request->user()->id, 403);
        abort_unless(in_array($invoice->status, ['unpaid', 'pending_verification']), 422);

        $request->validate(['proof' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048']]);

        if ($invoice->proof_path) {
            Storage::disk('public')->delete($invoice->proof_path);
        }

        $invoice->update([
            'proof_path' => $request->file('proof')->store('proofs', 'public'),
            'status' => 'pending_verification',
            'admin_note' => null,
        ]);

        return back()->with('success', 'Bukti pembayaran terkirim, menunggu verifikasi admin.');
    }
}
