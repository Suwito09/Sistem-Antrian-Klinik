<?php

namespace App\Http\Controllers;

use App\Models\Antrian;
use App\Models\AuditLog;
use App\Models\Dokter;
use App\Models\Poli;
use App\Models\User;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function dashboard()
    {
        $tanggal = now()->toDateString();

        $perPoli = Poli::where('aktif', true)->orderBy('nama')->get()->map(function (Poli $poli) use ($tanggal) {
            $query = $poli->antrians()->whereDate('tanggal', $tanggal);
            return [
                'poli' => $poli,
                'total' => (clone $query)->count(),
                'menunggu' => (clone $query)->where('status', 'menunggu')->count(),
                'dipanggil' => (clone $query)->where('status', 'dipanggil')->count(),
                'dilayani' => (clone $query)->where('status', 'dilayani')->count(),
                'selesai' => (clone $query)->where('status', 'selesai')->count(),
                'dibatalkan' => (clone $query)->where('status', 'dibatalkan')->count(),
                'sedang_dipanggil' => $poli->nomorDipanggilHariIni($tanggal),
            ];
        });

        $totalPasien = User::where('role', 'pasien')->count();
        $totalHariIni = Antrian::whereDate('tanggal', $tanggal)->count();

        return view('admin.dashboard', compact('tanggal', 'perPoli', 'totalPasien', 'totalHariIni'));
    }

    // ---- Poli ----

    public function poliIndex()
    {
        $polis = Poli::orderBy('nama')->get();

        return view('admin.poli', compact('polis'));
    }

    public function poliStore(Request $request)
    {
        $data = $request->validate([
            'nama' => 'required|string|max:80',
            'kode' => 'required|string|max:10|unique:polis,kode',
            'deskripsi' => 'nullable|string|max:255',
        ]);
        $poli = Poli::create($data);
        AuditLog::record($request->user(), 'poli dibuat', "Poli {$poli->nama} ({$poli->kode}) dibuat.");

        return back()->with('sukses', "Poli {$poli->nama} ditambahkan.");
    }

    public function poliToggle(Request $request, Poli $poli)
    {
        $poli->update(['aktif' => ! $poli->aktif]);
        AuditLog::record($request->user(), 'poli diubah',
            "Poli {$poli->nama} diubah menjadi ".($poli->aktif ? 'aktif' : 'nonaktif').'.');

        return back()->with('sukses', "Poli {$poli->nama} sekarang ".($poli->aktif ? 'aktif' : 'nonaktif').'.');
    }

    // ---- Dokter ----

    public function dokterIndex()
    {
        $dokters = Dokter::with('poli')->orderBy('poli_id')->orderBy('nama')->get();
        $polis = Poli::where('aktif', true)->orderBy('nama')->get();

        return view('admin.dokter', compact('dokters', 'polis'));
    }

    public function dokterStore(Request $request)
    {
        $data = $request->validate([
            'poli_id' => 'required|exists:polis,id',
            'nama' => 'required|string|max:120',
            'hari_praktik' => 'required|string|max:120',
            'jam_mulai' => 'required|date_format:H:i',
            'jam_selesai' => 'required|date_format:H:i|after:jam_mulai',
        ]);
        $dokter = Dokter::create($data);
        AuditLog::record($request->user(), 'dokter dibuat', "Dokter {$dokter->nama} ({$dokter->poli->nama}) ditambahkan.");

        return back()->with('sukses', "Dokter {$dokter->nama} ditambahkan.");
    }

    public function dokterToggle(Request $request, Dokter $dokter)
    {
        $dokter->update(['aktif' => ! $dokter->aktif]);
        AuditLog::record($request->user(), 'dokter diubah',
            "Dokter {$dokter->nama} diubah menjadi ".($dokter->aktif ? 'aktif' : 'nonaktif').'.');

        return back()->with('sukses', "Dokter {$dokter->nama} sekarang ".($dokter->aktif ? 'aktif' : 'nonaktif').'.');
    }

    // ---- Pengguna & audit ----

    public function users()
    {
        $users = User::orderBy('role')->orderBy('name')->paginate(25);

        return view('admin.users', compact('users'));
    }

    public function toggleUserActive(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            return back()->withErrors(['pengguna' => 'Anda tidak bisa menonaktifkan akun sendiri.']);
        }
        $user->update(['is_active' => ! $user->is_active]);
        AuditLog::record($request->user(), 'pengguna diubah',
            "Akun {$user->email} diubah menjadi ".($user->is_active ? 'aktif' : 'nonaktif').'.');

        return back()->with('sukses', "Akun {$user->email} sekarang ".($user->is_active ? 'aktif' : 'nonaktif').'.');
    }

    public function changeRole(Request $request, User $user)
    {
        $role = $request->validate(['role' => 'required|in:admin,petugas,pasien'])['role'];
        if ($user->id === $request->user()->id) {
            return back()->withErrors(['pengguna' => 'Anda tidak bisa mengubah peran akun sendiri.']);
        }
        $user->update(['role' => $role]);
        AuditLog::record($request->user(), 'peran diubah', "Peran {$user->email} diubah menjadi {$role}.");

        return back()->with('sukses', "Peran {$user->email} diubah menjadi {$role}.");
    }

    public function auditLogs()
    {
        $logs = AuditLog::with('user')->orderByDesc('id')->paginate(50);

        return view('admin.audit', compact('logs'));
    }
}
