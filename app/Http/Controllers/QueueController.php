<?php

namespace App\Http\Controllers;

use App\Models\Antrian;
use App\Models\Poli;
use App\Services\QueueService;
use Illuminate\Http\Request;

class QueueController extends Controller
{
    // ---- Pasien ----

    public function create(Poli $poli)
    {
        $dokters = $poli->dokters()->where('aktif', true)->orderBy('nama')->get();

        return view('antrian.ambil', [
            'poli' => $poli,
            'dokters' => $dokters,
            'tanggalMin' => QueueService::tanggalMin()->toDateString(),
            'tanggalMax' => QueueService::tanggalMax()->toDateString(),
        ]);
    }

    public function store(Request $request, Poli $poli)
    {
        $data = $request->validate([
            'tanggal' => 'required|date',
            'dokter_id' => 'nullable|exists:dokters,id',
            'catatan' => 'nullable|string|max:255',
        ]);

        // Dokter harus dari poli yang dipilih.
        if (! empty($data['dokter_id'])) {
            $dokter = $poli->dokters()->whereKey($data['dokter_id'])->first();
            if (! $dokter) {
                return back()->withErrors(['dokter_id' => 'Dokter tidak termasuk poli ini.'])->withInput();
            }
        }

        try {
            $antrian = QueueService::ambilNomor($request->user(), $poli, $data);
        } catch (\DomainException $e) {
            return back()->withErrors(['tanggal' => $e->getMessage()])->withInput();
        }

        return redirect()->route('antrian.saya')
            ->with('sukses', "Nomor antrian Anda: {$antrian->labelNomor()} ({$poli->nama}, {$antrian->tanggal->toDateString()}).");
    }

    public function mine(Request $request)
    {
        $antrians = $request->user()->antrians()
            ->with(['poli', 'dokter'])
            ->orderByDesc('tanggal')
            ->orderByDesc('nomor')
            ->paginate(15);

        return view('antrian.saya', compact('antrians'));
    }

    public function cancelMine(Request $request, Antrian $antrian)
    {
        try {
            QueueService::batalkanOlehPasien($request->user(), $antrian);
        } catch (\DomainException $e) {
            return back()->withErrors(['antrian' => $e->getMessage()]);
        }

        return back()->with('sukses', "Antrian {$antrian->labelNomor()} dibatalkan.");
    }

    // ---- Petugas ----

    /** Papan antrian petugas: semua poli, tanggal yang dipilih (default hari ini). */
    public function board(Request $request)
    {
        $tanggal = $request->query('tanggal', now()->toDateString());
        $polis = Poli::where('aktif', true)->orderBy('nama')->get();
        $antrians = Antrian::with(['poli', 'dokter', 'pasien'])
            ->whereDate('tanggal', $tanggal)
            ->orderBy('poli_id')
            ->orderBy('nomor')
            ->get()
            ->groupBy('poli_id');

        return view('antrian.board', compact('tanggal', 'polis', 'antrians'));
    }

    public function panggilBerikutnya(Request $request, Poli $poli)
    {
        $tanggal = $request->validate(['tanggal' => 'required|date'])['tanggal'];

        try {
            $antrian = QueueService::panggilBerikutnya($request->user(), $poli, $tanggal);
        } catch (\DomainException $e) {
            return back()->withErrors(['antrian' => $e->getMessage()]);
        }

        return back()->with('sukses', "Memanggil {$antrian->labelNomor()} — {$antrian->pasien->name}.");
    }

    public function ubahStatus(Request $request, Antrian $antrian)
    {
        $status = $request->validate([
            'status' => 'required|in:dipanggil,dilayani,selesai,dibatalkan',
        ])['status'];

        try {
            QueueService::ubahStatus($request->user(), $antrian, $status);
        } catch (\DomainException $e) {
            return back()->withErrors(['antrian' => $e->getMessage()]);
        }

        return back()->with('sukses', "Antrian {$antrian->labelNomor()} diubah ke {$status}.");
    }
}
