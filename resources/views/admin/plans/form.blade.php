<x-app-layout>
    <div class="mx-auto w-full max-w-4xl">
        <div class="mb-6 flex items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-heading font-bold text-[#142559]">{{ $plan->exists ? 'Edit Paket' : 'Tambah Paket' }}</h1>
                <p class="mt-1 text-sm text-slate-600">Lengkapi spesifikasi dan harga paket hosting atau VPS.</p>
            </div>
            <a href="{{ route('admin.plans.index') }}"
               class="inline-flex min-h-[44px] items-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:border-slate-400">
                Kembali
            </a>
        </div>

        <form method="POST"
              action="{{ $plan->exists ? route('admin.plans.update', $plan) : route('admin.plans.store') }}"
              class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            @csrf
            @if ($plan->exists)
                @method('PUT')
            @endif

            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                <div>
                    <label for="name" class="mb-1.5 block text-sm font-semibold text-slate-700">Nama Paket *</label>
                    <input id="name" name="name" type="text" maxlength="100" required
                           value="{{ old('name', $plan->name) }}"
                           class="min-h-[44px] w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#223e95] focus:outline-none focus:ring-2 focus:ring-blue-100">
                    @error('name')<p class="mt-1 text-xs text-rose-700">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="type" class="mb-1.5 block text-sm font-semibold text-slate-700">Jenis *</label>
                    <select id="type" name="type" required
                            class="min-h-[44px] w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-[#223e95] focus:outline-none focus:ring-2 focus:ring-blue-100">
                        <option value="shared" @selected(old('type', $plan->type) === 'shared')>Hosting</option>
                        <option value="vps" @selected(old('type', $plan->type) === 'vps')>VPS</option>
                    </select>
                    @error('type')<p class="mt-1 text-xs text-rose-700">{{ $message }}</p>@enderror
                </div>

                <div class="md:col-span-2">
                    <label for="description" class="mb-1.5 block text-sm font-semibold text-slate-700">Deskripsi</label>
                    <input id="description" name="description" type="text" maxlength="255"
                           value="{{ old('description', $plan->description) }}"
                           class="min-h-[44px] w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#223e95] focus:outline-none focus:ring-2 focus:ring-blue-100">
                    @error('description')<p class="mt-1 text-xs text-rose-700">{{ $message }}</p>@enderror
                </div>

                <div class="js-hosting">
                    <label for="websites_count" class="mb-1.5 block text-sm font-semibold text-slate-700">Jumlah Website *</label>
                    <input id="websites_count" name="websites_count" type="number" min="1" max="1000"
                           value="{{ old('websites_count', $plan->websites_count ?? 1) }}"
                           class="min-h-[44px] w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#223e95] focus:outline-none focus:ring-2 focus:ring-blue-100">
                    @error('websites_count')<p class="mt-1 text-xs text-rose-700">{{ $message }}</p>@enderror
                </div>

                <div class="js-hosting">
                    <label for="databases_count" class="mb-1.5 block text-sm font-semibold text-slate-700">Jumlah Database *</label>
                    <input id="databases_count" name="databases_count" type="number" min="1" max="1000"
                           value="{{ old('databases_count', $plan->databases_count ?? 1) }}"
                           class="min-h-[44px] w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#223e95] focus:outline-none focus:ring-2 focus:ring-blue-100">
                    @error('databases_count')<p class="mt-1 text-xs text-rose-700">{{ $message }}</p>@enderror
                </div>

                <div class="js-vps">
                    <label for="cpu_cores" class="mb-1.5 block text-sm font-semibold text-slate-700">vCPU *</label>
                    <input id="cpu_cores" name="cpu_cores" type="number" min="1" max="64"
                           value="{{ old('cpu_cores', $plan->cpu_cores ?? 1) }}"
                           class="min-h-[44px] w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#223e95] focus:outline-none focus:ring-2 focus:ring-blue-100">
                    @error('cpu_cores')<p class="mt-1 text-xs text-rose-700">{{ $message }}</p>@enderror
                </div>

                <div class="js-vps">
                    <label for="ram_mb" class="mb-1.5 block text-sm font-semibold text-slate-700">RAM (MB) *</label>
                    <input id="ram_mb" name="ram_mb" type="number" min="128"
                           value="{{ old('ram_mb', $plan->ram_mb ?? 1024) }}"
                           class="min-h-[44px] w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#223e95] focus:outline-none focus:ring-2 focus:ring-blue-100">
                    @error('ram_mb')<p class="mt-1 text-xs text-rose-700">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="disk_gb" class="mb-1.5 block text-sm font-semibold text-slate-700">Storage / Disk (GB) *</label>
                    <input id="disk_gb" name="disk_gb" type="number" min="1" max="10240" required
                           value="{{ old('disk_gb', $plan->disk_gb ?? 10) }}"
                           class="min-h-[44px] w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#223e95] focus:outline-none focus:ring-2 focus:ring-blue-100">
                    @error('disk_gb')<p class="mt-1 text-xs text-rose-700">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="bandwidth_gb" class="mb-1.5 block text-sm font-semibold text-slate-700">Bandwidth (GB/bulan)</label>
                    <input id="bandwidth_gb" name="bandwidth_gb" type="number" min="1"
                           value="{{ old('bandwidth_gb', $plan->bandwidth_gb) }}"
                           placeholder="Opsional"
                           class="min-h-[44px] w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#223e95] focus:outline-none focus:ring-2 focus:ring-blue-100">
                    @error('bandwidth_gb')<p class="mt-1 text-xs text-rose-700">{{ $message }}</p>@enderror
                </div>

                <fieldset class="md:col-span-2">
                    <legend class="mb-2 block text-sm font-semibold text-slate-700">Stack yang Didukung *</legend>
                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach(config('stacks.stacks', []) as $slug => $stack)
                            <label class="flex min-h-[44px] items-center gap-2 rounded-lg border border-slate-200 bg-slate-50 px-3 text-sm font-medium text-slate-700">
                                <input type="checkbox" name="allowed_stacks[]" value="{{ $slug }}"
                                    @checked(in_array($slug, old('allowed_stacks', $plan->allowed_stacks ?? ['static']), true))
                                    class="plan-stack-checkbox">
                                {{ $stack['label'] }}
                            </label>
                        @endforeach
                    </div>
                    @error('allowed_stacks')<p class="mt-1 text-xs text-rose-700">{{ $message }}</p>@enderror
                </fieldset>

                <fieldset id="allowed-php-wrap" class="md:col-span-2">
                    <legend class="mb-2 block text-sm font-semibold text-slate-700">Versi PHP yang Tersedia *</legend>
                    <div class="flex flex-wrap gap-2">
                        @foreach(config('stacks.php_versions', []) as $value => $label)
                            <label class="flex min-h-[44px] items-center gap-2 rounded-lg border border-slate-200 bg-slate-50 px-3 text-sm font-medium text-slate-700">
                                <input type="checkbox" name="allowed_php_versions[]" value="{{ $value }}"
                                    @checked(in_array($value, old('allowed_php_versions', $plan->allowed_php_versions ?? []), true))>
                                {{ $label }}
                            </label>
                        @endforeach
                    </div>
                    @error('allowed_php_versions')<p class="mt-1 text-xs text-rose-700">{{ $message }}</p>@enderror
                </fieldset>

                <label class="flex min-h-[44px] items-center gap-2 rounded-lg border border-slate-200 bg-slate-50 px-3 text-sm font-semibold text-slate-700">
                    <input type="checkbox" id="allow_database" name="allow_database" value="1"
                        @checked(old('allow_database', $plan->allow_database ?? false))>
                    Izinkan Database MySQL
                </label>

                <div id="max-databases-wrap">
                    <label for="max_databases" class="mb-1.5 block text-sm font-semibold text-slate-700">Maks. Database *</label>
                    <input id="max_databases" name="max_databases" type="number" min="1" max="100"
                           value="{{ old('max_databases', $plan->max_databases ?? 1) }}"
                           class="min-h-[44px] w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#223e95] focus:outline-none focus:ring-2 focus:ring-blue-100">
                    @error('max_databases')<p class="mt-1 text-xs text-rose-700">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="price_monthly" class="mb-1.5 block text-sm font-semibold text-slate-700">Harga (Rp) *</label>
                    <input id="price_monthly" name="price_monthly" type="number" min="1" max="100000000" required
                           value="{{ old('price_monthly', $plan->price_monthly) }}"
                           class="min-h-[44px] w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#223e95] focus:outline-none focus:ring-2 focus:ring-blue-100">
                    @error('price_monthly')<p class="mt-1 text-xs text-rose-700">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="billing_period" class="mb-1.5 block text-sm font-semibold text-slate-700">Periode Tagihan *</label>
                    <select id="billing_period" name="billing_period" required
                            class="min-h-[44px] w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-[#223e95] focus:outline-none focus:ring-2 focus:ring-blue-100">
                        @foreach (['monthly' => '1 bulan', 'quarterly' => '3 bulan', 'semiannual' => '6 bulan', 'annual' => '12 bulan'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('billing_period', $plan->billing_period ?? 'monthly') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('billing_period')<p class="mt-1 text-xs text-rose-700">{{ $message }}</p>@enderror
                </div>

                <div class="js-hosting">
                    <label for="php_version" class="mb-1.5 block text-sm font-semibold text-slate-700">Versi PHP *</label>
                    <select id="php_version" name="php_version"
                            class="min-h-[44px] w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-[#223e95] focus:outline-none focus:ring-2 focus:ring-blue-100">
                        @foreach(['81' => 'PHP 8.1', '82' => 'PHP 8.2', '83' => 'PHP 8.3', '84' => 'PHP 8.4'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('php_version', $plan->php_version ?? '82') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('php_version')<p class="mt-1 text-xs text-rose-700">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="internal_price_monthly" class="mb-1.5 block text-sm font-semibold text-slate-700">Harga Internal Kampus (Opsional)</label>
                    <input id="internal_price_monthly" name="internal_price_monthly" type="number" min="0"
                           value="{{ old('internal_price_monthly', $plan->internal_price_monthly) }}"
                           class="min-h-[44px] w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#223e95] focus:outline-none focus:ring-2 focus:ring-blue-100">
                    @error('internal_price_monthly')<p class="mt-1 text-xs text-rose-700">{{ $message }}</p>@enderror
                </div>

                <div class="md:col-span-2">
                    <label for="internal_note" class="mb-1.5 block text-sm font-semibold text-slate-700">Catatan Internal Admin</label>
                    <textarea id="internal_note" name="internal_note" rows="3" maxlength="1000"
                              class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#223e95] focus:outline-none focus:ring-2 focus:ring-blue-100"
                              placeholder="Catatan hanya untuk tim admin">{{ old('internal_note', $plan->internal_note) }}</textarea>
                    @error('internal_note')<p class="mt-1 text-xs text-rose-700">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="sort" class="mb-1.5 block text-sm font-semibold text-slate-700">Urutan Tampil</label>
                    <input id="sort" name="sort" type="number" min="0"
                           value="{{ old('sort', $plan->sort ?? 0) }}"
                           class="min-h-[44px] w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#223e95] focus:outline-none focus:ring-2 focus:ring-blue-100">
                    @error('sort')<p class="mt-1 text-xs text-rose-700">{{ $message }}</p>@enderror
                </div>

                <label class="flex min-h-[44px] items-center gap-2 rounded-lg border border-slate-200 bg-slate-50 px-3 text-sm font-semibold text-slate-700">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $plan->is_active))>
                    Tampilkan di katalog
                </label>
            </div>

            <div class="mt-6 flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
                <a href="{{ route('admin.plans.index') }}"
                   class="inline-flex min-h-[44px] items-center justify-center rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    Batal
                </a>
                <button type="submit"
                        class="inline-flex min-h-[44px] items-center justify-center rounded-lg bg-[#223e95] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#142559]">
                    {{ $plan->exists ? 'Simpan Perubahan' : 'Tambah Paket' }}
                </button>
            </div>
        </form>
    </div>

    <script>
        (function () {
            const type = document.getElementById('type');
            const phpWrap = document.getElementById('allowed-php-wrap');
            const allowDatabase = document.getElementById('allow_database');
            const maxDatabasesWrap = document.getElementById('max-databases-wrap');
            const stackBoxes = document.querySelectorAll('.plan-stack-checkbox');
            const sync = () => {
                const isVps = type.value === 'vps';
                document.querySelectorAll('.js-vps').forEach(el => el.style.display = isVps ? '' : 'none');
                document.querySelectorAll('.js-hosting').forEach(el => el.style.display = isVps ? 'none' : '');
            };
            const syncStackOptions = () => {
                const selected = Array.from(stackBoxes).filter(el => el.checked).map(el => el.value);
                phpWrap.style.display = selected.some(slug => ['php', 'laravel'].includes(slug)) ? '' : 'none';
                maxDatabasesWrap.style.display = allowDatabase.checked ? '' : 'none';
            };
            type.addEventListener('change', sync);
            stackBoxes.forEach(el => el.addEventListener('change', syncStackOptions));
            allowDatabase.addEventListener('change', syncStackOptions);
            sync();
            syncStackOptions();
        })();
    </script>
</x-app-layout>
