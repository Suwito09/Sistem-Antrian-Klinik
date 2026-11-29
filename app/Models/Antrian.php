<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Antrian extends Model
{
    public const STATUS = ['menunggu', 'dipanggil', 'dilayani', 'selesai', 'dibatalkan'];

    /** Status yang masih mengikat pasien (menghalangi ambil nomor baru di poli & tanggal yang sama). */
    public const STATUS_AKTIF = ['menunggu', 'dipanggil', 'dilayani'];

    protected $fillable = [
        'poli_id', 'dokter_id', 'user_id', 'tanggal', 'nomor',
        'status', 'dipanggil_at', 'catatan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'dipanggil_at' => 'datetime',
        ];
    }

    public function poli(): BelongsTo { return $this->belongsTo(Poli::class); }
    public function dokter(): BelongsTo { return $this->belongsTo(Dokter::class); }
    public function pasien(): BelongsTo { return $this->belongsTo(User::class, 'user_id'); }

    public function isAktif(): bool
    {
        return in_array($this->status, self::STATUS_AKTIF, true);
    }

    /** Label nomor lengkap, mis. "UMU-012". */
    public function labelNomor(): string
    {
        return sprintf('%s-%03d', $this->poli->kode, $this->nomor);
    }
}
