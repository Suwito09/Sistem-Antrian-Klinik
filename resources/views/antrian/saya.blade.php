@extends('layouts.app')

@section('content')
<h1>Antrian Saya</h1>
<table>
    <tr><th>Nomor</th><th>Poli</th><th>Dokter</th><th>Tanggal</th><th>Status</th><th>Aksi</th></tr>
    @forelse($antrians as $a)
    <tr>
        <td><strong>{{ $a->labelNomor() }}</strong></td>
        <td>{{ $a->poli->nama }}</td>
        <td>{{ $a->dokter?->nama ?? '—' }}</td>
        <td>{{ $a->tanggal->format('d M Y') }}</td>
        <td><span class="badge {{ $a->status }}">{{ $a->status }}</span></td>
        <td>
            @if($a->status === 'menunggu')
            <form class="inline" method="POST" action="{{ route('antrian.batalSaya', $a) }}"
                onsubmit="return confirm('Batalkan antrian {{ $a->labelNomor() }}?')">@csrf
                <button type="submit" class="btn kecil warn">Batalkan</button>
            </form>
            @else — @endif
        </td>
    </tr>
    @empty
    <tr><td colspan="6">Belum ada antrian. <a href="{{ route('home') }}">Ambil nomor antrian</a></td></tr>
    @endforelse
</table>
{{ $antrians->links() }}
@endsection
