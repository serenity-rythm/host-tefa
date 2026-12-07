<x-app-layout>
    <x-slot name="header">{{ $plan->exists ? 'Edit plan' : 'Plan baru' }}</x-slot>
    <x-slot name="actions"><a href="{{ route('admin.plans.index') }}" class="tj-btn tj-btn-outline">Kembali</a></x-slot>

    <form method="POST" action="{{ $plan->exists ? route('admin.plans.update', $plan) : route('admin.plans.store') }}" class="tj-card tj-pad" style="max-width:820px">
        @csrf
        @if ($plan->exists) @method('PUT') @endif

        <div class="tj-form-grid two">
            <div class="tj-field">
                <label class="tj-label" for="type">Jenis</label>
                <select id="type" name="type" class="tj-input">
                    <option value="vps" @selected(old('type', $plan->type) === 'vps')>VPS (Proxmox)</option>
                    <option value="shared" @selected(old('type', $plan->type) === 'shared')>Shared hosting (aaPanel)</option>
                </select>
            </div>
            <div class="tj-field">
                <label class="tj-label" for="name">Nama paket</label>
                <input id="name" name="name" class="tj-input" value="{{ old('name', $plan->name) }}" required>
            </div>
            <div class="tj-field full">
                <label class="tj-label" for="description">Deskripsi singkat</label>
                <input id="description" name="description" class="tj-input" value="{{ old('description', $plan->description) }}">
            </div>

            <div class="tj-field js-vps"><label class="tj-label" for="cpu_cores">vCPU</label>
                <input id="cpu_cores" type="number" min="1" name="cpu_cores" class="tj-input" value="{{ old('cpu_cores', $plan->cpu_cores) }}" required></div>
            <div class="tj-field js-vps"><label class="tj-label" for="ram_mb">RAM (MB)</label>
                <input id="ram_mb" type="number" min="128" name="ram_mb" class="tj-input" value="{{ old('ram_mb', $plan->ram_mb) }}" required></div>
            <div class="tj-field"><label class="tj-label" for="disk_gb">Disk (GB)</label>
                <input id="disk_gb" type="number" min="1" name="disk_gb" class="tj-input" value="{{ old('disk_gb', $plan->disk_gb) }}" required></div>
            <div class="tj-field js-vps"><label class="tj-label" for="proxmox_template_id">Template ID Proxmox</label>
                <input id="proxmox_template_id" type="number" name="proxmox_template_id" class="tj-input" value="{{ old('proxmox_template_id', $plan->proxmox_template_id) }}">
                <span class="tj-hint">VMID template cloud-init, contoh 9000.</span></div>
            <div class="tj-field js-shared"><label class="tj-label" for="php_version">Versi PHP</label>
                <input id="php_version" name="php_version" class="tj-input" value="{{ old('php_version', $plan->php_version) }}" required>
                <span class="tj-hint">Format aaPanel, contoh 82 untuk PHP 8.2.</span></div>

            <div class="tj-field"><label class="tj-label" for="price_monthly">Harga per bulan (Rp)</label>
                <input id="price_monthly" type="number" min="0" name="price_monthly" class="tj-input" value="{{ old('price_monthly', $plan->price_monthly) }}" required></div>
            <div class="tj-field"><label class="tj-label" for="internal_price_monthly">Harga internal kampus (Rp)</label>
                <input id="internal_price_monthly" type="number" min="0" name="internal_price_monthly" class="tj-input" value="{{ old('internal_price_monthly', $plan->internal_price_monthly) }}">
                <span class="tj-hint">Kosongkan jika sama dengan harga umum.</span></div>
            <div class="tj-field"><label class="tj-label" for="sort">Urutan tampil</label>
                <input id="sort" type="number" name="sort" class="tj-input" value="{{ old('sort', $plan->sort ?? 0) }}"></div>
            <label class="tj-check"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $plan->is_active))> Tampilkan di katalog</label>
        </div>

        <div class="tj-actions" style="margin-top:1.5rem">
            <button class="tj-btn tj-btn-accent" type="submit">Simpan</button>
            <a href="{{ route('admin.plans.index') }}" class="tj-btn tj-btn-outline">Batal</a>
        </div>
    </form>

    <script>
        (function () {
            var sel = document.getElementById('type');
            function sync() {
                var vps = sel.value === 'vps';
                document.querySelectorAll('.js-vps').forEach(function (e) { e.style.display = vps ? '' : 'none'; });
                document.querySelectorAll('.js-shared').forEach(function (e) { e.style.display = vps ? 'none' : ''; });
            }
            sel.addEventListener('change', sync); sync();
        })();
    </script>
</x-app-layout>
