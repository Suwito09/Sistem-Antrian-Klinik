@extends('layouts.app')

@section('content')
<h1>Antrian Klinik Sehat</h1>
<p class="meta">Ambil nomor antrian untuk hari ini sampai 7 hari ke depan. Satu nomor aktif per pasien per poli per hari. Nomor dipanggil petugas berdasarkan urutan terkecil.</p>

<div class="grid">
@foreach($polis as $poli)
    <div class="kartu">
        <h3>{{ $poli->nama }}</h3>
        <p class="meta">{{ $poli->deskripsi }}</p>
        <p class="meta">Dokter: {{ $poli->dokters()->where('aktif', true)->count() }} orang</p>
        @php $dipanggil = $poli->nomorDipanggilHariIni($tanggal); @endphp
        <p class="harga">
            @if($dipanggil)
                Sedang dipanggil: <strong>{{ $poli->kode }}-{{ sprintf('%03d', $dipanggil) }}</strong>
            @else
                Belum ada yang dipanggil hari ini
            @endif
        </p>
        <p class="meta">{{ $poli->jumlahMenungguHariIni($tanggal) }} pasien menunggu hari ini</p>
        <p>
            <a class="btn kecil" href="{{ route('poli.show', $poli) }}">Lihat poli</a>
            @auth
                @if(auth()->user()->isPasien())
                    <a class="btn kecil" href="{{ route('antrian.ambil', $poli) }}">Ambil nomor</a>
                @endif
            @else
                <a class="btn kecil ghost" href="{{ route('login') }}">Masuk untuk ambil nomor</a>
            @endauth
        </p>
    </div>
@endforeach
</div>
@endsection
