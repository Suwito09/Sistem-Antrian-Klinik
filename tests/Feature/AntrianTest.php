<?php

namespace Tests\Feature;

use App\Models\Antrian;
use App\Models\Dokter;
use App\Models\Poli;
use App\Models\User;
use App\Services\QueueService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AntrianTest extends TestCase
{
    use RefreshDatabase;

    private User $pasien;
    private User $pasienLain;
    private User $petugas;
    private User $admin;
    private Poli $umum;
    private Poli $gigi;
    private Dokter $dokterUmum;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pasien = User::factory()->create(['role' => 'pasien']);
        $this->pasienLain = User::factory()->create(['role' => 'pasien']);
        $this->petugas = User::factory()->create(['role' => 'petugas']);
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->umum = Poli::create(['nama' => 'Poli Umum', 'kode' => 'UMU', 'deskripsi' => 'Umum']);
        $this->gigi = Poli::create(['nama' => 'Poli Gigi', 'kode' => 'GGI', 'deskripsi' => 'Gigi']);
        $this->dokterUmum = Dokter::create([
            'poli_id' => $this->umum->id, 'nama' => 'dr. Test',
            'hari_praktik' => 'Senin, Rabu', 'jam_mulai' => '08:00', 'jam_selesai' => '12:00',
        ]);
    }

    private function payload(array $over = []): array
    {
        return array_merge(['tanggal' => now()->toDateString()], $over);
    }

    public function test_pasien_bisa_ambil_nomor_dan_nomor_pertama_adalah_1(): void
    {
        $res = $this->actingAs($this->pasien)
            ->post(route('antrian.store', $this->umum), $this->payload());

        $res->assertRedirect(route('antrian.saya'));
        $this->assertDatabaseHas('antrians', [
            'poli_id' => $this->umum->id, 'user_id' => $this->pasien->id,
            'nomor' => 1, 'status' => 'menunggu',
        ]);
    }

    public function test_nomor_berurutan_per_poli_per_hari(): void
    {
        foreach ([$this->pasien, $this->pasienLain, User::factory()->create(['role' => 'pasien'])] as $i => $p) {
            QueueService::ambilNomor($p, $this->umum, $this->payload());
        }

        $this->assertSame([1, 2, 3], Antrian::orderBy('nomor')->pluck('nomor')->all());
    }

    public function test_nomor_per_poli_terpisah(): void
    {
        QueueService::ambilNomor($this->pasien, $this->umum, $this->payload());
        QueueService::ambilNomor($this->pasien, $this->gigi, $this->payload());

        $this->assertSame(1, Antrian::where('poli_id', $this->umum->id)->value('nomor'));
        $this->assertSame(1, Antrian::where('poli_id', $this->gigi->id)->value('nomor'));
    }

    public function test_nomor_mulai_lagi_dari_1_di_hari_berbeda(): void
    {
        QueueService::ambilNomor($this->pasien, $this->umum, $this->payload());
        $besok = QueueService::ambilNomor($this->pasien, $this->umum, $this->payload(['tanggal' => now()->addDay()->toDateString()]));

        $this->assertSame(1, $besok->nomor);
    }

    public function test_duplikat_antrian_aktif_ditolak(): void
    {
        QueueService::ambilNomor($this->pasien, $this->umum, $this->payload());

        $res = $this->actingAs($this->pasien)
            ->post(route('antrian.store', $this->umum), $this->payload());

        $res->assertSessionHasErrors('tanggal');
        $this->assertSame(1, Antrian::count());
    }

    public function test_setelah_dibatalkan_boleh_ambil_lagi(): void
    {
        $a = QueueService::ambilNomor($this->pasien, $this->umum, $this->payload());
        QueueService::batalkanOlehPasien($this->pasien, $a);

        $baru = QueueService::ambilNomor($this->pasien, $this->umum, $this->payload());

        // Nomor 2: nomor tidak dipakai ulang, urutan tetap naik.
        $this->assertSame(2, $baru->nomor);
        $this->assertSame('menunggu', $baru->status);
    }

    public function test_setelah_selesai_boleh_ambil_lagi(): void
    {
        $a = QueueService::ambilNomor($this->pasien, $this->umum, $this->payload());
        QueueService::ubahStatus($this->petugas, $a, 'dipanggil');
        QueueService::ubahStatus($this->petugas, $a->fresh(), 'dilayani');
        QueueService::ubahStatus($this->petugas, $a->fresh(), 'selesai');

        $baru = QueueService::ambilNomor($this->pasien, $this->umum, $this->payload());
        $this->assertSame('menunggu', $baru->status);
    }

    public function test_tanggal_kemarin_ditolak(): void
    {
        $res = $this->actingAs($this->pasien)
            ->post(route('antrian.store', $this->umum), $this->payload(['tanggal' => now()->subDay()->toDateString()]));

        $res->assertSessionHasErrors('tanggal');
        $this->assertSame(0, Antrian::count());
    }

    public function test_tanggal_lebih_dari_7_hari_ditolak(): void
    {
        $res = $this->actingAs($this->pasien)
            ->post(route('antrian.store', $this->umum), $this->payload(['tanggal' => now()->addDays(8)->toDateString()]));

        $res->assertSessionHasErrors('tanggal');
        $this->assertSame(0, Antrian::count());
    }

    public function test_tanggal_7_hari_ke_depan_boleh(): void
    {
        $res = $this->actingAs($this->pasien)
            ->post(route('antrian.store', $this->umum), $this->payload(['tanggal' => now()->addDays(7)->toDateString()]));

        $res->assertRedirect(route('antrian.saya'));
        $this->assertSame(1, Antrian::count());
    }

    public function test_petugas_tidak_bisa_ambil_nomor(): void
    {
        $this->actingAs($this->petugas)
            ->post(route('antrian.store', $this->umum), $this->payload())
            ->assertForbidden();
    }

    public function test_admin_tidak_bisa_ambil_nomor(): void
    {
        $this->actingAs($this->admin)
            ->post(route('antrian.store', $this->umum), $this->payload())
            ->assertForbidden();
    }

    public function test_guest_diarahkan_ke_login_saat_ambil_nomor(): void
    {
        $this->post(route('antrian.store', $this->umum), $this->payload())
            ->assertRedirect(route('login'));
    }

    public function test_dokter_dari_poli_lain_ditolak(): void
    {
        $dokterGigi = Dokter::create([
            'poli_id' => $this->gigi->id, 'nama' => 'drg. Test',
            'hari_praktik' => 'Senin', 'jam_mulai' => '09:00', 'jam_selesai' => '14:00',
        ]);

        $res = $this->actingAs($this->pasien)
            ->post(route('antrian.store', $this->umum), $this->payload(['dokter_id' => $dokterGigi->id]));

        $res->assertSessionHasErrors('dokter_id');
        $this->assertSame(0, Antrian::count());
    }

    public function test_label_nomor_memakai_kode_poli(): void
    {
        $a = QueueService::ambilNomor($this->pasien, $this->umum, $this->payload());
        $this->assertSame('UMU-001', $a->labelNomor());
    }
}
