<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\JadwalPiket;
use App\Models\Nasabah;
use App\Models\Rekening;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthAndReversalTest extends TestCase
{
    use RefreshDatabase;

    public function test_petugas_can_login_off_shift_but_operational_pages_are_blocked(): void
    {
        $petugas = User::factory()->create([
            'username' => 'nis-petugas-1',
            'must_change_password' => false,
        ]);

        $this->post('/login', [
            'identifier' => 'nis-petugas-1',
            'password' => 'password',
        ])->assertRedirect('/');

        $this->get('/')->assertOk()->assertSee('Anda sedang tidak memiliki jadwal piket aktif');
        $this->get('/nasabah')->assertRedirect('/');
        $this->get('/')->assertOk()
            ->assertSee('Anda sedang tidak memiliki jadwal piket aktif')
            ->assertDontSee('Data Nasabah');
        $this->post('/logout')->assertRedirect('/login');
    }

    public function test_admin_can_login_without_a_piket_schedule(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'username' => null]);

        $this->post('/login', [
            'identifier' => $admin->email,
            'password' => 'password',
        ])->assertRedirect('/');

        $this->get('/admin/pengaturan')->assertOk()->assertSee('Pengaturan Kebijakan Bank Mini');
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'activity' => 'login_berhasil',
        ]);
    }

    public function test_petugas_must_change_temporary_password_before_using_the_system(): void
    {
        $petugas = User::factory()->create([
            'username' => 'nis-ganti-password',
            'must_change_password' => true,
        ]);

        $this->post('/login', [
            'identifier' => 'nis-ganti-password',
            'password' => 'password',
        ])->assertRedirect('/password/ganti');

        $this->get('/transaksi')->assertRedirect('/password/ganti');
        $this->put('/password/ganti', [
            'current_password' => 'password',
            'password' => 'password-baru-2026',
            'password_confirmation' => 'password-baru-2026',
        ])->assertRedirect('/');

        $this->assertFalse($petugas->fresh()->must_change_password);
        $this->assertTrue(Hash::check('password-baru-2026', $petugas->fresh()->password));
    }

    public function test_petugas_cannot_view_another_petugas_transaction_by_url_or_history(): void
    {
        $petugasSaya = User::factory()->create(['username' => 'petugas-saya']);
        $petugasLain = User::factory()->create(['username' => 'petugas-lain']);
        $jadwal = $this->buatJadwalAktif($petugasSaya);
        $rekening = $this->buatRekening();
        $transaksiSaya = $this->buatTransaksi($rekening, $petugasSaya, $jadwal, 'TRX-SAYA-0001');
        $transaksiLain = $this->buatTransaksi($rekening, $petugasLain, null, 'TRX-ORANG-LAIN-0001');

        $this->actingAs($petugasSaya->fresh());

        $this->get('/transaksi')->assertOk()->assertSee($transaksiSaya->kode_transaksi)
            ->assertDontSee($transaksiLain->kode_transaksi);
        $this->get('/transaksi/'.$transaksiLain->id)->assertForbidden();
        $this->get('/transaksi/'.$transaksiLain->id.'/struk')->assertForbidden();
    }

    public function test_admin_reversal_creates_a_linked_opposite_transaction_once(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $rekening = $this->buatRekening(5000);
        $transaksiAsli = $this->buatTransaksi($rekening, null, null, 'TRX-ORIGINAL-0001', 'setoran', 5000);

        $this->actingAs($admin->fresh())
            ->get('/admin/transaksi/'.$transaksiAsli->id.'/reversal')
            ->assertOk()->assertSee('Alasan pembatalan');

        $this->post('/admin/transaksi/'.$transaksiAsli->id.'/reversal', [
            'alasan' => 'Nominal dimasukkan dua kali',
        ])->assertRedirect('/transaksi/'.$transaksiAsli->id);

        $transaksiAsli->refresh();
        $reversal = Transaksi::query()->where('reversal_of_id', $transaksiAsli->id)->firstOrFail();
        $this->assertSame('dibatalkan', $transaksiAsli->status);
        $this->assertSame($reversal->id, $transaksiAsli->reversed_by_id);
        $this->assertSame('penarikan', $reversal->jenis);
        $this->assertSame('5000.00', $reversal->jumlah);
        $this->assertSame('5000.00', $reversal->saldo_sebelum);
        $this->assertSame('0.00', $reversal->saldo_sesudah);
        $this->assertDatabaseHas('rekenings', ['id' => $rekening->id, 'saldo' => '0.00']);
        $this->assertSame(1, ActivityLog::query()->where('activity', 'transaksi_direversal')->count());

        $this->get('/admin/transaksi/'.$transaksiAsli->id.'/reversal')->assertNotFound();
    }

    public function test_reversal_rejects_if_the_account_cannot_cover_the_original_deposit(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $rekening = $this->buatRekening(1000);
        $transaksiAsli = $this->buatTransaksi($rekening, null, null, 'TRX-ORIGINAL-0002', 'setoran', 5000);

        $this->actingAs($admin->fresh())
            ->post('/admin/transaksi/'.$transaksiAsli->id.'/reversal', [
                'alasan' => 'Kesalahan nominal setor',
            ])->assertSessionHasErrors('alasan');

        $this->assertDatabaseHas('rekenings', ['id' => $rekening->id, 'saldo' => '1000.00']);
        $this->assertDatabaseHas('transaksis', ['id' => $transaksiAsli->id, 'status' => 'sah', 'reversed_by_id' => null]);
        $this->assertDatabaseCount('transaksis', 1);
    }

    public function test_admin_can_withdraw_the_exact_remaining_balance_from_inactive_customer(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $rekening = $this->buatRekening(12000);
        $rekening->nasabah->delete();
        $rekening->status = 'nonaktif';
        $rekening->save();

        $this->actingAs($admin->fresh())
            ->post('/transaksi', [
                'rekening_id' => $rekening->id,
                'jenis' => 'penarikan',
                'jumlah' => 12000,
                'saldo_akhir' => '1',
                'keterangan' => 'Penarikan saldo akhir',
            ])->assertRedirect();

        $this->assertDatabaseHas('rekenings', [
            'id' => $rekening->id,
            'saldo' => '0.00',
            'status' => 'nonaktif',
        ]);
        $this->assertDatabaseHas('transaksis', [
            'rekening_id' => $rekening->id,
            'jenis' => 'penarikan',
            'jumlah' => '12000.00',
            'saldo_sebelum' => '12000.00',
            'saldo_sesudah' => '0.00',
            'user_id' => $admin->id,
        ]);
    }

    private function buatJadwalAktif(User $user): JadwalPiket
    {
        $waktuSekarang = now('Asia/Jakarta');

        return JadwalPiket::create([
            'user_id' => $user->id,
            'sesi' => 'UJI-'.uniqid(),
            'nama_sesi' => 'Sesi Uji',
            'starts_at' => $waktuSekarang->copy()->subHour()->format('Y-m-d H:i:s'),
            'ends_at' => $waktuSekarang->copy()->addHour()->format('Y-m-d H:i:s'),
            'peran' => 'pendamping',
        ]);
    }

    private function buatRekening(int $saldo = 0): Rekening
    {
        $nasabah = Nasabah::create([
            'nis' => 'NIS-'.uniqid(),
            'kategori' => 'siswa',
            'nama' => 'Nasabah Uji',
            'kelas' => 'XII RPL 1',
        ]);

        return Rekening::create([
            'nasabah_id' => $nasabah->id,
            'no_rekening' => '100'.str_pad((string) $nasabah->id, 5, '0', STR_PAD_LEFT),
            'saldo' => $saldo,
            'status' => 'aktif',
        ]);
    }

    private function buatTransaksi(
        Rekening $rekening,
        ?User $user,
        ?JadwalPiket $jadwal,
        string $kode,
        string $jenis = 'setoran',
        int $jumlah = 1000,
    ): Transaksi {
        return Transaksi::create([
            'rekening_id' => $rekening->id,
            'user_id' => $user?->id,
            'jadwal_piket_id' => $jadwal?->id,
            'kode_transaksi' => $kode,
            'jenis' => $jenis,
            'status' => 'sah',
            'jumlah' => $jumlah,
            'saldo_sebelum' => '0.00',
            'saldo_sesudah' => number_format($jumlah, 2, '.', ''),
        ]);
    }
}
