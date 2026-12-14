@if(session('created_accounts'))
    <div class="mb-6 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900" role="status">
        <p class="font-semibold mb-2">Catat password awal sekarang. Password hanya ditampilkan sekali.</p>
        <div class="overflow-x-auto">
            <table class="min-w-full text-xs">
                <thead><tr class="text-left"><th class="pr-4 py-1">Nama</th><th class="pr-4 py-1">Email</th><th class="py-1">Password awal</th></tr></thead>
                <tbody>
                @foreach(session('created_accounts') as $acc)
                    <tr><td class="pr-4 py-1">{{ $acc['name'] }}</td><td class="pr-4 py-1 break-all">{{ $acc['email'] }}</td><td class="py-1 font-mono">{{ $acc['password'] }}</td></tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif
@if(session('import_problems'))
    <div class="mb-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
        <p class="font-semibold mb-1">Dilewati:</p>
        <ul class="list-disc list-inside space-y-0.5">
            @foreach(session('import_problems') as $problem)
                <li class="break-words">{{ $problem }}</li>
            @endforeach
        </ul>
    </div>
@endif
