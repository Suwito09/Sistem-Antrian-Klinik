@extends('layouts.app')

@section('content')
<h1>Ambil Nomor Antrian — {{ $poli->nama }}</h1>
<p class="meta">Tanggal: hari ini sampai 7 hari ke depan ({{ $tanggalMin }} s.d. {{ $tanggalMax }}). Nomor urut per poli per hari, mulai dari 1. Satu nomor aktif per pasien per poli per hari.</p>

<form method="POST" action="{{ route('antrian.store', $poli) }}" class="kartu">
    @csrf
    <label for="tanggal">Tanggal</label>
    <input id="tanggal" name="tanggal" type="date" required
        min="{{ $tanggalMin }}" max="{{ $tanggalMax }}" value="{{ old('tanggal', $tanggalMin) }}">
    <label for="dokter_id">Dokter (opsional)</label>
    <select id="dokter_id" name="dokter_id">
        <option value="">— Tanpa preferensi dokter —</option>
        @foreach($dokters as $dokter)
        <option value="{{ $dokter->id }}" @selected(old('dokter_id') == $dokter->id)>
            {{ $dokter->nama }} ({{ $dokter->jadwalLabel() }})
        </option>
        @endforeach
    </select>
    <label for="catatan">Keluhan singkat (opsional)</label>
    <input id="catatan" name="catatan" maxlength="255" value="{{ old('catatan') }}" placeholder="cth: demam 2 hari">
    <button type="submit">Ambil nomor antrian</button>
</form>
<p><a href="{{ route('poli.show', $poli) }}">← Kembali ke {{ $poli->nama }}</a></p>
@endsection
