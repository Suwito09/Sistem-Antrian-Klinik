<?php

namespace App\Http\Controllers;

use App\Models\Antrian;
use App\Models\Poli;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    /** Beranda publik: daftar poli + nomor yang sedang dipanggil hari ini. */
    public function index()
    {
        $polis = Poli::where('aktif', true)->orderBy('nama')->get();
        $tanggal = now()->toDateString();

        return view('home', compact('polis', 'tanggal'));
    }

    /** Detail poli: dokter + papan antrian hari ini (nomor saja, tanpa nama pasien lain). */
    public function show(Poli $poli)
    {
        $tanggal = now()->toDateString();
        $dokters = $poli->dokters()->where('aktif', true)->orderBy('nama')->get();
        $antrians = $poli->antrians()
            ->whereDate('tanggal', $tanggal)
            ->whereIn('status', ['menunggu', 'dipanggil', 'dilayani'])
            ->orderBy('nomor')
            ->get();

        return view('poli.show', compact('poli', 'tanggal', 'dokters', 'antrians'));
    }
}
