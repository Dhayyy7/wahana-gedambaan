<?php

namespace Tests\Feature;

use App\Models\Kapal;
use App\Models\Pengeluaran;
use App\Models\Tiket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminWahanaAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_wahana_hanya_bisa_lihat_dan_export_serta_ditolak_pada_aksi_tulis_dan_menu_terlarang(): void
    {
        $jetski = Kapal::factory()->create(['nama_kapal' => 'Jetski', 'kode_kapal' => 'JS-01']);
        $banana = Kapal::factory()->create(['nama_kapal' => 'Banana Boat', 'kode_kapal' => 'BB-01']);

        $adminJetski = User::factory()->create([
            'role' => User::ROLE_ADMIN_WAHANA,
            'kapal_id' => $jetski->id,
        ]);

        $tiketJetski = Tiket::factory()->create(['kapal_id' => $jetski->id]);
        $tiketBanana = Tiket::factory()->create(['kapal_id' => $banana->id]);
        $pengeluaranJetski = Pengeluaran::factory()->create(['kapal_id' => $jetski->id]);

        // Rute baca, cetak struk, & export diizinkan
        $this->actingAs($adminJetski)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($adminJetski)->get(route('admin.tiket.index'))->assertOk();
        $this->actingAs($adminJetski)->get(route('admin.tiket.show', $tiketJetski))->assertOk();
        $this->actingAs($adminJetski)->get(route('admin.tiket.print', $tiketJetski))->assertOk();
        $this->actingAs($adminJetski)->get(route('admin.pengeluaran.index'))->assertOk();
        $this->actingAs($adminJetski)->get(route('admin.pengeluaran.export-excel'))->assertOk();
        $this->actingAs($adminJetski)->get(route('admin.pengeluaran.export-csv'))->assertOk();
        $this->actingAs($adminJetski)->get(route('admin.laporan.index'))->assertOk();
        $this->actingAs($adminJetski)->get(route('admin.laporan.export-excel'))->assertOk();
        $this->actingAs($adminJetski)->get(route('admin.laporan.export-csv'))->assertOk();

        // Menu Wahana, Users, dan Scan Tiket ditolak (403)
        $this->actingAs($adminJetski)->get(route('admin.kapal.index'))->assertForbidden();
        $this->actingAs($adminJetski)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($adminJetski)->get(route('admin.scan.index'))->assertForbidden();
        $this->actingAs($adminJetski)->post(route('admin.scan.process'), ['qr_code' => $tiketJetski->qr_code])->assertForbidden();

        // Aksi tulis/ubah/batal/hapus tiket ditolak (403)
        $this->actingAs($adminJetski)->get(route('admin.tiket.create'))->assertForbidden();
        $this->actingAs($adminJetski)->post(route('admin.tiket.store'), [])->assertForbidden();
        $this->actingAs($adminJetski)->get(route('admin.tiket.edit', $tiketJetski))->assertForbidden();
        $this->actingAs($adminJetski)->put(route('admin.tiket.update', $tiketJetski), [])->assertForbidden();
        $this->actingAs($adminJetski)->patch(route('admin.tiket.cancel', $tiketJetski))->assertForbidden();
        $this->actingAs($adminJetski)->delete(route('admin.tiket.destroy', $tiketJetski))->assertForbidden();

        // Aksi tulis/ubah/hapus pengeluaran ditolak (403)
        $this->actingAs($adminJetski)->get(route('admin.pengeluaran.create'))->assertForbidden();
        $this->actingAs($adminJetski)->post(route('admin.pengeluaran.store'), [])->assertForbidden();
        $this->actingAs($adminJetski)->get(route('admin.pengeluaran.edit', $pengeluaranJetski))->assertForbidden();
        $this->actingAs($adminJetski)->put(route('admin.pengeluaran.update', $pengeluaranJetski), [])->assertForbidden();
        $this->actingAs($adminJetski)->delete(route('admin.pengeluaran.destroy', $pengeluaranJetski))->assertForbidden();

        // Tiket milik wahana lain ditolak (403)
        $this->actingAs($adminJetski)->get(route('admin.tiket.show', $tiketBanana))->assertForbidden();
        $this->actingAs($adminJetski)->get(route('admin.tiket.print', $tiketBanana))->assertForbidden();
    }

    public function test_sidebar_dan_ui_admin_wahana_menyembunyikan_menu_terlarang_dan_tombol_tulis(): void
    {
        $jetski = Kapal::factory()->create(['nama_kapal' => 'Jetski', 'kode_kapal' => 'JS-01']);
        $adminJetski = User::factory()->create([
            'role' => User::ROLE_ADMIN_WAHANA,
            'kapal_id' => $jetski->id,
        ]);

        $dashboard = $this->actingAs($adminJetski)->get(route('admin.dashboard'));
        $dashboard->assertOk();
        $dashboard->assertSee('Admin Jetski');
        $dashboard->assertSee('Pemesanan');
        $dashboard->assertSee('Pengeluaran');
        $dashboard->assertSee('Laporan');
        $dashboard->assertDontSee(route('admin.kapal.index'));
        $dashboard->assertDontSee(route('admin.users.index'));
        $dashboard->assertDontSee(route('admin.scan.index'));
        $dashboard->assertDontSee(route('admin.tiket.create'));

        $tiketPage = $this->actingAs($adminJetski)->get(route('admin.tiket.index'));
        $tiketPage->assertOk();
        $tiketPage->assertDontSee(route('admin.tiket.create'));

        $pengeluaranPage = $this->actingAs($adminJetski)->get(route('admin.pengeluaran.index'));
        $pengeluaranPage->assertOk();
        $pengeluaranPage->assertDontSee(route('admin.pengeluaran.create'));
    }

    public function test_data_dashboard_tiket_pengeluaran_dan_laporan_terfilter_khusus_jetski(): void
    {
        $jetski = Kapal::factory()->create(['nama_kapal' => 'Jetski', 'kode_kapal' => 'JS-01']);
        $banana = Kapal::factory()->create(['nama_kapal' => 'Banana Boat', 'kode_kapal' => 'BB-01']);

        $adminJetski = User::factory()->create([
            'role' => User::ROLE_ADMIN_WAHANA,
            'kapal_id' => $jetski->id,
        ]);

        $tiketJetski = Tiket::factory()->create([
            'kapal_id' => $jetski->id,
            'nama_pembeli' => 'Pelanggan Jetski Utama',
            'total_bayar' => 450000,
            'status' => Tiket::STATUS_SELESAI,
            'tanggal_pemesanan' => now(),
        ]);

        $tiketBanana = Tiket::factory()->create([
            'kapal_id' => $banana->id,
            'nama_pembeli' => 'Pelanggan Banana Rahasia',
            'total_bayar' => 50000,
            'status' => Tiket::STATUS_SELESAI,
            'tanggal_pemesanan' => now(),
        ]);

        Pengeluaran::factory()->create([
            'kapal_id' => $jetski->id,
            'nama_pengeluaran' => 'BBM Pertamax Jetski',
            'nominal' => 100000,
            'tanggal_pengeluaran' => now()->toDateString(),
        ]);

        Pengeluaran::factory()->create([
            'kapal_id' => $banana->id,
            'nama_pengeluaran' => 'Tambal Ban Banana Boat',
            'nominal' => 75000,
            'tanggal_pengeluaran' => now()->toDateString(),
        ]);

        Pengeluaran::factory()->create([
            'kapal_id' => null,
            'nama_pengeluaran' => 'Listrik Pos Umum',
            'nominal' => 200000,
            'tanggal_pengeluaran' => now()->toDateString(),
        ]);

        // Dashboard hanya memuat data Jetski
        $respDashboard = $this->actingAs($adminJetski)->get(route('admin.dashboard'));
        $respDashboard->assertSee('Pelanggan Jetski Utama');
        $respDashboard->assertDontSee('Pelanggan Banana Rahasia');

        // Tiket index hanya memuat tiket Jetski & parameter batch tidak membocorkan tiket wahana lain
        $respTiket = $this->actingAs($adminJetski)->get(route('admin.tiket.index'));
        $respTiket->assertSee('Pelanggan Jetski Utama');
        $respTiket->assertDontSee('Pelanggan Banana Rahasia');

        $respBatch = $this->actingAs($adminJetski)->get(route('admin.tiket.show', [
            'tiket' => $tiketJetski->id,
            'batch' => "{$tiketJetski->id},{$tiketBanana->id}",
        ]));
        $respBatch->assertOk();
        $respBatch->assertDontSee($tiketBanana->kode_tiket);

        // Pengeluaran index & export hanya memuat pengeluaran Jetski
        $respPengeluaran = $this->actingAs($adminJetski)->get(route('admin.pengeluaran.index'));
        $respPengeluaran->assertSee('BBM Pertamax Jetski');
        $respPengeluaran->assertDontSee('Tambal Ban Banana Boat');
        $respPengeluaran->assertDontSee('Listrik Pos Umum');

        $respPengeluaranExcel = $this->actingAs($adminJetski)->get(route('admin.pengeluaran.export-excel'));
        $respPengeluaranExcel->assertOk();
        $this->assertStringContainsString('BBM Pertamax Jetski', $respPengeluaranExcel->getContent() ?: '');
        $this->assertStringNotContainsString('Tambal Ban Banana Boat', $respPengeluaranExcel->getContent() ?: '');

        // Laporan mengunci kapal_id ke Jetski meskipun query parameter mencoba mengubah ke Banana Boat / all
        $respLaporan = $this->actingAs($adminJetski)->get(route('admin.laporan.index', [
            'kapal_id' => $banana->id,
        ]));
        $respLaporan->assertOk();
        $respLaporan->assertSee('Pelanggan Jetski Utama');
        $respLaporan->assertDontSee('Pelanggan Banana Rahasia');
        // Laba bersih Jetski = 450.000 - 100.000 = 350.000
        $respLaporan->assertSee('350.000');

        $respLaporanExcel = $this->actingAs($adminJetski)->get(route('admin.laporan.export-excel', [
            'kapal_id' => 'all',
        ]));
        $respLaporanExcel->assertOk();
        $this->assertStringContainsString('Pelanggan Jetski Utama', $respLaporanExcel->getContent() ?: '');
        $this->assertStringNotContainsString('Pelanggan Banana Rahasia', $respLaporanExcel->getContent() ?: '');
        $this->assertStringContainsString('BBM Pertamax Jetski', $respLaporanExcel->getContent() ?: '');
        $this->assertStringNotContainsString('Tambal Ban Banana Boat', $respLaporanExcel->getContent() ?: '');
    }

    public function test_superadmin_dapat_membuat_user_admin_wahana_dan_wajib_memilih_wahana(): void
    {
        $superadmin = User::factory()->create(['role' => User::ROLE_SUPERADMIN]);
        $jetski = Kapal::factory()->create(['nama_kapal' => 'Jetski', 'kode_kapal' => 'JS-01']);

        // Gagal jika kapal_id kosong
        $this->actingAs($superadmin)->post(route('admin.users.store'), [
            'name' => 'Admin Jetski',
            'username' => 'admin_jetski',
            'email' => 'jetski@example.com',
            'role' => User::ROLE_ADMIN_WAHANA,
            'kapal_id' => '',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('kapal_id');

        // Berhasil jika kapal_id dipilih
        $this->actingAs($superadmin)->post(route('admin.users.store'), [
            'name' => 'Admin Jetski',
            'username' => 'admin_jetski',
            'email' => 'jetski@example.com',
            'role' => User::ROLE_ADMIN_WAHANA,
            'kapal_id' => $jetski->id,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseHas('users', [
            'email' => 'jetski@example.com',
            'role' => User::ROLE_ADMIN_WAHANA,
            'kapal_id' => $jetski->id,
        ]);
    }
}
