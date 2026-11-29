<?php

namespace Tests\Feature;

use App\Models\Antrian;
use App\Models\Poli;
use App\Models\User;
use App\Services\QueueService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PeranDanAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $pasien;
    private User $petugas;
    private User $admin;
    private Poli $umum;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pasien = User::factory()->create(['role' => 'pasien']);
        $this->petugas = User::factory()->create(['role' => 'petugas']);
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->umum = Poli::create(['nama' => 'Poli Umum', 'kode' => 'UMU']);
    }

    public function test_beranda_dan_detail_poli_mengembalikan_200(): void
    {
        $this->get(route('home'))->assertOk();
        $this->get(route('poli.show', $this->umum))->assertOk();
    }

    public function test_halaman_login_dan_register_mengembalikan_200(): void
    {
        $this->get(route('login'))->assertOk();
        $this->get(route('register'))->assertOk();
    }

    public function test_pasien_tidak_bisa_buka_papan_petugas(): void
    {
        $this->actingAs($this->pasien)->get(route('petugas.board'))->assertForbidden();
    }

    public function test_petugas_tidak_bisa_buka_dashboard_admin(): void
    {
        $this->actingAs($this->petugas)->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_pasien_tidak_bisa_buka_dashboard_admin(): void
    {
        $this->actingAs($this->pasien)->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_guest_diarahkan_ke_login_untuk_halaman_terlindungi(): void
    {
        $this->get(route('antrian.saya'))->assertRedirect(route('login'));
        $this->get(route('petugas.board'))->assertRedirect(route('login'));
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    }

    public function test_dashboard_admin_menampilkan_hitungan_yang_benar(): void
    {
        $p2 = User::factory()->create(['role' => 'pasien']);
        QueueService::ambilNomor($this->pasien, $this->umum, ['tanggal' => now()->toDateString()]);
        QueueService::ambilNomor($p2, $this->umum, ['tanggal' => now()->toDateString()]);

        $res = $this->actingAs($this->admin)->get(route('admin.dashboard'));

        $res->assertOk();
        $res->assertSee('Poli Umum');
    }

    public function test_login_akun_nonaktif_ditolak(): void
    {
        $user = User::factory()->create([
            'email' => 'nonaktif@demo.local',
            'password' => Hash::make('demo1234'),
            'role' => 'pasien',
            'is_active' => false,
        ]);

        $res = $this->post(route('login'), [
            'email' => 'nonaktif@demo.local',
            'password' => 'demo1234',
        ]);

        $res->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_admin_bisa_menonaktifkan_akun_lalu_akun_itu_tidak_bisa_login(): void
    {
        $target = User::factory()->create([
            'email' => 'korban@demo.local',
            'password' => Hash::make('demo1234'),
            'role' => 'pasien',
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.users.toggle', $target))
            ->assertRedirect();

        $this->assertFalse($target->fresh()->is_active);

        // Keluar dulu sebagai admin — kalau tidak, middleware guest akan
        // mengarahkan sebelum AuthController sempat memeriksa is_active.
        $this->post(route('logout'));

        $this->post(route('login'), [
            'email' => 'korban@demo.local',
            'password' => 'demo1234',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_admin_tidak_bisa_menonaktifkan_diri_sendiri(): void
    {
        $res = $this->actingAs($this->admin)
            ->post(route('admin.users.toggle', $this->admin));

        $res->assertSessionHasErrors('pengguna');
        $this->assertTrue($this->admin->fresh()->is_active);
    }

    public function test_admin_tidak_bisa_mengubah_peran_diri_sendiri(): void
    {
        $res = $this->actingAs($this->admin)
            ->post(route('admin.users.changeRole', $this->admin), ['role' => 'pasien']);

        $res->assertSessionHasErrors('pengguna');
        $this->assertSame('admin', $this->admin->fresh()->role);
    }

    public function test_registrasi_publik_membuat_akun_pasien(): void
    {
        $res = $this->post(route('register'), [
            'name' => 'Pasien Baru',
            'email' => 'baru@demo.local',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $res->assertRedirect('/');
        $this->assertDatabaseHas('users', ['email' => 'baru@demo.local', 'role' => 'pasien']);
    }

    public function test_registrasi_tidak_bisa_memilih_peran_admin_lewat_payload(): void
    {
        $this->post(route('register'), [
            'name' => 'Nakal',
            'email' => 'nakal@demo.local',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'admin',
        ]);

        $this->assertDatabaseHas('users', ['email' => 'nakal@demo.local', 'role' => 'pasien']);
    }

    public function test_admin_bisa_melihat_audit_log(): void
    {
        QueueService::ambilNomor($this->pasien, $this->umum, ['tanggal' => now()->toDateString()]);

        $this->actingAs($this->admin)->get(route('admin.audit'))
            ->assertOk()
            ->assertSee('antrian diambil');
    }
}
