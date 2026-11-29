@extends('layouts.app')

@section('content')
<h1>Kelola Pengguna</h1>
<p class="meta">Admin bisa mengubah peran (admin / petugas / pasien) dan menonaktifkan/mengaktifkan akun. Akun admin tidak bisa diubah perannya atau dinonaktifkan — termasuk akun Anda sendiri. Akun nonaktif tidak bisa login.</p>
<table>
    <tr><th>Nama</th><th>Email</th><th>Peran</th><th>Status</th><th>Aksi</th></tr>
    @foreach($users as $user)
    <tr>
        <td>{{ $user->name }}</td>
        <td>{{ $user->email }}</td>
        <td>{{ $user->role }}</td>
        <td><span class="badge {{ $user->is_active ? 'aktif' : 'nonaktif' }}">{{ $user->is_active ? 'aktif' : 'nonaktif' }}</span></td>
        <td>
            @if($user->id !== auth()->id() && $user->role !== 'admin')
            <form class="inline" method="POST" action="{{ route('admin.users.changeRole', $user) }}">@csrf
                <select name="role" style="width:auto;display:inline-block">
                    @foreach(['pasien', 'petugas', 'admin'] as $r)
                    <option value="{{ $r }}" @selected($user->role === $r)>{{ $r }}</option>
                    @endforeach
                </select>
                <button type="submit" class="btn kecil ghost">Ubah peran</button>
            </form>
            <form class="inline" method="POST" action="{{ route('admin.users.toggle', $user) }}">@csrf
                <button type="submit" class="btn kecil {{ $user->is_active ? 'warn' : '' }}">{{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
            </form>
            @else <span class="meta">—</span> @endif
        </td>
    </tr>
    @endforeach
</table>
{{ $users->links() }}
@endsection
