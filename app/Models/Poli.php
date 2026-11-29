<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Poli extends Model
{
    protected $fillable = ['nama', 'kode', 'deskripsi', 'aktif'];

    protected function casts(): array
    {
        return ['aktif' => 'boolean'];
    }

    public function dokters(): HasMany { return $this->hasMany(Dokter::class); }
    public function antrians(): HasMany { return $this->hasMany(Antrian::class); }

    /** Nomor antrian yang sedang dipanggil hari ini (null bila belum ada). */
    public function nomorDipanggilHariIni(?string $tanggal = null): ?int
    {
        $tanggal ??= now()->toDateString();

        return $this->antrians()
            ->whereDate('tanggal', $tanggal)
            ->whereIn('status', ['dipanggil', 'dilayani'])
            ->orderBy('nomor')
            ->value('nomor');
    }

    public function jumlahMenungguHariIni(?string $tanggal = null): int
    {
        $tanggal ??= now()->toDateString();

        return $this->antrians()
            ->whereDate('tanggal', $tanggal)
            ->where('status', 'menunggu')
            ->count();
    }
}
