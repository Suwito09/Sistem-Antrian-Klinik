<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Dokter extends Model
{
    protected $fillable = ['poli_id', 'nama', 'hari_praktik', 'jam_mulai', 'jam_selesai', 'aktif'];

    protected function casts(): array
    {
        return ['aktif' => 'boolean'];
    }

    public function poli(): BelongsTo { return $this->belongsTo(Poli::class); }
    public function antrians(): HasMany { return $this->hasMany(Antrian::class); }

    public function jadwalLabel(): string
    {
        return "{$this->hari_praktik}, {$this->jam_mulai}–{$this->jam_selesai}";
    }
}
