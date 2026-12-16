@extends('layouts.app')

@section('title', 'Verifikasi Email - TEFA JOSS PBL Hosting')

@section('content')
@php
    $input = 'w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#223e95] focus:ring-2 focus:ring-[#223e95]/20 focus:outline-none';
@endphp
<div class="max-w-xl mx-auto sm:mt-4 bg-white border border-slate-200 rounded-2xl shadow-md p-5 sm:p-8">
    <div class="flex items-center gap-3 mb-6">
        <img src="{{ asset('images/tefa-joss-icon.png') }}" alt="" class="h-9 w-9 object-contain shrink-0">
        <div>
            <h1 class="font-heading text-xl font-bold text-[#142559]">Verifikasi Email</h1>
            <p class="text-xs text-slate-600">Satu langkah lagi untuk membuat akun mahasiswa.</p>
        </div>
    </div>

    <p class="text-sm text-slate-700 mb-5">
        Masukkan kode 6 digit yang dikirim ke <strong>{{ $email }}</strong>. Kode berlaku selama 10 menit.
    </p>

    <form method="POST" action="{{ route('register.verify.store') }}" class="space-y-4">
        @csrf
        <div>
            <label for="reg-code" class="block text-sm font-medium text-slate-700 mb-1">Kode OTP</label>
            <input type="text" id="reg-code" name="code" inputmode="numeric" autocomplete="one-time-code"
                pattern="[0-9]{6}" minlength="6" maxlength="6" required autofocus class="{{ $input }}">
        </div>
        <button type="submit" class="w-full min-h-[44px] rounded-lg bg-[#223e95] py-2.5 text-sm font-heading font-bold text-white hover:bg-[#142559] transition shadow-sm">
            Verifikasi dan Buat Akun
        </button>
    </form>

    <div class="mt-5 border-t border-slate-200 pt-4 text-center">
        <p class="text-xs text-slate-600 mb-2">Belum menerima email? Anda dapat meminta kode baru setelah 60 detik.</p>
        <form method="POST" action="{{ route('register.verify.resend') }}">
            @csrf
            <button type="submit" class="text-sm text-[#b9440a] font-semibold hover:underline">Kirim ulang kode OTP</button>
        </form>
        <a href="{{ route('register') }}" class="inline-block mt-3 text-xs text-slate-600 hover:underline">Kembali ke formulir pendaftaran</a>
    </div>
</div>
@endsection
