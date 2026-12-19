@extends('layouts.app')

@section('title', 'File Manager - '.$project->displayName().' - TEFA JOSS')

@section('content')
<a href="{{ route('projects.show', $project) }}" class="mb-3 inline-flex items-center min-h-[44px] sm:min-h-0 text-sm text-[#223e95] font-medium hover:underline">&larr; Kembali ke detail proyek</a>
<x-page-header title="File Manager" :subtitle="$project->fullDomain()">
    <x-slot:actions>
        <button type="button" id="fm-upload-btn" class="inline-flex items-center justify-center min-h-[44px] px-4 py-2 rounded-xl bg-[#223e95] text-white text-sm font-semibold hover:bg-[#142559] transition">Unggah</button>
        <button type="button" id="fm-newfile-btn" class="inline-flex items-center justify-center min-h-[44px] px-4 py-2 rounded-xl border border-slate-300 bg-white text-sm font-semibold text-slate-700 hover:bg-slate-50">File Baru</button>
        <button type="button" id="fm-newdir-btn" class="inline-flex items-center justify-center min-h-[44px] px-4 py-2 rounded-xl border border-slate-300 bg-white text-sm font-semibold text-slate-700 hover:bg-slate-50">Folder Baru</button>
        <button type="button" id="fm-refresh-btn" class="inline-flex items-center justify-center min-h-[44px] px-4 py-2 rounded-xl border border-slate-300 bg-white text-sm font-semibold text-slate-700 hover:bg-slate-50">Segarkan</button>
    </x-slot:actions>
</x-page-header>

<div class="mb-4 rounded-xl border border-sky-200 bg-sky-50 p-3 text-sm text-sky-900" role="note">
    Anda hanya dapat mengelola file di folder proyek ini. File Manager tidak menyediakan terminal atau akses SSH.
</div>

<div id="fm-status" class="sr-only" role="status" aria-live="polite"></div>
<div id="fm-error" class="hidden mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-rose-800 text-sm" role="alert"></div>

<section class="bg-white border border-slate-200 rounded-2xl overflow-hidden" aria-label="Daftar file">
    <nav id="fm-crumbs" class="flex flex-wrap items-center gap-1 px-4 py-3 border-b border-slate-200 text-sm" aria-label="Lokasi folder"></nav>
    <div id="fm-drop" class="hidden px-4 py-6 text-center text-sm text-[#223e95] bg-sky-50 border-b border-dashed border-[#2ea3f2]">Lepas file di sini untuk mengunggah ke folder ini.</div>
    <ul id="fm-list" class="divide-y divide-slate-100"></ul>
    <p id="fm-empty" class="hidden px-4 py-10 text-center text-sm text-slate-600">Folder ini kosong.</p>
    <p id="fm-loading" class="px-4 py-10 text-center text-sm text-slate-600">Memuat...</p>
    <p id="fm-trunc" class="hidden px-4 py-3 text-xs text-amber-800 bg-amber-50 border-t border-amber-200">Daftar dipotong karena terlalu banyak entri.</p>
</section>

<section id="fm-queue-box" class="hidden mt-4 bg-white border border-slate-200 rounded-2xl p-4" aria-label="Antrean unggah">
    <h2 class="font-heading text-sm font-bold text-[#142559] mb-2">Unggahan</h2>
    <ul id="fm-queue" class="space-y-2 text-sm"></ul>
</section>

<input type="file" id="fm-file-input" class="hidden" multiple>

{{-- Dialog unggah: pilihan ekstrak zip --}}
<dialog id="dlg-upload" class="w-[min(28rem,calc(100vw-2rem))] rounded-2xl p-0 backdrop:bg-slate-900/50">
    <form method="dialog" class="p-5 space-y-4" id="dlg-upload-form">
        <h2 class="font-heading text-lg font-bold text-[#142559]">Unggah file</h2>
        <p class="text-sm text-slate-600">Tujuan: <code id="dlg-upload-dest" class="break-all"></code></p>
        <button type="button" id="dlg-upload-pick" class="w-full min-h-[44px] rounded-xl border border-dashed border-slate-400 text-sm font-semibold text-slate-700 hover:bg-slate-50">Pilih file dari perangkat</button>
        <label class="flex items-start gap-2 text-sm min-h-[44px]">
            <input type="checkbox" id="dlg-upload-extract" checked class="mt-0.5">
            <span>Ekstrak file <code>.zip</code> setelah diunggah (arsip tidak disimpan)</span>
        </label>
        <p class="text-xs text-slate-600" id="dlg-upload-limits"></p>
        <div class="flex justify-end"><button value="cancel" class="min-h-[44px] px-4 rounded-lg border border-slate-300 text-sm font-semibold text-slate-700">Tutup</button></div>
    </form>
