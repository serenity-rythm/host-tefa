{{--
    Komponen UI dari dqnamo.com/lab, ditulis ulang tanpa React (CSS + JS biasa):
      1. Hold to Confirm  -> tombol dengan atribut  data-hold-confirm
      2. Magnetic Drop Zone -> otomatis untuk <input type="file"> (atau data-dropzone)
      3. Scroll Fade List -> elemen dengan atribut  data-scroll-fade
--}}
<style>
    /* ---------- Hold to Confirm ---------- */
    [data-hold-confirm] {
        position: relative; overflow: hidden; user-select: none; -webkit-user-select: none;
        -webkit-touch-callout: none; touch-action: manipulation;
        transition: transform 150ms cubic-bezier(.23, 1, .32, 1);
    }
    [data-hold-confirm]:active:not(:disabled) { transform: scale(.98); }
    [data-hold-confirm] .hold-label { position: relative; display: inline-flex; align-items: center; justify-content: center; gap: .4rem; }
    [data-hold-confirm] .hold-fill {
        position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; gap: .4rem;
        background: var(--hold-bg, #e11d48); color: #fff; pointer-events: none;
        clip-path: inset(0 100% 0 0);
        transition: clip-path 180ms cubic-bezier(.23, 1, .32, 1);
    }
    [data-hold-confirm][data-hold-state="holding"] .hold-fill {
        clip-path: inset(0 0 0 0);
        transition: clip-path var(--hold-duration, 1400ms) linear;
    }
    [data-hold-confirm][data-hold-state="done"] .hold-fill { clip-path: inset(0 0 0 0); transition: none; }
    #hold-toast {
        position: fixed; left: 50%; bottom: max(1.25rem, env(safe-area-inset-bottom)); z-index: 60;
        transform: translate(-50%, 8px); opacity: 0; pointer-events: none;
        background: #142559; color: #fff; font-size: .8125rem; font-weight: 500;
        padding: .6rem .9rem; border-radius: .6rem; box-shadow: 0 8px 24px rgb(15 23 42 / .25);
        transition: opacity 180ms, transform 180ms cubic-bezier(.23, 1, .32, 1);
    }
    #hold-toast.show { opacity: 1; transform: translate(-50%, 0); }

    /* ---------- Magnetic Drop Zone ---------- */
    .mdz { position: relative; isolation: isolate; border: 2px dashed #cbd5e1; border-radius: .875rem; background: #f8fafc;
        padding: 1.25rem 1rem; text-align: center; transition: border-color 150ms, background-color 150ms, box-shadow 150ms;
        will-change: transform; }
    .mdz-glow { position: absolute; z-index: -1; left: 50%; top: 50%; width: 9rem; height: 9rem; margin: -4.5rem 0 0 -4.5rem;
        border-radius: 9999px; background: #2ea3f2; filter: blur(36px); opacity: 0; pointer-events: none; transition: opacity 200ms; }
    .mdz[data-state="near"] { border-color: #2ea3f2; background: #f0f9ff; }
    .mdz[data-state="over"] { border-color: #223e95; border-style: solid; background: #eff6ff; box-shadow: 0 8px 24px rgb(34 62 149 / .15); }
    .mdz[data-state="near"] .mdz-glow { opacity: .18; }
    .mdz[data-state="over"] .mdz-glow { opacity: .3; }
    .mdz[data-has-file="true"] { border-style: solid; border-color: #34d399; background: #ecfdf5; }
    .mdz-btn { display: inline-flex; flex-direction: column; align-items: center; gap: .15rem; width: 100%; min-height: 44px; border-radius: .5rem; }
    .mdz-title { font-size: .875rem; font-weight: 600; color: #142559; }
    .mdz-sub { font-size: .75rem; color: #475569; }
    .mdz-file { display: flex; align-items: center; gap: .75rem; text-align: left; }
    .mdz-file-name { font-size: .875rem; font-weight: 600; color: #065f46; word-break: break-all; }
    .mdz-error { margin-top: .5rem; font-size: .75rem; color: #be123c; }
    .mdz-act { min-height: 36px; padding: 0 .75rem; border-radius: .5rem; border: 1px solid #cbd5e1; background: #fff; font-size: .75rem; font-weight: 600; color: #334155; }
    .mdz-act:hover { background: #f1f5f9; }

    /* ---------- Scroll Fade List ---------- */
    .sf-frame { position: relative; overflow: hidden; border-radius: .75rem; --top-fade-height: 0px; --bottom-fade-height: 0px; --sf-bg: #fff; }
    .sf-frame::before, .sf-frame::after { content: ""; position: absolute; left: 0; right: 10px; z-index: 1; pointer-events: none; }
    .sf-frame::before { top: 0; height: var(--top-fade-height); background: linear-gradient(to bottom, var(--sf-bg), transparent); }
    .sf-frame::after { bottom: 0; height: var(--bottom-fade-height); background: linear-gradient(to top, var(--sf-bg), transparent); }
    .sf-scroll { overflow-y: auto; overscroll-behavior: contain; scrollbar-gutter: stable; }

    @media (prefers-reduced-motion: reduce) {
        .mdz, .mdz-glow, #hold-toast { transition: none !important; }
    }
</style>

<div id="hold-toast" role="status" aria-live="polite"></div>

<script>
(function () {
    const ease = 'cubic-bezier(.23,1,.32,1)';
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    /* ===== 1. Hold to Confirm ===== */
    const toast = document.getElementById('hold-toast');
    let toastTimer;
    function showToast(msg) {
        toast.textContent = msg; toast.classList.add('show');
        clearTimeout(toastTimer); toastTimer = setTimeout(() => toast.classList.remove('show'), 1800);
    }

    function setupHold(btn) {
        const duration = parseInt(btn.dataset.holdDuration || '1400', 10);
        const bg = btn.dataset.holdColor;
        btn.style.setProperty('--hold-duration', duration + 'ms');
        if (bg) btn.style.setProperty('--hold-bg', bg);
        btn.dataset.holdState = 'idle';
        btn.setAttribute('aria-description', 'Tahan tombol ini sampai penuh untuk mengonfirmasi');
        btn.title = btn.title || 'Tahan untuk mengonfirmasi';

        const html = btn.innerHTML;
        btn.innerHTML = '<span class="hold-label">' + html + '</span><span class="hold-fill" aria-hidden="true">' + html + '</span>';

        let timer = null, pointerId = null, startedAt = 0;

        function start(mode) {
            if (btn.disabled || btn.dataset.holdState !== 'idle') return;
            btn.dataset.holdState = 'holding'; startedAt = Date.now();
            btn.setAttribute('aria-busy', 'true');
            timer = setTimeout(complete, duration);
        }
        function cancel() {
            if (btn.dataset.holdState !== 'holding') return;
            clearTimeout(timer); timer = null;
            btn.dataset.holdState = 'idle'; btn.removeAttribute('aria-busy');
            if (Date.now() - startedAt < 350) showToast('Tahan tombol sampai terisi penuh untuk mengonfirmasi.');
        }
        function complete() {
            timer = null; btn.dataset.holdState = 'done'; btn.removeAttribute('aria-busy');
            const ev = new CustomEvent('hold-confirm', { bubbles: true, cancelable: true });
            btn.dispatchEvent(ev);
            if (!ev.defaultPrevented && btn.form && btn.type === 'submit') btn.form.requestSubmit(btn);
            setTimeout(() => { btn.dataset.holdState = 'idle'; }, 1200);
        }

        btn.addEventListener('pointerdown', e => {
            if (e.button !== 0) return;
            pointerId = e.pointerId; try { btn.setPointerCapture(pointerId); } catch (_) {}
            start();
        });
        ['pointerup', 'pointercancel', 'lostpointercapture', 'blur'].forEach(t => btn.addEventListener(t, cancel));
        btn.addEventListener('pointermove', e => {
            const r = btn.getBoundingClientRect(), m = 8;
            if (e.clientX < r.left - m || e.clientX > r.right + m || e.clientY < r.top - m || e.clientY > r.bottom + m) cancel();
        });
        btn.addEventListener('keydown', e => {
            if ((e.key === 'Enter' || e.key === ' ') && !e.repeat) { e.preventDefault(); start(); }
        });
        btn.addEventListener('keyup', e => {
            if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); cancel(); }
        });
        // Klik biasa tidak boleh mengirim form; hanya tahan penuh yang boleh.
        btn.addEventListener('click', e => { e.preventDefault(); e.stopPropagation(); }, true);
        btn.addEventListener('contextmenu', e => e.preventDefault());
    }
    document.querySelectorAll('[data-hold-confirm]').forEach(setupHold);

    /* ===== 2. Magnetic Drop Zone ===== */
    const MAGNET = 180, MAX_OFFSET = 10;
    const zones = [];

    function fmt(b) {
        if (b < 1024) return b + ' B';
        if (b < 1048576) return (b / 1024).toFixed(1) + ' KB';
        return (b / 1048576).toFixed(1) + ' MB';
    }
    const uploadIcon = '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="#223e95" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 16V4m0 0L7 9m5-5 5 5"/><path d="M4 16v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3"/></svg>';
    const fileIcon = '<svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#059669" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5M12 11v6m0 0-2-2m2 2 2-2"/></svg>';

    function setupZone(input) {
        if (input.dataset.dropzoneReady) return;
        input.dataset.dropzoneReady = '1';
        const accept = (input.getAttribute('accept') || '').split(',').map(s => s.trim().toLowerCase()).filter(Boolean);
        const maxBytes = input.dataset.maxSize ? parseInt(input.dataset.maxSize, 10) : 0;
        const label = input.getAttribute('aria-label') || 'file';

        const zone = document.createElement('div');
        zone.className = 'mdz'; zone.dataset.state = 'idle';
        zone.innerHTML = '<span class="mdz-glow" aria-hidden="true"></span><div class="mdz-body"></div><p class="mdz-error" role="alert" hidden></p>';
        input.parentNode.insertBefore(zone, input);
        // Input asli tetap di DOM supaya form tetap mengirim file; hanya disembunyikan secara visual.
        input.classList.add('sr-only'); input.tabIndex = -1;
        input.setAttribute('aria-hidden', 'true');

        const glow = zone.querySelector('.mdz-glow'), body = zone.querySelector('.mdz-body'), err = zone.querySelector('.mdz-error');

        function render() {
            const f = input.files && input.files[0];
            zone.dataset.hasFile = f ? 'true' : 'false';
            if (!f) {
                const hint = input.dataset.hint || (accept.length ? 'Format: ' + accept.join(', ') : '');
                body.innerHTML = '<button type="button" class="mdz-btn">' + uploadIcon +
                    '<span class="mdz-title">' + ({idle: 'Tarik file ke sini', near: 'Dekatkan lagi', over: 'Lepas untuk menambahkan'}[zone.dataset.state] || 'Tarik file ke sini') + '</span>' +
                    '<span class="mdz-sub">atau klik untuk memilih' + (hint ? ' &middot; ' + hint : '') + '</span></button>';
                body.querySelector('button').onclick = () => input.click();
            } else {
                body.innerHTML = '<div class="mdz-file">' + fileIcon +
                    '<div style="min-width:0;flex:1"><div class="mdz-file-name"></div><div class="mdz-sub">Siap diunggah &middot; ' + fmt(f.size) + '</div></div>' +
                    '<button type="button" class="mdz-act" data-a="replace">Ganti</button><button type="button" class="mdz-act" data-a="remove">Hapus</button></div>';
                body.querySelector('.mdz-file-name').textContent = f.name;
                body.querySelector('[data-a=replace]').onclick = () => input.click();
                body.querySelector('[data-a=remove]').onclick = () => { input.value = ''; err.hidden = true; render(); };
            }
        }
        function setState(s) {
            if (zone.dataset.state === s) return;
            zone.dataset.state = s;
            if (!(input.files && input.files[0])) render();
        }
        function accepts(f) {
            if (!accept.length) return true;
            const n = f.name.toLowerCase();
            return accept.some(a => a.startsWith('.') ? n.endsWith(a) : a.endsWith('/*') ? f.type.startsWith(a.slice(0, -1)) : f.type === a);
        }
        function take(list) {
            const f = list && list[0];
            if (!f) return;
            let msg = '';
            if (!accepts(f)) msg = 'Format file tidak sesuai. Gunakan ' + accept.join(', ') + '.';
            else if (maxBytes && f.size > maxBytes) msg = 'Ukuran file melebihi ' + fmt(maxBytes) + '.';
            if (msg) { err.textContent = msg; err.hidden = false; input.value = ''; render(); return; }
            const dt = new DataTransfer(); dt.items.add(f); input.files = dt.files;
            err.hidden = true; render();
            input.dispatchEvent(new Event('change', { bubbles: true }));
        }

        input.addEventListener('change', () => { err.hidden = true; render(); });
        zone.addEventListener('dragover', e => { e.preventDefault(); setState('over'); });
        zone.addEventListener('dragleave', e => { if (!zone.contains(e.relatedTarget)) setState('near'); });
        zone.addEventListener('drop', e => { e.preventDefault(); reset(); take(e.dataTransfer.files); });

        function reset() { zone.style.transform = ''; zone.dataset.state = 'idle'; if (!(input.files && input.files[0])) render(); }
        zones.push({ zone, glow, setState, reset });
        render();
    }

    document.querySelectorAll('input[type="file"], [data-dropzone]').forEach(el => { if (el.tagName === 'INPUT') setupZone(el); });

    // Magnet: zona tertarik ke arah file yang sedang diseret, sebelum file masuk.
    function isFileDrag(e) { return e.dataTransfer && Array.from(e.dataTransfer.types || []).includes('Files'); }
    window.addEventListener('dragover', e => {
        if (!zones.length || !isFileDrag(e)) return;
        zones.forEach(z => {
            if (!z.zone.offsetParent) return;
            const r = z.zone.getBoundingClientRect();
            const dx = Math.max(r.left - e.clientX, 0, e.clientX - r.right);
            const dy = Math.max(r.top - e.clientY, 0, e.clientY - r.bottom);
            const dist = Math.hypot(dx, dy), p = Math.max(0, 1 - dist / MAGNET);
            if (dist === 0) { z.setState('over'); } else if (p > 0) { z.setState('near'); } else { z.setState('idle'); }
            if (reduce) return;
            if (p > 0) {
                const cx = r.left + r.width / 2, cy = r.top + r.height / 2;
                const ox = Math.max(-1, Math.min(1, (e.clientX - cx) / (r.width / 2 + MAGNET))) * MAX_OFFSET * p;
                const oy = Math.max(-1, Math.min(1, (e.clientY - cy) / (r.height / 2 + MAGNET))) * MAX_OFFSET * p;
                z.zone.style.transition = 'transform 220ms ' + ease + ', border-color 150ms, background-color 150ms, box-shadow 150ms';
                z.zone.style.transform = 'translate(' + ox.toFixed(1) + 'px,' + oy.toFixed(1) + 'px) scale(' + (dist === 0 ? 1.025 : 1.01) + ')';
                z.glow.style.transform = 'translate(' + (ox * 3).toFixed(1) + 'px,' + (oy * 3).toFixed(1) + 'px)';
            } else { z.zone.style.transform = ''; z.glow.style.transform = ''; }
        });
    });
    ['dragend', 'drop'].forEach(t => window.addEventListener(t, () => zones.forEach(z => { z.reset(); z.glow.style.transform = ''; })));
    // Cegah browser membuka file bila dilepas di luar zona.
    window.addEventListener('drop', e => { if (zones.length && isFileDrag(e)) e.preventDefault(); });

    /* ===== 3. Scroll Fade List ===== */
    document.querySelectorAll('[data-scroll-fade]').forEach(el => {
        const max = parseInt(el.dataset.scrollFade, 10) || 56;
        const frame = document.createElement('div');
        frame.className = 'sf-frame';
        if (el.dataset.fadeBg) frame.style.setProperty('--sf-bg', el.dataset.fadeBg);
        el.parentNode.insertBefore(frame, el); frame.appendChild(el);
        el.classList.add('sf-scroll');
        let raf = 0;
        function update() {
            raf = 0;
            const top = el.scrollTop, bottom = el.scrollHeight - el.clientHeight - top;
            frame.style.setProperty('--top-fade-height', Math.max(0, Math.min(max, top)) + 'px');
            frame.style.setProperty('--bottom-fade-height', Math.max(0, Math.min(max, bottom)) + 'px');
        }
        const schedule = () => { if (raf) cancelAnimationFrame(raf); raf = requestAnimationFrame(update); };
        el.addEventListener('scroll', schedule, { passive: true });
        if ('ResizeObserver' in window) { const ro = new ResizeObserver(schedule); ro.observe(el); if (el.firstElementChild) ro.observe(el.firstElementChild); }
        update();
    });
})();
</script>
