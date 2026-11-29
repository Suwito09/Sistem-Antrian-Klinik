<?php

namespace Tests\Feature;

use App\Models\Antrian;
use App\Models\Poli;
use App\Models\User;
use App\Services\QueueService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PanggilDanStatusTest extends TestCase
{
    use RefreshDatabase;

    private User $pasien;
    private User $pasienLain;
    private User $pasienKetiga;
    private User $petugas;
    private User $admin;
    private Poli $umum;
    private string $hariIni;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pasien = User::factory()->create(['role' => 'pasien']);
        $this->pasienLain = User::factory()->create(['role' => 'pasien']);
        $this->pasienKetiga = User::factory()->create(['role' => 'pasien']);
        $this->petugas = User::factory()->create(['role' => 'petugas']);
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->umum = Poli::create(['nama' => 'Poli Umum', 'kode' => 'UMU']);
        $this->hariIni = now()->toDateString();
    }

    private function ambil(User $pasien): Antrian
    {
        return QueueService::ambilNomor($pasien, $this->umum, ['tanggal' => $this->hariIni]);
    }

    public function test_panggil_berikutnya_mengambil_nomor_terkecil(): void
    {
        $this->ambil($this->pasien);
        $this->ambil($this->pasienLain);
        $this->ambil($this->pasienKetiga);

        $dipanggil = QueueService::panggilBerikutnya($this->petugas, $this->umum, $this->hariIni);

        $this->assertSame(1, $dipanggil->nomor);
        $this->assertSame('dipanggil', $dipanggil->status);
        $this->assertNotNull($dipanggil->dipanggil_at);
    }

    public function test_panggil_berurutan_1_lalu_2(): void
    {
        $this->ambil($this->pasien);
        $this->ambil($this->pasienLain);

        $pertama = QueueService::panggilBerikutnya($this->petugas, $this->umum, $this->hariIni);
        $kedua = QueueService::panggilBerikutnya($this->petugas, $this->umum, $this->hariIni);

        $this->assertSame(1, $pertama->nomor);
        $this->assertSame(2, $kedua->nomor);
    }

    public function test_panggil_saat_tidak_ada_yang_menunggu_gagal(): void
    {
        $this->expectException(\DomainException::class);
        QueueService::panggilBerikutnya($this->petugas, $this->umum, $this->hariIni);
    }

    public function test_pasien_tidak_bisa_memanggil(): void
    {
        $this->ambil($this->pasien);

        $this->actingAs($this->pasien)
            ->post(route('petugas.panggil', $this->umum), ['tanggal' => $this->hariIni])
            ->assertForbidden();
    }

    public function test_admin_bisa_memanggil_lewat_http(): void
    {
        $this->ambil($this->pasien);

        $this->actingAs($this->admin)
            ->post(route('petugas.panggil', $this->umum), ['tanggal' => $this->hariIni])
            ->assertRedirect();

        $this->assertDatabaseHas('antrians', ['nomor' => 1, 'status' => 'dipanggil']);
    }

    public function test_alur_lengkap_dipanggil_dilayani_selesai(): void
    {
        $a = $this->ambil($this->pasien);

        QueueService::ubahStatus($this->petugas, $a, 'dipanggil');
        QueueService::ubahStatus($this->petugas, $a->fresh(), 'dilayani');
        QueueService::ubahStatus($this->petugas, $a->fresh(), 'selesai');

        $this->assertSame('selesai', $a->fresh()->status);
    }

    public function test_lompatan_status_ditolak(): void
    {
        $a = $this->ambil($this->pasien);

        $this->expectException(\DomainException::class);
        QueueService::ubahStatus($this->petugas, $a, 'selesai');
    }

    public function test_status_selesai_tidak_bisa_diubah_lagi(): void
    {
        $a = $this->ambil($this->pasien);
        QueueService::ubahStatus($this->petugas, $a, 'dipanggil');
        QueueService::ubahStatus($this->petugas, $a->fresh(), 'dilayani');
        QueueService::ubahStatus($this->petugas, $a->fresh(), 'selesai');

        $this->expectException(\DomainException::class);
        QueueService::ubahStatus($this->petugas, $a->fresh(), 'dibatalkan');
    }

    public function test_pasien_bisa_batalkan_antrian_menunggu_miliknya(): void
    {
        $a = $this->ambil($this->pasien);

        $res = $this->actingAs($this->pasien)->post(route('antrian.batalSaya', $a));

        $res->assertRedirect();
        $this->assertSame('dibatalkan', $a->fresh()->status);
    }

    public function test_pasien_tidak_bisa_batalkan_antrian_orang_lain(): void
    {
        $a = $this->ambil($this->pasienLain);

        $res = $this->actingAs($this->pasien)->post(route('antrian.batalSaya', $a));

        $res->assertSessionHasErrors('antrian');
        $this->assertSame('menunggu', $a->fresh()->status);
    }

    public function test_pasien_tidak_bisa_batalkan_antrian_yang_sudah_dipanggil(): void
    {
        $a = $this->ambil($this->pasien);
        QueueService::panggilBerikutnya($this->petugas, $this->umum, $this->hariIni);

        $res = $this->actingAs($this->pasien)->post(route('antrian.batalSaya', $a));

        $res->assertSessionHasErrors('antrian');
        $this->assertSame('dipanggil', $a->fresh()->status);
    }

    public function test_petugas_bisa_batalkan_antrian_menunggu(): void
    {
        $a = $this->ambil($this->pasien);

        QueueService::ubahStatus($this->petugas, $a, 'dibatalkan');

        $this->assertSame('dibatalkan', $a->fresh()->status);
    }

    public function test_audit_log_tercatat_saat_ambil_nomor_dan_panggil(): void
    {
        $this->ambil($this->pasien);
        QueueService::panggilBerikutnya($this->petugas, $this->umum, $this->hariIni);

        $this->assertDatabaseHas('audit_logs', ['aksi' => 'antrian diambil']);
        $this->assertDatabaseHas('audit_logs', ['aksi' => 'antrian dipanggil']);
    }
}
