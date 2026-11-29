@extends('layouts.app')

@section('content')
<h1>Papan Antrian Petugas</h1>
<form method="GET" action="{{ route('petugas.board') }}" class="filter kartu">
    <div><label for="tanggal">Tanggal</label>
    <input id="tanggal" name="tanggal" type="date" value="{{ $tanggal }}"></div>
    <div><button type="submit">Tampilkan</button></div>
</form>

@foreach($polis as $poli)
    @php $list = $antrians->get($poli->id, collect()); @endphp
    <div class="kartu">
        <h2>{{ $poli->nama }} ({{ $poli->kode }})</h2>
        @php $dipanggil = $poli->nomorDipanggilHariIni($tanggal); @endphp
        <p class="harga">
            @if($dipanggil) Sedang dipanggil: <strong>{{ $poli->kode }}-{{ sprintf('%03d', $dipanggil) }}</strong>
            @else Belum ada yang dipanggil @endif
            · {{ $list->where('status', 'menunggu')->count() }} menunggu
        </p>
        <form class="inline" method="POST" action="{{ route('petugas.panggil', $poli) }}">@csrf
            <input type="hidden" name="tanggal" value="{{ $tanggal }}">
            <button type="submit">Panggil nomor berikutnya</button>
        </form>
        <table style="margin-top:12px">
            <tr><th>Nomor</th><th>Pasien</th><th>Dokter</th><th>Status</th><th>Aksi</th></tr>
            @forelse($list as $a)
            <tr>
                <td><strong>{{ $a->labelNomor() }}</strong></td>
                <td>{{ $a->pasien->name }}</td>
                <td>{{ $a->dokter?->nama ?? '—' }}</td>
                <td><span class="badge {{ $a->status }}">{{ $a->status }}</span></td>
                <td>
                    @if($a->status === 'menunggu')
                    <form class="inline" method="POST" action="{{ route('petugas.status', $a) }}">@csrf
                        <input type="hidden" name="status" value="dipanggil">
                        <button type="submit" class="btn kecil">Panggil</button>
                    </form>
                    @endif
                    @if($a->status === 'dipanggil')
                    <form class="inline" method="POST" action="{{ route('petugas.status', $a) }}">@csrf
                        <input type="hidden" name="status" value="dilayani">
                        <button type="submit" class="btn kecil">Layani</button>
                    </form>
                    @endif
                    @if($a->status === 'dilayani')
                    <form class="inline" method="POST" action="{{ route('petugas.status', $a) }}">@csrf
                        <input type="hidden" name="status" value="selesai">
                        <button type="submit" class="btn kecil">Selesai</button>
                    </form>
                    @endif
                    @if(in_array($a->status, ['menunggu', 'dipanggil'], true))
                    <form class="inline" method="POST" action="{{ route('petugas.status', $a) }}">@csrf
                        <input type="hidden" name="status" value="dibatalkan">
                        <button type="submit" class="btn kecil warn">Batalkan</button>
                    </form>
                    @endif
                </td>
            </tr>
            @empty
            <tr><td colspan="5">Belum ada antrian pada tanggal ini.</td></tr>
            @endforelse
        </table>
    </div>
@endforeach
@endsection
