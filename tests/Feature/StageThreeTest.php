<?php

namespace Tests\Feature;

use App\Models\BankSetting;
use App\Models\JadwalPiket;
use App\Models\Nasabah;
use App\Models\Rekening;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;
use ZipArchive;

class StageThreeTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_promote_and_graduate_students_without_losing_balance_or_history(): void
    {
        $admin = $this->buatAdmin();
        $rekening = $this->buatRekening('SIS-001', 'XI RPL 1', 7500);
        $transaksi = $this->buatTransaksi($rekening, $admin, null, 'TRX-LULUS-001', 'setoran', 7500);

        $this->actingAs($admin)->post('/admin/nasabah/kenaikan-kelas', [
            'kelas_asal' => 'XI RPL 1',
            'kelas_baru' => 'XII RPL 1',
        ])->assertRedirect('/admin/nasabah/kesiswaan');
        $this->assertDatabaseHas('nasabahs', ['id' => $rekening->nasabah_id, 'kelas' => 'XII RPL 1']);

        $this->post('/admin/nasabah/kelulusan', [
            'kelas' => 'XII RPL 1',
            'konfirmasi' => '1',
        ])->assertRedirect('/admin/nasabah/kesiswaan');

        $this->assertSoftDeleted('nasabahs', ['id' => $rekening->nasabah_id]);
        $this->assertDatabaseHas('rekenings', ['id' => $rekening->id, 'status' => 'nonaktif', 'saldo' => '7500.00']);
        $this->assertDatabaseHas('transaksis', ['id' => $transaksi->id, 'kode_transaksi' => 'TRX-LULUS-001']);
        $this->assertDatabaseHas('activity_logs', ['activity' => 'kelulusan_siswa_massal', 'user_id' => $admin->id]);
    }

    public function test_admin_inactivity_review_lists_old_or_never_used_customers_without_deactivating_them(): void
    {
        $admin = $this->buatAdmin();
        $lama = $this->buatRekening('SIS-002', 'X RPL 1', 10000);
        $belumPernah = $this->buatRekening('SIS-003', 'X RPL 2', 2000);
        $baru = $this->buatRekening('SIS-007', 'X RPL 3', 3000);
        $this->buatTransaksi($lama, $admin, null, 'TRX-LAMA-001', 'setoran', 10000, now('UTC')->subMonths(8));
        $this->buatTransaksi($baru, $admin, null, 'TRX-BARU-001', 'setoran', 3000, now('UTC')->subMonths(2));

        $response = $this->actingAs($admin)->get('/admin/nasabah/perlu-ditinjau');

        $response->assertOk()->assertSee('SIS-002')->assertSee('SIS-003')->assertSee('Belum pernah bertransaksi')->assertDontSee('SIS-007');
        $this->assertDatabaseHas('nasabahs', ['id' => $lama->nasabah_id, 'deleted_at' => null]);
        $this->assertDatabaseHas('nasabahs', ['id' => $belumPernah->nasabah_id, 'deleted_at' => null]);
    }

    public function test_zero_balance_account_can_be_closed_and_reopened_without_erasing_history(): void
    {
        $admin = $this->buatAdmin();
        $rekening = $this->buatRekening('SIS-004', 'X RPL 3', 1000);
        $transaksi = $this->buatTransaksi($rekening, $admin, null, 'TRX-ARSIP-001', 'setoran', 1000);
        $transaksiTarik = Transaksi::create([
            'rekening_id' => $rekening->id,
            'user_id' => $admin->id,
            'kode_transaksi' => 'TRX-ARSIP-002',
            'jenis' => 'penarikan',
            'status' => 'sah',
            'jumlah' => 1000,
            'saldo_sebelum' => '1000.00',
            'saldo_sesudah' => '0.00',
        ]);
        $rekening->saldo = '0.00';
        $rekening->save();

        $this->actingAs($admin)->post('/rekening/'.$rekening->id.'/tutup')->assertRedirect('/rekening/'.$rekening->id);
        $this->assertDatabaseHas('rekenings', ['id' => $rekening->id, 'status' => 'nonaktif', 'is_closed' => 1, 'saldo' => '0.00']);
        $this->assertDatabaseHas('transaksis', ['id' => $transaksi->id]);
        $this->assertDatabaseHas('transaksis', ['id' => $transaksiTarik->id]);

        $this->patch('/rekening/'.$rekening->id.'/status', ['status' => 'aktif'])->assertRedirect('/rekening/'.$rekening->id);
        $this->assertDatabaseHas('rekenings', ['id' => $rekening->id, 'status' => 'aktif', 'is_closed' => 0]);
        $this->assertDatabaseHas('activity_logs', ['activity' => 'rekening_ditutup', 'user_id' => $admin->id]);
    }

    public function test_nonzero_account_cannot_be_closed(): void
    {
        $admin = $this->buatAdmin();
        $rekening = $this->buatRekening('SIS-008', 'X RPL 4', 1000);

        $this->actingAs($admin)->post('/rekening/'.$rekening->id.'/tutup')
            ->assertSessionHasErrors('rekening');
        $this->assertDatabaseHas('rekenings', ['id' => $rekening->id, 'status' => 'aktif', 'is_closed' => 0, 'saldo' => '1000.00']);
    }

    public function test_xlsx_pdf_and_print_book_outputs_are_generated_without_showing_staff_names_to_petugas(): void
    {
        $admin = $this->buatAdmin();
        $petugas = $this->buatPetugas('PET-PRINT-1');
        $rekening = $this->buatRekening('SIS-005', 'XI RPL 1', 5000);
        $jadwal = $this->buatJadwal($petugas);
        $transaksiAsli = $this->buatTransaksi($rekening, $petugas, $jadwal, 'TRX-CETAK-001', 'setoran', 5000);
        $this->actingAs($admin)->post('/admin/transaksi/'.$transaksiAsli->id.'/reversal', [
            'alasan' => 'Uji ekspor transaksi dibatalkan',
        ])->assertRedirect();

        $query = http_build_query([
            'tanggal_mulai' => now('Asia/Jakarta')->toDateString(),
            'tanggal_selesai' => now('Asia/Jakarta')->toDateString(),
        ]);
        $xlsx = $this->actingAs($admin)->get('/laporan/ekspor-excel?'.$query);
        $xlsx->assertDownload('laporan-bank-mini-'.now('Asia/Jakarta')->toDateString().'-'.now('Asia/Jakarta')->toDateString().'.xlsx');
        $archive = new ZipArchive;
        $this->assertSame(true, $archive->open($xlsx->baseResponse->getFile()->getPathname()));
        $worksheet = $archive->getFromName('xl/worksheets/sheet1.xml');
        $cancelledWorksheet = $archive->getFromName('xl/worksheets/sheet2.xml');
        $this->assertIsString($worksheet);
        $this->assertIsString($cancelledWorksheet);
        $this->assertStringContainsString('REV-', $worksheet);
        $this->assertStringContainsString('TRX-CETAK-001', $cancelledWorksheet);
        $archive->close();

        $pdf = $this->get('/laporan/ekspor-pdf?'.$query);
        $pdf->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-1.4', $pdf->getContent());
        $this->assertStringContainsString('TRX-CETAK-001', $pdf->getContent());

        $book = $this->actingAs($petugas)->get('/rekening/'.$rekening->id.'/buku-tabungan');
        $book->assertOk()->assertSee('TRX-CETAK-001')->assertDontSee($petugas->name);
    }

    public function test_configured_daily_withdrawal_limit_is_enforced_per_account(): void
    {
        $petugas = $this->buatPetugas('PET-LIMIT-1');
        $this->buatJadwal($petugas);
        $rekening = $this->buatRekening('SIS-006', 'XI RPL 1', 5000);
        BankSetting::query()->create(['key' => 'daily_withdrawal_limit_amount', 'value' => '1500']);

        $this->actingAs($petugas)->post('/transaksi', [
            'rekening_id' => $rekening->id,
            'jenis' => 'penarikan',
            'jumlah' => 1000,
        ])->assertRedirect();
        $this->post('/transaksi', [
            'rekening_id' => $rekening->id,
            'jenis' => 'penarikan',
            'jumlah' => 600,
        ])->assertSessionHasErrors('jumlah');

        $this->assertDatabaseHas('rekenings', ['id' => $rekening->id, 'saldo' => '4000.00']);
        $this->assertDatabaseCount('transaksis', 1);
    }

    public function test_database_backup_is_admin_only_and_requires_mysql(): void
    {
        $petugas = $this->buatPetugas('PET-BACKUP-1');
        $this->actingAs($petugas)->post('/admin/backup')->assertForbidden();
        $this->actingAs($this->buatAdmin())->post('/admin/backup')->assertServiceUnavailable();
    }

    public function test_admin_settings_and_student_management_pages_render(): void
    {
        $admin = $this->buatAdmin();

        $this->actingAs($admin)->get('/admin/pengaturan')
            ->assertOk()->assertSee('Batas tarik tunai per rekening per hari');
        $this->get('/admin/nasabah/kesiswaan')
            ->assertOk()->assertSee('Kenaikan Kelas dan Kelulusan');
        $this->get('/admin/aktivitas')
            ->assertOk()->assertSee('Riwayat Aktivitas');

        $this->put('/admin/pengaturan', [
            'initial_deposit_amount' => 5000,
            'minimum_deposit_amount' => 1000,
            'minimum_balance_amount' => 500,
            'daily_withdrawal_limit' => 10000,
            'inactive_review_months' => 6,
        ])->assertRedirect('/admin/pengaturan');
        $this->assertDatabaseHas('bank_settings', ['key' => 'daily_withdrawal_limit_amount', 'value' => '10000']);
    }

    private function buatAdmin(): User
    {
        return User::factory()->create(['role' => 'admin'])->fresh();
    }

    private function buatPetugas(string $nis): User
    {
        return User::factory()->create(['nis' => $nis, 'username' => $nis])->fresh();
    }

    private function buatRekening(string $nis, string $kelas, int $saldo): Rekening
    {
        $nasabah = Nasabah::create([
            'nis' => $nis,
            'kategori' => 'siswa',
            'nama' => 'Siswa '.$nis,
            'kelas' => $kelas,
        ]);

        return Rekening::create([
            'nasabah_id' => $nasabah->id,
            'no_rekening' => '200'.str_pad((string) $nasabah->id, 5, '0', STR_PAD_LEFT),
            'saldo' => $saldo,
            'status' => 'aktif',
        ]);
    }

    private function buatJadwal(User $petugas): JadwalPiket
    {
        return JadwalPiket::create([
            'user_id' => $petugas->id,
            'sesi' => 'PIT-'.Str::upper((string) Str::uuid()),
            'nama_sesi' => 'Piket cetak uji',
            'starts_at' => now('Asia/Jakarta')->copy()->subHour()->format('Y-m-d H:i:s'),
            'ends_at' => now('Asia/Jakarta')->copy()->addHour()->format('Y-m-d H:i:s'),
            'peran' => 'penanggung_jawab',
            'status' => 'aktif',
        ]);
    }

    private function buatTransaksi(Rekening $rekening, User $user, ?JadwalPiket $jadwal, string $kode, string $jenis, int $jumlah, mixed $createdAt = null): Transaksi
    {
        $transaksi = Transaksi::create([
            'rekening_id' => $rekening->id,
            'user_id' => $user->id,
            'jadwal_piket_id' => $jadwal?->id,
            'kode_transaksi' => $kode,
            'jenis' => $jenis,
            'status' => 'sah',
            'jumlah' => $jumlah,
            'saldo_sebelum' => '0.00',
            'saldo_sesudah' => number_format($jumlah, 2, '.', ''),
        ]);

        if ($createdAt !== null) {
            $transaksi->created_at = $createdAt;
            $transaksi->save();
        }

        return $transaksi;
    }
}
