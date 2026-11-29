<?php

namespace App\Services;

use App\Models\Antrian;
use App\Models\AuditLog;
use App\Models\Poli;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Aturan antrian Klinik Sehat:
 * - Tanggal: hari ini sampai 7 hari ke depan.
 * - Nomor urut per poli per hari, mulai dari 1. Nomor diambil di dalam
 *   transaksi dengan lock pada baris poli, agar dua pasien yang ambil
 *   nomor bersamaan tidak mendapat nomor yang sama.
 * - Satu antrian aktif per pasien per poli per hari (status menunggu /
 *   dipanggil / dilayani). Antrian yang sudah selesai / dibatalkan tidak
 *   menghalangi ambil nomor baru.
 * - Alur status: menunggu → dipanggil → dilayani → selesai, plus
 *   dibatalkan (dari menunggu / dipanggil). Tidak ada lompatan.
 */
class QueueService
{
    public static function tanggalMin(): Carbon { return Carbon::today(); }
    public static function tanggalMax(): Carbon { return Carbon::today()->addDays(7); }

    /** Ambil nomor antrian baru; melempar \DomainException bila aturan dilanggar. */
    public static function ambilNomor(User $pasien, Poli $poli, array $data): Antrian
    {
        if (! $pasien->isPasien()) {
            throw new \DomainException('Hanya akun pasien yang bisa mengambil nomor antrian.');
        }

        $tanggal = Carbon::parse($data['tanggal'])->toDateString();
        if ($tanggal < self::tanggalMin()->toDateString() || $tanggal > self::tanggalMax()->toDateString()) {
            throw new \DomainException('Tanggal antrian hanya hari ini sampai 7 hari ke depan.');
        }

        return DB::transaction(function () use ($pasien, $poli, $tanggal, $data) {
            $poli = Poli::whereKey($poli->id)->lockForUpdate()->firstOrFail();
            if (! $poli->aktif) {
                throw new \DomainException('Poli sedang nonaktif.');
            }

            $duplikat = Antrian::where('user_id', $pasien->id)
                ->where('poli_id', $poli->id)
                ->whereDate('tanggal', $tanggal)
                ->whereIn('status', Antrian::STATUS_AKTIF)
                ->exists();
            if ($duplikat) {
                throw new \DomainException('Anda sudah punya antrian aktif di poli ini pada tanggal tersebut.');
            }

            $nomor = (int) Antrian::where('poli_id', $poli->id)
                ->whereDate('tanggal', $tanggal)
                ->lockForUpdate()
                ->max('nomor');
            $nomor++;

            $antrian = Antrian::create([
                'poli_id' => $poli->id,
                'dokter_id' => $data['dokter_id'] ?? null,
                'user_id' => $pasien->id,
                'tanggal' => $tanggal,
                'nomor' => $nomor,
                'status' => 'menunggu',
                'catatan' => $data['catatan'] ?? null,
            ]);

            AuditLog::record($pasien, 'antrian diambil',
                "Antrian {$poli->kode}-".sprintf('%03d', $nomor)." ({$poli->nama}, {$tanggal}) oleh {$pasien->name}.");

            return $antrian;
        });
    }

    /** Petugas memanggil antrian menunggu dengan nomor terkecil di poli & tanggal itu. */
    public static function panggilBerikutnya(User $petugas, Poli $poli, string $tanggal): Antrian
    {
        if (! $petugas->isPetugas()) {
            throw new \DomainException('Hanya petugas atau admin yang bisa memanggil antrian.');
        }

        return DB::transaction(function () use ($petugas, $poli, $tanggal) {
            $antrian = Antrian::where('poli_id', $poli->id)
                ->whereDate('tanggal', $tanggal)
                ->where('status', 'menunggu')
                ->orderBy('nomor')
                ->lockForUpdate()
                ->first();

            if (! $antrian) {
                throw new \DomainException('Tidak ada antrian menunggu di poli ini pada tanggal tersebut.');
            }

            $antrian->update(['status' => 'dipanggil', 'dipanggil_at' => now()]);
            AuditLog::record($petugas, 'antrian dipanggil',
                "Antrian {$antrian->labelNomor()} ({$poli->nama}, {$tanggal}) dipanggil.");

            return $antrian->fresh();
        });
    }

    /** Transisi status oleh petugas/admin, mengikuti alur yang diizinkan. */
    public static function ubahStatus(User $petugas, Antrian $antrian, string $statusBaru): void
    {
        if (! $petugas->isPetugas()) {
            throw new \DomainException('Hanya petugas atau admin yang bisa mengubah status antrian.');
        }

        $alur = [
            'menunggu' => ['dipanggil', 'dibatalkan'],
            'dipanggil' => ['dilayani', 'dibatalkan'],
            'dilayani' => ['selesai'],
            'selesai' => [],
            'dibatalkan' => [],
        ];

        if (! in_array($statusBaru, $alur[$antrian->status] ?? [], true)) {
            throw new \DomainException("Antrian {$antrian->status} tidak bisa diubah ke {$statusBaru}.");
        }

        $data = ['status' => $statusBaru];
        if ($statusBaru === 'dipanggil' && ! $antrian->dipanggil_at) {
            $data['dipanggil_at'] = now();
        }
        $antrian->update($data);

        AuditLog::record($petugas, "antrian {$statusBaru}",
            "Antrian {$antrian->labelNomor()} ({$antrian->poli->nama}, {$antrian->tanggal->toDateString()}) diubah ke {$statusBaru}.");
    }

    /** Pasien membatalkan antrian menunggu miliknya sendiri. */
    public static function batalkanOlehPasien(User $pasien, Antrian $antrian): void
    {
        if ($antrian->user_id !== $pasien->id) {
            throw new \DomainException('Bukan antrian Anda.');
        }
        if ($antrian->status !== 'menunggu') {
            throw new \DomainException('Hanya antrian yang masih menunggu yang bisa dibatalkan pasien.');
        }
        $antrian->update(['status' => 'dibatalkan']);
        AuditLog::record($pasien, 'antrian dibatalkan',
            "Antrian {$antrian->labelNomor()} dibatalkan pasien.");
    }
}
