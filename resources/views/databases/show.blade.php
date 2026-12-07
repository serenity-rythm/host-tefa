<x-app-layout>
    <div class="max-w-6xl mx-auto p-6 space-y-4">
        <a href="{{ route('databases.index') }}" class="text-indigo-600 hover:underline">&larr; Kembali</a>
        <h1 class="text-2xl font-semibold">Database: {{ $database }}</h1>

        <div class="bg-white shadow rounded overflow-x-auto">
            <table class="w-full text-left">
                <thead class="bg-gray-100">
                    <tr>
                        <th class="p-2">Tabel</th>
                        <th class="p-2">Engine</th>
                        <th class="p-2">Perkiraan baris</th>
                        <th class="p-2">Ukuran</th>
                    </tr>
                </thead>
                <tbody>
                @forelse ($tables as $t)
                    <tr class="border-t">
                        <td class="p-2">{{ $t->name }}</td>
                        <td class="p-2">{{ $t->engine }}</td>
                        <td class="p-2">{{ number_format($t->rows_count) }}</td>
                        <td class="p-2">{{ number_format($t->size_bytes / 1024, 1) }} KB</td>
                    </tr>
                @empty
                    <tr><td class="p-4 text-gray-500" colspan="4">Belum ada tabel.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-app-layout>