<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#142559">
    <title>@yield('title', 'TEFA JOSS — PBL Hosting Panel')</title>
    <link rel="icon" type="image/png" href="{{ asset('images/tefa-joss-icon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Montserrat:wght@600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        tefa: {
                            dark: '#142559',
                            navy: '#223e95',
                            cyan: '#2ea3f2',
                            orange: '#fe9a05',
                            amber: '#ea580c',
                        }
                    },
                    fontFamily: {
                        sans: ['Inter', 'system-ui', 'sans-serif'],
                        heading: ['Montserrat', 'system-ui', 'sans-serif'],
                    }
                }
            }
        }
    </script>
    <style>
        /* Tampilan konsisten di semua perangkat (HP, tablet, laptop). */
        html { -webkit-text-size-adjust: 100%; text-size-adjust: 100%; }
        body {
            min-height: 100vh;
            min-height: 100dvh;
            padding-left: env(safe-area-inset-left);
            padding-right: env(safe-area-inset-right);
            overflow-wrap: break-word;
        }
        :focus-visible { outline: 2px solid #2ea3f2; outline-offset: 2px; border-radius: 4px; }
        input[type="checkbox"], input[type="radio"] { width: 1.125rem; height: 1.125rem; accent-color: #223e95; flex-shrink: 0; }

        /* 16px di HP mencegah iOS/Android memperbesar layar otomatis saat form difokuskan. */
        @media (max-width: 639px) {
            input:not([type="checkbox"]):not([type="radio"]):not([type="file"]),
            select, textarea { font-size: 16px !important; }
        }
        /* Target sentuh minimal 44px pada layar sentuh. */
        @media (pointer: coarse) {
            button, [type="submit"], select,
            input:not([type="checkbox"]):not([type="radio"]):not([type="file"]) { min-height: 44px; }
            .touch-target { min-height: 44px; display: inline-flex; align-items: center; }
        }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation-duration: .01ms !important; transition-duration: .01ms !important; scroll-behavior: auto !important; }
        }
    </style>
