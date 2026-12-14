@extends('layouts.app')

@section('title', 'Lupa Password - TEFA JOSS')

@section('content')
<div class="max-w-md mx-auto bg-white border border-slate-200 rounded-2xl shadow-md p-5 sm:p-7 sm:mt-4 border-t-4 border-t-[#fe9a05]">
    <div class="flex items-center gap-3 mb-5">
        <img src="{{ asset('images/tefa-joss-icon.png') }}" alt="" class="h-10 w-10 object-contain shrink-0">
        <div>
            <h1 class="font-heading text-xl font-bold text-[#142559]">Lupa Password</h1>
            <p class="text-xs text-slate-600">Kami kirim tautan reset ke email kampus Anda.</p>
        </div>
    </div>

    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf
        <div>
            <label for="fp-email" class="block text-sm font-medium text-slate-700 mb-1">Email Kampus</label>
            <input type="email" id="fp-email" name="email" autocomplete="email" inputmode="email" autocapitalize="none" value="{{ old('email') }}" required autofocus
                class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#223e95] focus:ring-2 focus:ring-[#223e95]/20 focus:outline-none">
        </div>

        <button type="submit" class="w-full min-h-[44px] rounded-lg bg-[#223e95] py-2.5 text-sm font-heading font-bold text-white hover:bg-[#142559] transition">
            Kirim Tautan Reset
        </button>
    </form>

    <p class="mt-5 text-center text-sm text-slate-600">
        <a href="{{ route('login') }}" class="text-[#b9440a] font-semibold hover:underline">Kembali ke halaman masuk</a>
    </p>
</div>
@endsection
