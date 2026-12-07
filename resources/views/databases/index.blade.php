<x-app-layout>
    <div class="max-w-6xl mx-auto p-6 space-y-6">

        @if (session('ok'))
            <div class="p-3 bg-green-100 text-green-800 rounded">{{ session('ok') }}</div>
        @endif
        @if ($errors->any())
            <div class="p-3 bg-red-100 text-red-800 rounded">{{ $errors->first() }}</div>
        @endif

        {{-- Statistik server --}}
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div class="p-4 bg-white shadow rounded">
                <div class="text-sm text-gray-500">Versi</div>
                <div class="font-semibold">{{ $status['version'] }}</div>
            </div>
            <div class="p-4 bg-white shadow rounded">
                <div class="text-sm text-gray-500">Uptime</div>
                <div class="font-semibold">{{ gmdate('H:i:s', (int) $status['Uptime']) }}</div>
            </div>
            <div class="p-4 bg-white shadow rounded">
                <div class="text-sm text-gray-500">Koneksi aktif</div>
                <div class="font-semibold">{{ $status['Threads_connected'] }}</div>
            </div>
            <div class="p-4 bg-white shadow rounded">
                <div class="text-sm text-gray-500">Slow queries</div>
                <div class="font-semibold">{{ $status['Slow_queries'] }}</div>
            </div>
        </div>

        {{-- Form tambah database --}}
        <form method="POST" action="{{ route('databases.store') }}"
              class="bg-white shadow rounded p-4 grid md:grid-cols-4 gap-3">
            @csrf
            <input name="name" placeholder="Nama database" class="border rounded p-2" required>
            <input name="user" placeholder="Username" class="border rounded p-2" required>
            <input name="password" type="password" placeholder="Password (min 10)" class="border rounded p-2" required>
            <button class="bg-indigo-600 text-white rounded p-2">Tambah</button>
        </form>

        {{-- Daftar database --}}
        <div class="bg-white shadow rounded overflow-x-auto">
            <table class="w-full text-left">
                <thead class="bg-gray-100">
                    <tr>
                        <th class="p-2">Nama</th>
                        <th class="p-2">Tabel</th>
                        <th class="p-2">Ukuran</th>
                        <th class="p-2">Collation</th>
                        <th class="p-2">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                @foreach ($databases as $db)
                    <tr class="border-t">
                        <td class="p-2">
                            <a class="text-indigo-600 hover:underline" href="{{ route('databases.show', $db->name) }}">{{ $db->name }}</a>
                        </td>
                        <td class="p-2">{{ $db->tables_count }}</td>
                        <td class="p-2">{{ number_format($db->size_bytes / 1048576, 2) }} MB</td>
                        <td class="p-2">{{ $db->collation }}</td>
                        <td class="p-2">
                            <form method="POST" action="{{ route('databases.destroy', $db->name) }}"
                                  onsubmit="return confirm('Hapus database {{ $db->name }}? Tidak bisa dibatalkan.')">
                                @csrf
                                @method('DELETE')
                                <input type="hidden" name="confirm" value="{{ $db->name }}">
                                <button class="text-red-600 hover:underline">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
</x-app-layout>