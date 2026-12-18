@php
    $currentStack = old('stack', isset($project) ? $project->stack->value : 'laravel');
    $currentSource = old('source_type', isset($project) ? $project->source_type : 'zip');
    $currentProjectName = old('project_name', $project->project_name ?? $project->project_title ?? '');
    $isStudent = auth()->user()->isMahasiswa();
    $allowedPhpVersions = $allowedPhpVersions ?? (array) config('stacks.student_defaults.allowed_php_versions', []);
    $allowDatabase = $allowDatabase ?? (bool) config('stacks.student_defaults.allow_database', true);
@endphp

@if($isStudent)
<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
    <div>
        <label for="f-group-name" class="block text-sm font-medium text-slate-700 mb-1">Identitas Kelompok *</label>
        <input type="text" name="group_name" id="f-group-name" autocomplete="off"
            value="{{ old('group_name', $project->group_name ?? ($defaultGroup ?? '')) }}"
            placeholder="Contoh: Kelompok 3 - TI 3B" required
            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
    </div>

    <div>
        <label for="f-team-members" class="block text-sm font-medium text-slate-700 mb-1">Anggota Kelompok *</label>
        <input type="text" name="team_members" id="f-team-members" autocomplete="off"
            value="{{ old('team_members', $project->team_members ?? '') }}"
            placeholder="Budi (230101), Siti (230102)" required
            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
    </div>
</div>
@endif

<div>
    <label for="f-project-name" class="block text-sm font-medium text-slate-700 mb-1">{{ $isStudent ? 'Judul Proyek PBL' : 'Nama Proyek' }} *</label>
    <input type="text" name="project_name" id="f-project-name" autocomplete="off"
        value="{{ $currentProjectName }}"
        placeholder="{{ $isStudent ? 'Sistem Informasi Manajemen Ruang Lab' : 'Contoh: Website Portofolio' }}" required
        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
</div>

<div>
    <label for="f-description" class="block text-sm font-medium text-slate-700 mb-1">Deskripsi Singkat Proyek</label>
    <textarea name="description" id="f-description" rows="2"
        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('description', $project->description ?? '') }}</textarea>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
    <div>
        <label for="f-subdomain" class="block text-sm font-medium text-slate-700 mb-1">Nama Subdomain *</label>
        <div class="flex rounded-lg border border-slate-300 overflow-hidden">
            <input type="text" name="subdomain" id="f-subdomain" autocapitalize="none" autocorrect="off" spellcheck="false" inputmode="url"
                value="{{ old('subdomain', $project->subdomain ?? '') }}"
                placeholder="kel3-simlab" required
                class="flex-1 min-w-0 px-3 py-2 text-sm focus:outline-none">
            <span class="bg-slate-100 px-3 py-2 text-sm text-slate-600 border-l border-slate-300 flex items-center shrink-0 max-w-[45%] break-all">
                .{{ $baseDomain }}
            </span>
        </div>
        <p class="mt-1 text-xs text-slate-600">Huruf kecil, angka, dan tanda hubung (-), 3–40 karakter.</p>
    </div>

    <div>
        <label for="stack-select" class="block text-sm font-medium text-slate-700 mb-1">Pilihan Stack *</label>
        <select name="stack" id="stack-select" required
            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
            @foreach($stacks as $slug)
                @if(isset(config('stacks.stacks')[$slug]))
                <option value="{{ $slug }}" @selected($currentStack === $slug)>
                    {{ config('stacks.stacks')[$slug]['label'] }}
                </option>
                @endif
            @endforeach
        </select>
    </div>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
    <div id="php-version-wrap">
        <label for="f-php" class="block text-sm font-medium text-slate-700 mb-1">Versi PHP</label>
        <select name="php_version" id="f-php" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
            @foreach($allowedPhpVersions as $ver)
                @if(isset(config('stacks.php_versions')[$ver]))
                @php($label = config('stacks.php_versions')[$ver])
                <option value="{{ $ver }}" @selected(old('php_version', $project->php_version ?? '83') === $ver)>{{ $label }}</option>
                @endif
            @endforeach
        </select>
    </div>

    <div id="start-command-wrap">
        <label for="f-start" class="block text-sm font-medium text-slate-700 mb-1">Start Command (Khusus Node.js / Python)</label>
        <input type="text" name="start_command" id="f-start" autocapitalize="none" autocorrect="off" spellcheck="false"
            value="{{ old('start_command', $project->start_command ?? '') }}"
            placeholder="npm start atau gunicorn -w 2 -b 127.0.0.1:$PORT app:app"
            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
    </div>
