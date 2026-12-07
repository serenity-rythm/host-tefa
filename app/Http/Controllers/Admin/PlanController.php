<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use Illuminate\Http\Request;

class PlanController extends Controller
{
    private function rules(): array
    {
        return [
            'type' => ['required', 'in:vps,shared'],
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'cpu_cores' => ['required', 'integer', 'min:1', 'max:64'],
            'ram_mb' => ['required', 'integer', 'min:128'],
            'disk_gb' => ['required', 'integer', 'min:1'],
            'price_monthly' => ['required', 'integer', 'min:0'],
            'internal_price_monthly' => ['nullable', 'integer', 'min:0'],
            'proxmox_template_id' => ['nullable', 'integer', 'min:100'],
            'php_version' => ['required', 'string', 'max:5'],
            'sort' => ['nullable', 'integer'],
        ];
    }

    private function data(Request $request): array
    {
        $data = $request->validate($this->rules());
        $data['is_active'] = $request->boolean('is_active');
        $data['sort'] = $data['sort'] ?? 0;

        return $data;
    }

    public function index()
    {
        return view('admin.plans.index', ['plans' => Plan::orderBy('type')->orderBy('sort')->get()]);
    }

    public function create()
    {
        return view('admin.plans.form', ['plan' => new Plan(['type' => 'vps', 'is_active' => true, 'cpu_cores' => 1, 'ram_mb' => 1024, 'disk_gb' => 10, 'php_version' => '82'])]);
    }

    public function store(Request $request)
    {
        Plan::create($this->data($request));

        return redirect()->route('admin.plans.index')->with('success', 'Plan dibuat.');
    }

    public function edit(Plan $plan)
    {
        return view('admin.plans.form', ['plan' => $plan]);
    }

    public function update(Request $request, Plan $plan)
    {
        $plan->update($this->data($request));

        return redirect()->route('admin.plans.index')->with('success', 'Plan diperbarui.');
    }

    public function destroy(Plan $plan)
    {
        if ($plan->orders()->exists()) {
            $plan->update(['is_active' => false]);

            return back()->with('success', 'Plan sudah pernah dipesan, jadi dinonaktifkan (tidak dihapus).');
        }

        $plan->delete();

        return back()->with('success', 'Plan dihapus.');
    }
}
