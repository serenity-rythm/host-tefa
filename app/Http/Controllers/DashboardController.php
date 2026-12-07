<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();

        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        $services = $user->services()->with('plan')->latest()->get();

        return view('dashboard', [
            'services' => $services,
            'invoices' => $user->invoices()->with('order.plan')
                ->whereIn('status', ['unpaid', 'pending_verification'])->latest()->get(),
            'activeCount' => $services->where('status', 'active')->count(),
            'expiring' => $services->filter(fn ($s) => $s->status === 'active'
                && $s->expires_at && $s->expires_at->lte(now()->addDays(14)))->count(),
        ]);
    }
}