</dialog>

{{-- Dialog nama (file/folder baru, ubah nama) --}}
<dialog id="dlg-name" class="w-[min(26rem,calc(100vw-2rem))] rounded-2xl p-0 backdrop:bg-slate-900/50">
    <form method="dialog" class="p-5 space-y-4" id="dlg-name-form">
        <h2 class="font-heading text-lg font-bold text-[#142559]" id="dlg-name-title"></h2>
        <div>
            <label for="dlg-name-input" class="block text-xs font-medium text-slate-700 mb-1">Nama</label>
            <input type="text" id="dlg-name-input" autocomplete="off" autocapitalize="none" autocorrect="off" spellcheck="false" maxlength="200"
                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <p id="dlg-name-error" class="mt-1 text-xs text-rose-700 hidden"></p>
        </div>
        <div class="flex justify-end gap-2">
            <button value="cancel" class="min-h-[44px] px-4 rounded-lg border border-slate-300 text-sm font-semibold text-slate-700">Batal</button>
            <button value="ok" id="dlg-name-ok" class="min-h-[44px] px-4 rounded-lg bg-[#223e95] text-white text-sm font-semibold hover:bg-[#142559]">Simpan</button>
        </div>
    </form>
</dialog>

{{-- Dialog konfirmasi --}}
<dialog id="dlg-confirm" class="w-[min(26rem,calc(100vw-2rem))] rounded-2xl p-0 backdrop:bg-slate-900/50">
    <form method="dialog" class="p-5 space-y-4">
        <h2 class="font-heading text-lg font-bold text-[#142559]" id="dlg-confirm-title"></h2>
        <p class="text-sm text-slate-700 break-words" id="dlg-confirm-msg"></p>
        <div class="flex justify-end gap-2">
            <button value="cancel" class="min-h-[44px] px-4 rounded-lg border border-slate-300 text-sm font-semibold text-slate-700">Batal</button>
            <button value="ok" id="dlg-confirm-ok" class="min-h-[44px] px-4 rounded-lg bg-rose-600 text-white text-sm font-semibold hover:bg-rose-700">Ya</button>
        </div>
    </form>
</dialog>

{{-- Editor teks/kode --}}
<dialog id="dlg-editor" class="w-[min(64rem,100vw)] h-[100dvh] sm:h-[90vh] max-w-none sm:rounded-2xl p-0 backdrop:bg-slate-900/60">
    <div class="flex h-full flex-col">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-4 py-3 pt-[max(0.75rem,env(safe-area-inset-top))]">
            <div class="min-w-0">
                <h2 class="font-heading text-base font-bold text-[#142559] truncate" id="ed-title"></h2>
                <p class="text-xs text-slate-600 break-all" id="ed-path"></p>
            </div>
            <div class="flex items-center gap-2">
                <span id="ed-dirty" class="hidden rounded-full bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-800">Belum disimpan</span>
                <button type="button" id="ed-save" class="min-h-[44px] px-4 rounded-lg bg-[#223e95] text-white text-sm font-semibold hover:bg-[#142559]">Simpan</button>
                <button type="button" id="ed-close" class="min-h-[44px] px-4 rounded-lg border border-slate-300 text-sm font-semibold text-slate-700">Tutup</button>
            </div>
        </div>
        <p id="ed-error" class="hidden px-4 py-2 text-sm text-rose-800 bg-rose-50 border-b border-rose-200" role="alert"></p>
        <label for="ed-text" class="sr-only">Isi file</label>
        <textarea id="ed-text" spellcheck="false" autocapitalize="none" autocorrect="off" wrap="off"
            class="flex-1 w-full resize-none border-0 p-4 font-mono text-[13px] leading-5 text-slate-900 focus:outline-none"></textarea>
        <p class="border-t border-slate-200 px-4 py-2 text-xs text-slate-600 pb-[max(0.5rem,env(safe-area-inset-bottom))]">Ctrl/Cmd + S untuk menyimpan. Tab menyisipkan 2 spasi.</p>
    </div>
