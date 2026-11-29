@extends('layouts.app')

@section('content')
<h1>Audit Log</h1>
<p class="meta">Catatan aktivitas (append-only — tidak bisa diubah atau dihapus dari aplikasi).</p>
<table>
    <tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Detail</th></tr>
    @foreach($logs as $log)
    <tr>
        <td>{{ $log->created_at->format('d M Y H:i') }}</td>
        <td>{{ $log->user?->email ?? '—' }}</td>
        <td>{{ $log->aksi }}</td>
        <td>{{ $log->detail }}</td>
    </tr>
    @endforeach
</table>
{{ $logs->links() }}
@endsection
