<x-app-layout>
    <x-slot name="header">Pengguna</x-slot>
    <x-slot name="subtitle">Atur tipe pelanggan untuk harga internal kampus.</x-slot>

    <div class="tj-card">
        <div class="tj-table-wrap">
            <table class="tj-table">
                <thead><tr><th>Nama</th><th>Email</th><th>Peran</th><th>Layanan</th><th>Tipe pelanggan</th></tr></thead>
                <tbody>
                    @foreach ($users as $u)
                        <tr>
                            <td data-label="Nama"><div class="tj-cell-title">{{ $u->name }}</div></td>
                            <td data-label="Email">{{ $u->email }}</td>
                            <td data-label="Peran"><span class="tj-badge {{ $u->role === 'admin' ? 'b-blue' : 'b-gray' }}">{{ $u->role === 'admin' ? 'Admin' : 'Pelanggan' }}</span></td>
                            <td data-label="Layanan">{{ $u->services_count }}</td>
                            <td data-label="Tipe pelanggan">
                                <form method="POST" action="{{ route('admin.users.update', $u) }}" class="tj-inline-form">
                                    @csrf @method('PATCH')
                                    <select name="customer_type" class="tj-input tj-input-sm" aria-label="Tipe pelanggan {{ $u->name }}" style="width:auto">
                                        <option value="public" @selected($u->customer_type === 'public')>Publik</option>
                                        <option value="internal" @selected($u->customer_type === 'internal')>Internal kampus</option>
                                    </select>
                                    <button class="tj-btn tj-btn-outline tj-btn-sm">Simpan</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if ($users->hasPages())<div class="tj-pager">{{ $users->links() }}</div>@endif
    </div>
</x-app-layout>