</dialog>

<script>
(function () {
    const EP = @json($endpoints);
    const CSRF = @json(csrf_token());
    const $ = (id) => document.getElementById(id);

    let state = { path: '/', data: null, mtime: null, editPath: null, dirty: false, uploadDir: '/' };

    // ---------- util
    const el = (tag, cls, text) => { const e = document.createElement(tag); if (cls) e.className = cls; if (text != null) e.textContent = text; return e; };
    const fmtSize = (n) => n < 1024 ? n + ' B' : n < 1048576 ? (n / 1024).toFixed(1) + ' KB' : n < 1073741824 ? (n / 1048576).toFixed(1) + ' MB' : (n / 1073741824).toFixed(2) + ' GB';
    const fmtDate = (t) => t ? new Date(t * 1000).toLocaleString('id-ID', { dateStyle: 'medium', timeStyle: 'short' }) : '';
    const announce = (m) => { $('fm-status').textContent = m; };
    const showError = (m) => { const b = $('fm-error'); b.textContent = m || ''; b.classList.toggle('hidden', !m); if (m) b.scrollIntoView({ block: 'nearest' }); };
    const toB64 = (str) => { const b = new TextEncoder().encode(str); let s = ''; for (let i = 0; i < b.length; i += 0x8000) s += String.fromCharCode.apply(null, b.subarray(i, i + 0x8000)); return btoa(s); };

    async function api(method, url, { query, json, form } = {}) {
        const u = new URL(url, location.origin);
        if (query) Object.entries(query).forEach(([k, v]) => u.searchParams.set(k, v));
        const headers = { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF, 'X-Requested-With': 'XMLHttpRequest' };
        let body;
        if (json) { headers['Content-Type'] = 'application/json'; body = JSON.stringify(json); }
        if (form) body = form;
        const res = await fetch(u, { method, headers, body, credentials: 'same-origin' });
        let data = {};
        try { data = await res.json(); } catch (_) { /* bukan JSON */ }
        if (!res.ok || data.ok === false) {
            const first = data.errors ? Object.values(data.errors)[0][0] : null;
            const err = new Error(first || data.message || ('Permintaan gagal (' + res.status + ').'));
            err.status = res.status;
            throw err;
        }
        return data;
    }

    // ---------- dialog helpers
    function askName({ title, value = '', okText = 'Simpan' }) {
        return new Promise((resolve) => {
            const dlg = $('dlg-name'); $('dlg-name-title').textContent = title; $('dlg-name-ok').textContent = okText;
            const input = $('dlg-name-input'); input.value = value; $('dlg-name-error').classList.add('hidden');
            const done = () => { dlg.removeEventListener('close', done); const v = dlg.returnValue === 'ok' ? input.value.trim() : null; resolve(v || null); };
            dlg.addEventListener('close', done); dlg.returnValue = ''; dlg.showModal(); input.focus(); input.select();
        });
    }
    function askConfirm({ title, message, okText = 'Ya' }) {
        return new Promise((resolve) => {
            const dlg = $('dlg-confirm'); $('dlg-confirm-title').textContent = title; $('dlg-confirm-msg').textContent = message; $('dlg-confirm-ok').textContent = okText;
            const done = () => { dlg.removeEventListener('close', done); resolve(dlg.returnValue === 'ok'); };
            dlg.addEventListener('close', done); dlg.returnValue = ''; dlg.showModal();
        });
    }

    // ---------- listing
    async function load(path) {
        showError('');
        $('fm-loading').classList.remove('hidden'); $('fm-list').replaceChildren(); $('fm-empty').classList.add('hidden');
        try {
            const data = await api('GET', EP.list, { query: { path } });
            state.path = data.path; state.data = data; render();
            announce('Folder ' + data.path + ' dimuat.');
        } catch (e) {
            $('fm-loading').classList.add('hidden');
            showError(e.message);
        }
    }

    function render() {
        const d = state.data;
        $('fm-loading').classList.add('hidden');

        const crumbs = $('fm-crumbs'); crumbs.replaceChildren();
        d.breadcrumbs.forEach((c, i) => {
            if (i) crumbs.appendChild(el('span', 'text-slate-400', '/'));
            const last = i === d.breadcrumbs.length - 1;
            const b = el('button', 'px-2 py-1.5 min-h-[36px] rounded-md ' + (last ? 'font-semibold text-slate-900' : 'text-[#223e95] hover:bg-slate-100'), c.name);
            b.type = 'button'; if (last) b.setAttribute('aria-current', 'page'); else b.addEventListener('click', () => load(c.path));
            crumbs.appendChild(b);
        });

        const list = $('fm-list'); list.replaceChildren();
        d.entries.forEach((it) => list.appendChild(row(it)));
        $('fm-empty').classList.toggle('hidden', d.entries.length > 0);
        $('fm-trunc').classList.toggle('hidden', !d.truncated);
    }

    function actionBtn(label, onClick, danger) {
        const b = el('button', 'min-h-[36px] px-2.5 rounded-md text-xs font-semibold ' + (danger ? 'text-rose-700 hover:bg-rose-50' : 'text-[#223e95] hover:bg-slate-100'), label);
        b.type = 'button'; b.addEventListener('click', onClick); return b;
    }

    function row(it) {
        const li = el('li', 'flex flex-col gap-1 px-4 py-2.5 sm:flex-row sm:items-center sm:gap-3');
        const main = el('div', 'flex min-w-0 flex-1 items-center gap-3');
        main.appendChild(el('span', 'shrink-0 w-6 text-center ' + (it.type === 'dir' ? 'text-[#fe9a05]' : 'text-slate-400'), it.type === 'dir' ? '\u25A0' : '\u25A1'));

        const nameWrap = el('div', 'min-w-0');
        let nameEl;
        if (!it.locked && it.type === 'dir') { nameEl = el('button', 'text-left font-medium text-slate-900 hover:underline break-all', it.name); nameEl.type = 'button'; nameEl.addEventListener('click', () => load(it.path)); }
        else if (!it.locked && it.editable) { nameEl = el('button', 'text-left font-medium text-slate-900 hover:underline break-all', it.name); nameEl.type = 'button'; nameEl.addEventListener('click', () => openEditor(it)); }
        else { nameEl = el('span', 'font-medium text-slate-700 break-all', it.name); }
        nameWrap.appendChild(nameEl);
        const meta = el('p', 'text-xs text-slate-600', (it.type === 'dir' ? 'Folder' : fmtSize(it.size)) + ' \u2022 ' + fmtDate(it.mtime) + ' \u2022 ' + it.mode);
        nameWrap.appendChild(meta);
        if (it.locked) nameWrap.appendChild(el('p', 'text-xs text-amber-800', it.reason + ' (hanya dapat dihapus bila namanya valid)'));
        main.appendChild(nameWrap);
        li.appendChild(main);

        if (it.path) {
            const acts = el('div', 'flex flex-wrap items-center gap-0.5 sm:justify-end');
            if (!it.locked && it.editable) acts.appendChild(actionBtn('Edit', () => openEditor(it)));
            if (!it.locked && it.extractable && state.data.capabilities.extract_existing) acts.appendChild(actionBtn('Ekstrak', () => doExtract(it)));
            if (!it.locked) acts.appendChild(actionBtn('Ubah nama', () => doRename(it)));
            acts.appendChild(actionBtn('Hapus', () => doDelete(it), true));
            li.appendChild(acts);
        }
        return li;
    }

    // ---------- actions
    async function run(fn) { showError(''); try { await fn(); } catch (e) { showError(e.message); } }

    async function doCreate(type) {
        const name = await askName({ title: type === 'dir' ? 'Folder baru' : 'File baru', okText: 'Buat' });
        if (!name) return;
        run(async () => { await api('POST', EP.create, { json: { path: state.path, name, type } }); await load(state.path); announce('Dibuat: ' + name); });
    }
    async function doRename(it) {
        const name = await askName({ title: 'Ubah nama', value: it.name });
        if (!name || name === it.name) return;
        run(async () => { await api('POST', EP.rename, { json: { path: it.path, name } }); await load(state.path); });
    }
    async function doDelete(it) {
        const ok = await askConfirm({ title: 'Hapus ' + (it.type === 'dir' ? 'folder' : 'file') + '?', message: '"' + it.name + '" akan dihapus' + (it.type === 'dir' ? ' beserta seluruh isinya' : '') + '. Tindakan ini tidak dapat dibatalkan.', okText: 'Hapus' });
        if (!ok) return;
        run(async () => { await api('DELETE', EP.delete, { json: { path: it.path } }); await load(state.path); });
    }
    async function doExtract(it) {
        const ok = await askConfirm({ title: 'Ekstrak arsip?', message: '"' + it.name + '" akan diekstrak ke folder ini. File dengan nama sama akan ditimpa.', okText: 'Ekstrak' });
        if (!ok) return;
        run(async () => { const r = await api('POST', EP.extract, { json: { path: it.path } }); announce(r.message); await load(state.path); });
    }

    // ---------- editor
    async function openEditor(it) {
        showError('');
        try {
            const f = await api('GET', EP.content, { query: { path: it.path } });
            state.editPath = f.path; state.mtime = f.mtime; state.dirty = false;
            $('ed-title').textContent = f.name; $('ed-path').textContent = f.path; $('ed-text').value = f.content;
            $('ed-error').classList.add('hidden'); setDirty(false);
            $('dlg-editor').showModal(); $('ed-text').focus(); $('ed-text').setSelectionRange(0, 0);
        } catch (e) { showError(e.message); }
    }
    function setDirty(v) { state.dirty = v; $('ed-dirty').classList.toggle('hidden', !v); }
    async function saveEditor() {
        const err = $('ed-error'); err.classList.add('hidden');
        const btn = $('ed-save'); btn.disabled = true;
        try {
            const r = await api('PUT', EP.save, { json: { path: state.editPath, content_b64: toB64($('ed-text').value), mtime: state.mtime } });
            state.mtime = r.mtime; setDirty(false); announce('File disimpan.');
        } catch (e) { err.textContent = e.message; err.classList.remove('hidden'); }
        finally { btn.disabled = false; }
    }
    async function closeEditor() {
        if (state.dirty && !(await askConfirm({ title: 'Tutup tanpa menyimpan?', message: 'Perubahan yang belum disimpan akan hilang.', okText: 'Tutup' }))) return;
        $('dlg-editor').close(); load(state.path);
    }
    $('ed-text').addEventListener('input', () => setDirty(true));
    $('ed-text').addEventListener('keydown', (e) => {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') { e.preventDefault(); saveEditor(); }
        else if (e.key === 'Tab' && !e.shiftKey) { e.preventDefault(); const t = e.target, s = t.selectionStart; t.setRangeText('  ', s, t.selectionEnd, 'end'); setDirty(true); }
    });
    $('ed-save').addEventListener('click', saveEditor);
    $('ed-close').addEventListener('click', closeEditor);
    $('dlg-editor').addEventListener('cancel', (e) => { e.preventDefault(); closeEditor(); });
    window.addEventListener('beforeunload', (e) => { if (state.dirty) { e.preventDefault(); e.returnValue = ''; } });

    // ---------- upload
    const input = $('fm-file-input');
    function openUploadDialog() {
        state.uploadDir = state.path; $('dlg-upload-dest').textContent = state.path;
        const l = state.data.limits;
        $('dlg-upload-limits').textContent = 'Maks. ' + fmtSize(l.max_upload_bytes) + ' per file, ' + l.max_files + ' file sekaligus. Kuota proyek ' + fmtSize(l.quota_bytes) + '.';
        $('dlg-upload').showModal();
    }
    function addQueueItem(file) {
        $('fm-queue-box').classList.remove('hidden');
        const li = el('li', 'rounded-lg border border-slate-200 p-2.5');
        const name = el('div', 'font-medium break-all', file.name);
        const bar = el('div', 'mt-1.5 h-1.5 w-full rounded bg-slate-200 overflow-hidden'); const fill = el('div', 'h-full w-0 bg-[#223e95] transition-all'); bar.appendChild(fill);
        const msg = el('div', 'mt-1 text-xs text-slate-600', 'Menunggu...');
        li.append(name, bar, msg); $('fm-queue').appendChild(li);
        return { set(p, t, tone) { fill.style.width = p + '%'; msg.textContent = t; msg.className = 'mt-1 text-xs ' + (tone === 'err' ? 'text-rose-700' : tone === 'ok' ? 'text-emerald-700' : 'text-slate-600'); } };
    }
    function sendOne(file, dir, extract, overwrite, ui) {
        return new Promise((resolve) => {
            const fd = new FormData(); fd.append('file', file); fd.append('path', dir); fd.append('extract', extract ? '1' : '0'); fd.append('overwrite', overwrite ? '1' : '0');
            const x = new XMLHttpRequest(); x.open('POST', EP.upload);
            x.setRequestHeader('Accept', 'application/json'); x.setRequestHeader('X-CSRF-TOKEN', CSRF); x.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
            x.upload.onprogress = (ev) => { if (ev.lengthComputable) ui.set(Math.round(ev.loaded / ev.total * 100), 'Mengunggah ' + Math.round(ev.loaded / ev.total * 100) + '%'); };
            x.onload = () => { let d = {}; try { d = JSON.parse(x.responseText); } catch (_) {} resolve({ status: x.status, data: d }); };
            x.onerror = () => resolve({ status: 0, data: { message: 'Koneksi terputus.' } });
            ui.set(0, 'Mengunggah...'); x.send(fd);
        });
    }
    async function uploadFiles(files) {
        const l = state.data.limits; const dir = state.uploadDir || state.path;
        const extract = $('dlg-upload-extract').checked;
        const list = Array.from(files);
        if (list.length > l.max_files) { showError('Maksimal ' + l.max_files + ' file sekaligus.'); return; }
        for (const f of list) {
            const ui = addQueueItem(f);
            if (f.size > l.max_upload_bytes) { ui.set(100, 'Melebihi batas ' + fmtSize(l.max_upload_bytes) + '.', 'err'); continue; }
            const isZip = /\.zip$/i.test(f.name);
            let r = await sendOne(f, dir, extract && isZip, false, ui);
            if (r.status === 409 && /sudah ada/i.test(r.data.message || '')) {
                if (await askConfirm({ title: 'Timpa file?', message: '"' + f.name + '" sudah ada di folder ini. Timpa dengan file baru?', okText: 'Timpa' })) r = await sendOne(f, dir, extract && isZip, true, ui);
            }
            const msg = r.data.errors ? Object.values(r.data.errors)[0][0] : r.data.message;
            if (r.status >= 200 && r.status < 300 && r.data.ok) ui.set(100, msg || 'Selesai.', 'ok'); else ui.set(100, msg || ('Gagal (' + r.status + ').'), 'err');
        }
        await load(state.path);
    }
    input.addEventListener('change', () => { if (input.files.length) { const fs = input.files; $('dlg-upload').close(); uploadFiles(fs).finally(() => { input.value = ''; }); } });
    $('dlg-upload-pick').addEventListener('click', () => input.click());

    // seret & lepas
    const drop = $('fm-drop'); let depth = 0;
    window.addEventListener('dragenter', (e) => { if (e.dataTransfer && Array.from(e.dataTransfer.types).includes('Files')) { depth++; drop.classList.remove('hidden'); } });
    window.addEventListener('dragleave', () => { depth = Math.max(0, depth - 1); if (!depth) drop.classList.add('hidden'); });
    window.addEventListener('dragover', (e) => { if (e.dataTransfer && Array.from(e.dataTransfer.types).includes('Files')) e.preventDefault(); });
    window.addEventListener('drop', (e) => {
        if (!e.dataTransfer || !e.dataTransfer.files.length) return;
        e.preventDefault(); depth = 0; drop.classList.add('hidden');
        state.uploadDir = state.path; uploadFiles(e.dataTransfer.files);
    });

    $('fm-upload-btn').addEventListener('click', openUploadDialog);
    $('fm-newfile-btn').addEventListener('click', () => doCreate('file'));
    $('fm-newdir-btn').addEventListener('click', () => doCreate('dir'));
    $('fm-refresh-btn').addEventListener('click', () => load(state.path));

    load('/');
})();
</script>
@endsection
