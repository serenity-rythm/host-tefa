<x-app-layout>
    <div class="mx-auto w-full max-w-7xl">
        <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-heading font-bold text-[#142559]">Kelola Paket</h1>
                <p class="mt-1 text-sm text-slate-600">Tambah dan atur paket Hosting serta VPS yang tersedia untuk pelanggan.</p>
            </div>
            <a href="{{ route('admin.plans.create') }}"
               class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-lg bg-[#223e95] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#142559]">
                <x-icon name="plus" :size="18" />
                Tambah Paket
            </a>
        </div>

        @if ($plans->isEmpty())
            <div class="rounded-2xl border border-slate-200 bg-white px-6 py-16 text-center shadow-sm">
                <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-blue-50 text-[#223e95]">
                    <x-icon name="tag" :size="28" />
                </span>
                <h2 class="mt-4 text-lg font-bold text-[#142559]">Belum ada paket</h2>
                <p class="mt-1 text-sm text-slate-600">Tambahkan paket pertama untuk menampilkannya di katalog pelanggan.</p>
                <a href="{{ route('admin.plans.create') }}"
                   class="mt-5 inline-flex min-h-[44px] items-center rounded-lg bg-[#223e95] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#142559]">
                    Tambah Paket
                </a>
            </div>
        @else
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[980px] border-collapse text-left">
                        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-5 py-3.5 font-semibold">Nama Paket</th>
                                <th class="px-4 py-3.5 font-semibold">Jenis</th>
                                <th class="px-4 py-3.5 font-semibold">Spesifikasi</th>
                                <th class="px-4 py-3.5 font-semibold">Harga</th>
                                <th class="px-4 py-3.5 font-semibold">Status</th>
                                <th class="px-5 py-3.5 text-right font-semibold">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($plans as $plan)
                                <tr class="transition hover:bg-slate-50/80">
                                    <td class="px-5 py-4">
                                        <div class="font-semibold text-slate-900">{{ $plan->name }}</div>
                                        @if ($plan->description)
                                            <div class="mt-1 max-w-xs text-sm text-slate-500">{{ $plan->description }}</div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-4">
                                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $plan->isVps() ? 'bg-blue-100 text-blue-800' : 'bg-orange-100 text-orange-800' }}">
                                            {{ $plan->isVps() ? 'VPS' : 'Hosting' }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-4">
                                        <div class="flex max-w-sm flex-wrap gap-1.5">
                                            @if ($plan->isVps())
                                                <span class="rounded-md bg-slate-100 px-2 py-1 text-xs font-medium text-slate-700">{{ $plan->cpu_cores }} vCPU</span>
                                                <span class="rounded-md bg-slate-100 px-2 py-1 text-xs font-medium text-slate-700">{{ $plan->ram_mb >= 1024 ? rtrim(rtrim(number_format($plan->ram_mb / 1024, 1), '0'), '.').' GB RAM' : $plan->ram_mb.' MB RAM' }}</span>
                                                <span class="rounded-md bg-slate-100 px-2 py-1 text-xs font-medium text-slate-700">{{ $plan->disk_gb }} GB SSD</span>
                                            @else
                                                <span class="rounded-md bg-slate-100 px-2 py-1 text-xs font-medium text-slate-700">{{ $plan->disk_gb }} GB SSD</span>
                                                @if ($plan->websites_count)
                                                    <span class="rounded-md bg-slate-100 px-2 py-1 text-xs font-medium text-slate-700">{{ $plan->websites_count }} Website</span>
                                                @endif
                                                @if ($plan->databases_count)
                                                    <span class="rounded-md bg-slate-100 px-2 py-1 text-xs font-medium text-slate-700">{{ $plan->databases_count }} DB</span>
                                                @endif
                                            @endif
                                            @if ($plan->bandwidth_gb)
                                                <span class="rounded-md bg-slate-100 px-2 py-1 text-xs font-medium text-slate-700">{{ $plan->bandwidth_gb }} GB bandwidth</span>
                                            @endif
                                            @foreach(array_slice($plan->allowed_stacks ?? [], 0, 3) as $slug)
                                                @if(isset(config('stacks.stacks')[$slug]))
                                                    <span class="rounded-md bg-blue-50 px-2 py-1 text-xs font-medium text-[#223e95]">{{ config('stacks.stacks')[$slug]['label'] }}</span>
                                                @endif
                                            @endforeach
                                            @if(count($plan->allowed_stacks ?? []) > 3)
                                                <span class="rounded-md bg-slate-100 px-2 py-1 text-xs font-medium text-slate-600">+{{ count($plan->allowed_stacks) - 3 }} lainnya</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-4 py-4">
                                        <div class="whitespace-nowrap font-semibold text-slate-900">Rp {{ number_format($plan->price_monthly, 0, ',', '.') }}</div>
                                        <div class="mt-0.5 text-xs text-slate-500">/ {{ match ($plan->billing_period) {
                                            'quarterly' => '3 bulan',
                                            'semiannual' => '6 bulan',
                                            'annual' => '12 bulan',
                                            default => 'bulan',
                                        } }}</div>
                                    </td>
                                    <td class="px-4 py-4">
                                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $plan->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                            {{ $plan->is_active ? 'Tampil' : 'Sembunyi' }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4">
                                        <div class="flex justify-end gap-2">
                                            <a href="{{ route('admin.plans.edit', $plan) }}"
                                               class="inline-flex min-h-[40px] items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-semibold text-slate-700 transition hover:border-[#223e95] hover:text-[#223e95]">
                                                <x-icon name="edit" :size="16" />
                                                Edit
                                            </a>
                                            <form method="POST" action="{{ route('admin.plans.destroy', $plan) }}"
                                                  onsubmit="return confirm('Hapus paket {{ addslashes($plan->name) }}?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                        class="inline-flex min-h-[40px] items-center gap-1.5 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-sm font-semibold text-rose-700 transition hover:bg-rose-100">
                                                    <x-icon name="trash" :size="16" />
                                                    Hapus
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
</x-app-layout>
