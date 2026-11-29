<?php

namespace Database\Seeders;

use App\Models\Antrian;
use App\Models\Dokter;
use App\Models\Poli;
use App\Models\User;
use App\Services\QueueService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Akun demo (password: demo1234).
        $admin = User::create([
            'name' => 'Admin Klinik', 'email' => 'admin@demo.local',
            'password' => Hash::make('demo1234'), 'role' => 'admin',
            'email_verified_at' => now(),
        ]);
        $petugas = User::create([
            'name' => 'Petugas Resepsionis', 'email' => 'petugas@demo.local',
            'password' => Hash::make('demo1234'), 'role' => 'petugas',
            'email_verified_at' => now(),
        ]);
        $pasienDemo = User::create([
            'name' => 'Pasien Demo', 'email' => 'pasien@demo.local',
            'password' => Hash::make('demo1234'), 'role' => 'pasien',
            'email_verified_at' => now(),
        ]);

        // 4 poli.
        $polis = [];
        foreach ([
            ['nama' => 'Poli Umum', 'kode' => 'UMU', 'deskripsi' => 'Pemeriksaan umum, keluhan ringan, dan surat rujukan.'],
            ['nama' => 'Poli Gigi', 'kode' => 'GGI', 'deskripsi' => 'Perawatan gigi dan mulut: tambal, cabut, dan scaling.'],
            ['nama' => 'Poli Anak', 'kode' => 'ANA', 'deskripsi' => 'Kesehatan anak, imunisasi, dan tumbuh kembang.'],
            ['nama' => 'Poli KIA', 'kode' => 'KIA', 'deskripsi' => 'Kesehatan ibu dan anak: kehamilan, KB, dan nifas.'],
        ] as $data) {
            $polis[$data['kode']] = Poli::create($data);
        }

        // 6 dokter, masing-masing satu poli dengan jadwal praktik.
        $dokters = [
            ['poli' => 'UMU', 'nama' => 'dr. Andi Prasetyo', 'hari_praktik' => 'Senin, Rabu, Jumat', 'jam_mulai' => '08:00', 'jam_selesai' => '12:00'],
            ['poli' => 'UMU', 'nama' => 'dr. Sinta Maharani', 'hari_praktik' => 'Selasa, Kamis, Sabtu', 'jam_mulai' => '08:00', 'jam_selesai' => '12:00'],
            ['poli' => 'GGI', 'nama' => 'drg. Budi Santoso', 'hari_praktik' => 'Senin, Kamis', 'jam_mulai' => '09:00', 'jam_selesai' => '14:00'],
            ['poli' => 'GGI', 'nama' => 'drg. Maya Kusuma', 'hari_praktik' => 'Selasa, Jumat, Sabtu', 'jam_mulai' => '09:00', 'jam_selesai' => '14:00'],
            ['poli' => 'ANA', 'nama' => 'dr. Rina Wijaya, Sp.A', 'hari_praktik' => 'Senin, Rabu, Jumat', 'jam_mulai' => '08:00', 'jam_selesai' => '11:00'],
            ['poli' => 'KIA', 'nama' => 'dr. Dewi Lestari, Sp.OG', 'hari_praktik' => 'Selasa, Kamis, Sabtu', 'jam_mulai' => '08:00', 'jam_selesai' => '12:00'],
        ];
        $dokterByPoli = [];
        foreach ($dokters as $data) {
            $dokterByPoli[$data['poli']][] = Dokter::create([
                'poli_id' => $polis[$data['poli']]->id,
                'nama' => $data['nama'],
                'hari_praktik' => $data['hari_praktik'],
                'jam_mulai' => $data['jam_mulai'],
                'jam_selesai' => $data['jam_selesai'],
            ]);
        }

        // Pasien contoh (nama-nama umum Indonesia).
        $namaPasien = [
            'Agus Setiawan', 'Budi Hartono', 'Citra Lestari', 'Dewi Anggraini',
            'Eko Purnomo', 'Fitri Handayani', 'Hendra Gunawan', 'Intan Permata',
            'Joko Susilo', 'Kartika Sari',
        ];
        $pasiens = [];
        foreach ($namaPasien as $i => $nama) {
            $pasiens[] = User::create([
                'name' => $nama,
                'email' => 'pasien'.($i + 1).'@contoh.local',
                'password' => Hash::make('demo1234'),
                'role' => 'pasien',
                'email_verified_at' => now(),
            ]);
        }

        // Antrian contoh hari ini, status campur — nomor dibuat lewat service
        // supaya penomoran per poli per hari benar-benar berurutan.
        $hariIni = now()->toDateString();
        $contoh = [
            // [poli, pasien index, status akhir]
            ['UMU', 0, 'selesai'],
            ['UMU', 1, 'selesai'],
            ['UMU', 2, 'dilayani'],
            ['UMU', 3, 'dipanggil'],
            ['UMU', 4, 'menunggu'],
            ['UMU', 5, 'menunggu'],
            ['GGI', 6, 'selesai'],
            ['GGI', 7, 'dilayani'],
            ['GGI', 8, 'menunggu'],
            ['ANA', 9, 'menunggu'],
            ['ANA', 0, 'dibatalkan'],
            ['KIA', 1, 'menunggu'],
            ['KIA', 2, 'menunggu'],
        ];
        foreach ($contoh as [$kode, $idx, $status]) {
            $antrian = QueueService::ambilNomor($pasiens[$idx], $polis[$kode], [
                'tanggal' => $hariIni,
                'dokter_id' => $dokterByPoli[$kode][0]->id,
            ]);
            // Majukan status mengikuti alur yang diizinkan.
            $langkah = [
                'menunggu' => [],
                'dipanggil' => ['dipanggil'],
                'dilayani' => ['dipanggil', 'dilayani'],
                'selesai' => ['dipanggil', 'dilayani', 'selesai'],
                'dibatalkan' => ['dibatalkan'],
            ][$status];
            foreach ($langkah as $s) {
                QueueService::ubahStatus($petugas, $antrian->fresh(), $s);
            }
        }

        $this->command->info('Seed selesai: 3 akun demo, 4 poli, 6 dokter, 10 pasien contoh, 13 antrian hari ini.');
    }
}
