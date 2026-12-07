<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Service;
use App\Models\User;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $months = collect(range(5, 0))->map(function ($i) {
            $d = now()->startOfMonth()->subMonths($i);

            return [
                'label' => $d->copy()->locale('id')->translatedFormat('M'),
                'total' => (int) Invoice::where('status', 'paid')
                    ->whereYear('paid_at', $d->year)->whereMonth('paid_at', $d->month)->sum('amount'),
            ];
        });

        return view('admin.dashboard', [
            'customers' => User::where('role', 'customer')->count(),
            'activeServices' => Service::where('status', 'active')->count(),
            'failedServices' => Service::where('status', 'failed')->count(),
            'pendingInvoices' => Invoice::where('status', 'pending_verification')->count(),
            'revenue' => $months->last()['total'],
            'months' => $months,
            'maxMonth' => max(1, $months->max('total')),
            'pending' => Invoice::with('user')->where('status', 'pending_verification')->latest()->take(5)->get(),
            'failed' => Service::with('user')->where('status', 'failed')->latest()->take(5)->get(),
            'expiring' => Service::with('user')->where('status', 'active')
                ->where('expires_at', '<=', now()->addDays(7))->orderBy('expires_at')->take(5)->get(),
        ]);
    }
}