</div>

<div id="database-option-wrap" class="rounded-lg border border-slate-200 bg-slate-50 p-3">
    <label class="flex items-start gap-2 text-sm font-medium text-slate-700 cursor-pointer min-h-[44px] py-1">
        <input type="hidden" name="needs_database" value="0">
        <input type="checkbox" name="needs_database" value="1"
            {{ $allowDatabase ? '' : 'disabled' }}
            @checked((bool) old('needs_database', $project->needs_database ?? false))
            class="rounded border-slate-300 mt-0.5">
        Butuh Database MySQL? (Database dan user khusus dibuatkan otomatis oleh admin setelah disetujui)
    </label>
</div>

<div class="space-y-3 border-t border-slate-200 pt-4">
    <span id="source-label" class="block text-sm font-medium text-slate-700">Sumber Kode *</span>
    <div class="flex flex-col sm:flex-row gap-1 sm:gap-6 text-sm" role="radiogroup" aria-labelledby="source-label">
        <label class="flex items-center gap-2 cursor-pointer min-h-[44px]">
            <input type="radio" name="source_type" value="zip" @checked($currentSource === 'zip') class="source-radio">
            Upload File .zip
        </label>
        <label class="flex items-center gap-2 cursor-pointer min-h-[44px]">
            <input type="radio" name="source_type" value="git" @checked($currentSource === 'git') class="source-radio">
            URL Repository Git
        </label>
    </div>

    <div id="zip-source-box" class="space-y-1">
        <input type="file" name="zip_file" accept=".zip" aria-label="File proyek (.zip)"
            class="w-full text-sm text-slate-600 file:mr-4 file:py-2.5 file:px-4 file:rounded-lg file:border-0 file:bg-[#223e95]/10 file:text-[#223e95] file:font-semibold hover:file:bg-[#223e95]/20">
        <p class="text-xs text-slate-600">Maksimal {{ round(config('hosting.max_zip_size_kb', 51200) / 1024) }} MB.</p>
        @if(isset($project) && $project->zip_path)
            <p class="text-xs text-emerald-800">File .zip tersimpan sebelumnya. Biarkan kosong jika tidak ingin mengganti.</p>
        @endif
    </div>

    <div id="git-source-box" class="grid grid-cols-1 md:grid-cols-3 gap-3">
        <div class="md:col-span-2">
            <input type="text" name="git_url" aria-label="URL repository Git" inputmode="url" autocapitalize="none" autocorrect="off" spellcheck="false"
                value="{{ old('git_url', $project->git_url ?? '') }}"
                placeholder="https://github.com/kelompok/proyek-pbl.git"
                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <input type="text" name="git_branch" aria-label="Branch Git" autocapitalize="none" autocorrect="off" spellcheck="false"
                value="{{ old('git_branch', $project->git_branch ?? 'main') }}"
                placeholder="main"
                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
    </div>
</div>

<script>
    (function () {
        const stackSelect = document.getElementById('stack-select');
        const phpWrap = document.getElementById('php-version-wrap');
        const cmdWrap = document.getElementById('start-command-wrap');
        const zipBox = document.getElementById('zip-source-box');
        const gitBox = document.getElementById('git-source-box');
        const radios = document.querySelectorAll('.source-radio');

        function syncStack() {
            const val = stackSelect.value;
            const phpStacks = @json(array_keys(array_filter(config('stacks.stacks', []), fn ($stack) => $stack['requires_php_version'])));
            const portStacks = @json(array_keys(array_filter(config('stacks.stacks', []), fn ($stack) => $stack['requires_port'] ?? false)));
            phpWrap.style.display = phpStacks.includes(val) ? 'block' : 'none';
            cmdWrap.style.display = portStacks.includes(val) ? 'block' : 'none';
        }

        function syncSource() {
            const selected = document.querySelector('.source-radio:checked')?.value || 'zip';
            zipBox.style.display = selected === 'zip' ? 'block' : 'none';
            gitBox.style.display = selected === 'git' ? 'grid' : 'none';
        }

        stackSelect.addEventListener('change', syncStack);
        radios.forEach(r => r.addEventListener('change', syncSource));
        syncStack();
        syncSource();
    })();
</script>
