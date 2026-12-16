<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PlanController extends Controller
{
    private function rules(): array
    {
        return [
            'type' => ['required', 'in:vps,shared'],
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'cpu_cores' => ['required_if:type,vps', 'nullable', 'integer', 'min:1', 'max:64'],
            'ram_mb' => ['required_if:type,vps', 'nullable', 'integer', 'min:128'],
            'disk_gb' => ['required', 'integer', 'min:1', 'max:10240'],
            'bandwidth_gb' => ['nullable', 'integer', 'min:1'],
            'websites_count' => ['required_if:type,shared', 'nullable', 'integer', 'min:1', 'max:1000'],
            'databases_count' => ['required_if:type,shared', 'nullable', 'integer', 'min:1', 'max:1000'],
            'price_monthly' => ['required', 'integer', 'min:1', 'max:100000000'],
            'internal_price_monthly' => ['nullable', 'integer', 'min:0'],
            'proxmox_template_id' => ['nullable', 'integer', 'min:100'],
            'php_version' => ['required_if:type,shared', 'nullable', 'string', 'max:5'],
            'billing_period' => ['required', 'in:monthly,quarterly,semiannual,annual'],
            'internal_note' => ['nullable', 'string', 'max:1000'],
            'sort' => ['nullable', 'integer'],
            'allowed_stacks' => ['required', 'array', 'min:1'],
            'allowed_stacks.*' => ['required', 'string', Rule::in(array_keys((array) config('stacks.stacks', [])))],
            'allowed_php_versions' => ['nullable', 'array'],
            'allowed_php_versions.*' => ['string', Rule::in(array_keys((array) config('stacks.php_versions', [])))],
            'allow_database' => ['nullable', 'boolean'],
            'max_databases' => ['required_if:allow_database,1', 'nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    private function data(Request $request): array
    {
        $data = $request->validate($this->rules());
        $phpStacks = collect(['php', 'laravel'])->intersect($data['allowed_stacks'] ?? []);
        if ($phpStacks->isNotEmpty() && empty($data['allowed_php_versions'])) {
            throw ValidationException::withMessages([
                'allowed_php_versions' => 'Pilih minimal satu versi PHP untuk stack PHP Native atau Laravel.',
            ]);
        }
        $data['is_active'] = $request->boolean('is_active');
        $data['allow_database'] = $request->boolean('allow_database');
        $data['max_databases'] = $data['allow_database'] ? (int) ($data['max_databases'] ?? 0) : 0;
        $data['sort'] = $data['sort'] ?? 0;
        $data['billing_period'] = $data['billing_period'] ?? 'monthly';

        if ($data['type'] === 'shared') {
            $data['cpu_cores'] = 1;
            $data['ram_mb'] = 512;
            $data['proxmox_template_id'] = null;
            $data['php_version'] = $data['php_version'] ?? '82';
        } else {
            $data['websites_count'] = null;
            $data['databases_count'] = null;
            $data['php_version'] = $data['php_version'] ?? '82';
        }

        return $data;
    }

    public function index()
    {
        return view('admin.plans.index', ['plans' => Plan::orderBy('type')->orderBy('sort')->get()]);
    }

    public function create()
    {
        return view('admin.plans.form', ['plan' => new Plan([
            'type' => 'shared',
            'is_active' => true,
            'cpu_cores' => 1,
            'ram_mb' => 512,
            'disk_gb' => 10,
            'websites_count' => 1,
            'databases_count' => 1,
            'billing_period' => 'monthly',
            'php_version' => '82',
            'allowed_stacks' => ['static', 'php', 'laravel'],
            'allowed_php_versions' => ['81', '82', '83'],
            'allow_database' => true,
            'max_databases' => 1,
        ])]);
    }

    public function store(Request $request)
    {
        Plan::create($this->data($request));

        return redirect()->route('admin.plans.index')->with('success', 'Paket berhasil ditambahkan.');
    }

    public function edit(Plan $plan)
    {
        return view('admin.plans.form', ['plan' => $plan]);
    }

    public function update(Request $request, Plan $plan)
    {
        $plan->update($this->data($request));

        return redirect()->route('admin.plans.index')->with('success', 'Paket berhasil diperbarui.');
    }

    public function destroy(Plan $plan)
    {
        if ($plan->orders()->exists()) {
            $plan->update(['is_active' => false]);

            return back()->with('success', 'Paket sudah pernah dipesan, jadi disembunyikan dan tidak dihapus.');
        }

        $plan->delete();

        return back()->with('success', 'Paket berhasil dihapus.');
    }
}