</head>
<body class="bg-[#f8fafc] text-slate-800 flex flex-col font-sans antialiased">
    <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:z-50 focus:m-2 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:text-[#142559] focus:shadow">
        Lewati ke konten utama
    </a>

    <header class="bg-gradient-to-r from-[#111f4d] via-[#1c347d] to-[#223e95] border-b-2 border-[#fe9a05] sticky top-0 z-30 shadow-md pt-[env(safe-area-inset-top)]">
        <nav class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-3" aria-label="Navigasi utama">
            <div class="flex items-center gap-4 min-w-0">
                <a href="{{ route('home') }}" class="flex items-center gap-3 shrink-0" aria-label="TEFA JOSS - Beranda">
                    <img src="{{ asset('images/tefa-joss-logo-white.png') }}" alt="TEFA JOSS" class="h-8 w-auto object-contain">
                    <span class="hidden lg:inline-block border-l border-white/25 pl-3 text-xs font-heading font-semibold tracking-wider uppercase text-sky-200">
                        PBL Cloud Panel
                    </span>
                </a>

                @auth
                    @php
                        $navBase = 'relative px-3.5 py-2 rounded-lg transition whitespace-nowrap';
                        $navOn = 'bg-white/15 text-white after:absolute after:inset-x-3 after:-bottom-[14px] after:h-0.5 after:rounded-full after:bg-[#fe9a05]';
                        $navOff = 'text-slate-200 hover:bg-white/10 hover:text-white';
                    @endphp
                    <div class="hidden md:flex items-center gap-1 text-sm font-medium ml-2">
                        @if(auth()->user()->isAdmin())
                            <a href="{{ route('admin.projects.index') }}" @if(request()->routeIs('admin.projects.*')) aria-current="page" @endif
                                class="{{ $navBase }} {{ request()->routeIs('admin.projects.*') ? $navOn : $navOff }}">
                                Panel Admin
                            </a>
                            <a href="{{ route('admin.plans.index') }}" @if(request()->routeIs('admin.plans.*')) aria-current="page" @endif
                                class="{{ $navBase }} {{ request()->routeIs('admin.plans.*') ? $navOn : $navOff }}">
                                Paket
                            </a>
                            <a href="{{ route('admin.users.index') }}" @if(request()->routeIs('admin.users.*')) aria-current="page" @endif
                                class="{{ $navBase }} {{ request()->routeIs('admin.users.*') ? $navOn : $navOff }}">
                                Pengguna
                            </a>
                            <span class="mx-2 h-5 w-px bg-white/25" aria-hidden="true"></span>
                        @endif
                        <a href="{{ route('projects.index') }}" @if(request()->routeIs('projects.index', 'projects.show', 'projects.edit')) aria-current="page" @endif
                            class="{{ $navBase }} {{ request()->routeIs('projects.index', 'projects.show', 'projects.edit') ? $navOn : $navOff }}">
                            Proyek Saya
                        </a>
                        @if(auth()->user()->canSubmitHosting() && ! auth()->user()->hasReachedProjectLimit())
                            <a href="{{ route('projects.create') }}" @if(request()->routeIs('projects.create')) aria-current="page" @endif
                                class="{{ $navBase }} inline-flex items-center gap-1.5 {{ request()->routeIs('projects.create') ? $navOn : $navOff }}">
                                <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M10 4a1 1 0 0 1 1 1v4h4a1 1 0 1 1 0 2h-4v4a1 1 0 1 1-2 0v-4H5a1 1 0 1 1 0-2h4V5a1 1 0 0 1 1-1Z"/></svg>
                                Ajukan Hosting
                            </a>
                        @endif
                    </div>
                @endauth
            </div>

            <div class="flex items-center gap-2 text-sm">
                @auth
                    <a href="{{ route('profile.edit') }}"
                        title="Pengaturan Profil"
                        class="hidden md:flex items-center gap-2 text-slate-200 min-w-0 px-2.5 py-1.5 rounded-lg transition {{ request()->routeIs('profile.*') ? 'bg-white/15 text-white' : 'hover:bg-white/10' }}">
                        <span class="font-medium text-white truncate max-w-[10rem]">{{ auth()->user()->name }}</span>
                        <span class="px-2 py-0.5 text-[11px] rounded-md font-heading font-bold uppercase tracking-wide {{ auth()->user()->isAdmin() ? 'bg-[#fe9a05] text-slate-950' : 'bg-white/15 text-sky-100' }}">
                            {{ auth()->user()->roleLabel() }}
                        </span>
                    </a>
                    <form method="POST" action="{{ route('logout') }}" class="hidden md:block">
                        @csrf
                        <button type="submit" class="px-3.5 py-2 rounded-lg border border-white/25 text-white/90 hover:bg-white/10 transition text-xs font-medium">
                            Keluar
                        </button>
                    </form>

                    <button type="button" id="mobile-menu-button"
                        class="md:hidden inline-flex items-center justify-center h-11 w-11 rounded-lg border border-white/25 text-white hover:bg-white/10 transition"
                        aria-controls="mobile-menu" aria-expanded="false" aria-label="Buka menu">
                        <svg id="icon-open" xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                        <svg id="icon-close" xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 hidden" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6L6 18"/></svg>
                    </button>
                @else
                    <a href="{{ route('login') }}" class="text-slate-100 hover:text-white font-medium px-3 py-2">Masuk</a>
                @endauth
            </div>
        </nav>

        @auth
            <div id="mobile-menu" class="hidden md:hidden border-t border-white/15 bg-[#142559]">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 py-3 space-y-1 text-sm font-medium">
                    @if(auth()->user()->isAdmin())
                        <a href="{{ route('admin.projects.index') }}"
                            class="flex items-center min-h-[44px] px-3 rounded-lg {{ request()->routeIs('admin.projects.*') ? 'bg-white/15 text-white border-l-2 border-[#fe9a05]' : 'text-slate-100 hover:bg-white/10' }}">
                            Panel Admin
                        </a>
                        <a href="{{ route('admin.plans.index') }}"
                            class="flex items-center min-h-[44px] px-3 rounded-lg {{ request()->routeIs('admin.plans.*') ? 'bg-white/15 text-white border-l-2 border-[#fe9a05]' : 'text-slate-100 hover:bg-white/10' }}">
                            Paket
                        </a>
                        <a href="{{ route('admin.users.index') }}"
                            class="flex items-center min-h-[44px] px-3 rounded-lg {{ request()->routeIs('admin.users.*') ? 'bg-white/15 text-white border-l-2 border-[#fe9a05]' : 'text-slate-100 hover:bg-white/10' }}">
                            Pengguna
                        </a>
                        <div class="my-2 border-t border-white/15" aria-hidden="true"></div>
                    @endif
                    <a href="{{ route('projects.index') }}"
                        class="flex items-center min-h-[44px] px-3 rounded-lg {{ request()->routeIs('projects.index', 'projects.show', 'projects.edit') ? 'bg-white/15 text-white border-l-2 border-[#fe9a05]' : 'text-slate-100 hover:bg-white/10' }}">
                        Proyek Saya
                    </a>
                    @if(auth()->user()->canSubmitHosting() && ! auth()->user()->hasReachedProjectLimit())
                        <a href="{{ route('projects.create') }}"
                            class="flex items-center min-h-[44px] px-3 rounded-lg {{ request()->routeIs('projects.create') ? 'bg-white/15 text-white border-l-2 border-[#fe9a05]' : 'text-slate-100 hover:bg-white/10' }}">
                            + Ajukan Hosting
                        </a>
                    @endif
                    <a href="{{ route('profile.edit') }}"
                        class="flex items-center min-h-[44px] px-3 rounded-lg {{ request()->routeIs('profile.*') ? 'bg-white/15 text-white border-l-2 border-[#fe9a05]' : 'text-slate-100 hover:bg-white/10' }}">
                        Profil Saya
                    </a>

                    <div class="pt-3 mt-2 border-t border-white/15 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <div class="text-white truncate">{{ auth()->user()->name }}</div>
                            <div class="text-xs text-sky-200 uppercase tracking-wide">{{ auth()->user()->roleLabel() }}</div>
                        </div>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="px-4 h-11 rounded-lg border border-white/25 text-white hover:bg-white/10 text-sm">
                                Keluar
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @endauth
    </header>

    <main id="main" class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 min-w-0">
        @if(session('success'))
            <div role="status" class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-emerald-800 text-sm shadow-sm">
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div role="alert" class="mb-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-rose-800 text-sm shadow-sm">
                {{ session('error') }}
            </div>
        @endif

        @if($errors->any())
            <div role="alert" class="mb-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-rose-800 text-sm shadow-sm">
                <p class="font-semibold mb-1">Periksa kembali isian formulir:</p>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{ $slot ?? '' }}
        @yield('content')
    </main>

    <footer class="border-t border-slate-200 bg-white py-5 text-xs text-slate-600 pb-[max(1.25rem,env(safe-area-inset-bottom))]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-2 text-center sm:text-left">
            <div class="flex items-center gap-2 flex-wrap justify-center sm:justify-start">
                <img src="{{ asset('images/tefa-joss-icon.png') }}" alt="" class="h-5 w-5 object-contain">
                <span class="font-heading font-semibold text-[#223e95]">TEFA JOSS</span>
                <span>&bull; Teaching Factory TRKJ Politeknik Negeri Tanah Laut</span>
            </div>
            @auth
                @if(auth()->user()->isAdmin())
                    <div>
                        Mode: <span class="font-semibold uppercase text-slate-700">{{ config('hosting.driver') }}</span>
                        &bull; Domain: <span class="font-mono text-slate-700">{{ config('hosting.base_domain') }}</span>
                    </div>
                @endif
            @endauth
        </div>
    </footer>

    <script>
        (function () {
            const btn = document.getElementById('mobile-menu-button');
            const menu = document.getElementById('mobile-menu');
            if (!btn || !menu) return;
            const iconOpen = document.getElementById('icon-open');
            const iconClose = document.getElementById('icon-close');

            function setOpen(open) {
                menu.classList.toggle('hidden', !open);
                iconOpen.classList.toggle('hidden', open);
                iconClose.classList.toggle('hidden', !open);
                btn.setAttribute('aria-expanded', String(open));
                btn.setAttribute('aria-label', open ? 'Tutup menu' : 'Buka menu');
            }

            btn.addEventListener('click', () => setOpen(menu.classList.contains('hidden')));
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && !menu.classList.contains('hidden')) { setOpen(false); btn.focus(); }
            });
            window.matchMedia('(min-width: 768px)').addEventListener('change', (e) => { if (e.matches) setOpen(false); });
        })();
    </script>
</body>
</html>
