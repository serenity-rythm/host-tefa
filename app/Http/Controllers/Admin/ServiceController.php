<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\ProvisionServiceJob;
use App\Models\Service;
use App\Services\ProvisioningService;

class ServiceController extends Controller
{
    public function index()
    {
        return view('admin.services.index', [
            'services' => Service::with(['user', 'plan'])->latest()->paginate(20),
        ]);
    }

    public function action(Service $service, string $action, ProvisioningService $p)
    {
        if ($action === 'sync_ip') {
            $p->syncIp($service);

            return back()->with('success', 'IP disinkronkan.');
        }

        if ($action === 'provision') {
            abort_unless(in_array($service->status, ['failed', 'pending']), 422);
        }

        ProvisionServiceJob::dispatch($service->id, $action);

        return back()->with('success', "Aksi '{$action}' dimasukkan ke queue.");
    }
}
