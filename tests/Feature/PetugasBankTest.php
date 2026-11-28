<?php

namespace Tests\Feature;

use App\Models\BankSetting;
use App\Models\JadwalPiket;
use App\Models\Nasabah;
use App\Models\Rekening;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PetugasBankTest extends TestCase
{
    use RefreshDatabase;

    private int $nomorNasabah = 0;

    private User $petugas;

    protected function setUp(): void
    {
        parent::setUp();

        $this->petugas = User::factory()->create([
            'role' => 'petugas',
            'nis' => 'PETUGAS-UJI-1',
        ]);
        $this->assertTrue($this->petugas->fresh()->is_active);
        $waktuSekarang = now('Asia/Jakarta');
        JadwalPiket::create([
            'user_id' => $this->petugas->id,
            'sesi' => 'UJI-PETUGAS-1',
            'nama_sesi' => 'Sesi Uji Petugas',
            'starts_at' => $waktuSekarang->copy()->subHour()->format('Y-m-d H:i:s'),
            'ends_at' => $waktuSekarang->copy()->addHour()->format('Y-m-d H:i:s'),
            'peran' => 'penanggung_jawab',
        ]);
        BankSetting::create(['key' => 'initial_deposit_amount', 'value' => '5000']);
        BankSetting::create(['key' => 'minimum_deposit_amount', 'value' => '1000']);
        BankSetting::create(['key' => 'minimum_balance_amount', 'value' => '0']);

        $this->actingAs($this->petugas);
    }

    public function test_dashboard_uses_database_totals_and_shows_petugas_quick_actions(): void
    {
        $rekening = $this->buatRekening(25000);
        $this->buatTransaksi($rekening, 'setoran', 25000, '0.00', '25000.00');

        $this->get('/')
            ->assertOk()
            ->assertSee('Dashboard Petugas Bank')
            ->assertSee('1 Nasabah')
            ->assertSee('Termasuk siswa dan guru')
            ->assertSee('Rp 25.000')
            ->assertSee('Tambah Nasabah')
            ->assertSee('Setor Tunai')
            ->assertSee('Tarik Tunai')
            ->assertSee('TRX-TEST-');
    }

    public function test_deposit_updates_balance_and_saves_unique_balance_snapshots(): void
    {
        $rekening = $this->buatRekening(0);

        $response = $this->post('/transaksi', [
            'rekening_id' => $rekening->id,
            'jenis' => 'setoran',
            'jumlah' => '12500',
            'keterangan' => 'Setoran mingguan',
        ]);

        $transaksi = Transaksi::firstOrFail();
        $response->assertRedirect('/transaksi/'.$transaksi->id);

        $this->assertDatabaseHas('rekenings', [
            'id' => $rekening->id,
            'saldo' => '12500.00',
        ]);
        $this->assertDatabaseHas('transaksis', [
            'id' => $transaksi->id,
            'jenis' => 'setoran',
            'jumlah' => '12500.00',
            'saldo_sebelum' => '0.00',
            'saldo_sesudah' => '12500.00',
            'user_id' => $this->petugas->id,
            'status' => 'sah',
        ]);
        $this->assertNotSame('', $transaksi->kode_transaksi);
        $this->assertStringStartsWith('TRX-', $transaksi->kode_transaksi);
    }

    public function test_withdrawal_updates_balance_and_saves_balance_snapshots(): void
    {
        $rekening = $this->buatRekening(20000);

        $response = $this->post('/transaksi', [
            'rekening_id' => $rekening->id,
            'jenis' => 'penarikan',
            'jumlah' => '7500',
        ]);

        $transaksi = Transaksi::firstOrFail();
        $response->assertRedirect('/transaksi/'.$transaksi->id);

        $this->assertDatabaseHas('rekenings', ['id' => $rekening->id, 'saldo' => '12500.00']);
        $this->assertDatabaseHas('transaksis', [
            'id' => $transaksi->id,
            'saldo_sebelum' => '20000.00',
            'saldo_sesudah' => '12500.00',
        ]);
    }

    public function test_invalid_withdrawal_does_not_change_the_balance_or_create_a_transaction(): void
    {
        $rekening = $this->buatRekening(5000);

        $this->post('/transaksi', [
            'rekening_id' => $rekening->id,
            'jenis' => 'penarikan',
            'jumlah' => '5001',
        ])->assertSessionHasErrors('jumlah');

        $this->assertDatabaseHas('rekenings', ['id' => $rekening->id, 'saldo' => '5000.00']);
        $this->assertDatabaseCount('transaksis', 0);
    }

    public function test_inactive_account_cannot_be_used_and_status_changes_keep_the_balance(): void
    {
        $rekening = $this->buatRekening(8000);

        $this->patch('/rekening/'.$rekening->id.'/status', ['status' => 'nonaktif'])->assertForbidden();
        $this->actingAs($this->buatAdmin())->patch('/rekening/'.$rekening->id.'/status', ['status' => 'nonaktif'])
            ->assertRedirect('/rekening/'.$rekening->id);
        $this->actingAs($this->petugas);

        $this->post('/transaksi', [
            'rekening_id' => $rekening->id,
            'jenis' => 'setoran',
            'jumlah' => '1000',
        ])->assertSessionHasErrors('rekening_id');

        $this->assertDatabaseHas('rekenings', [
            'id' => $rekening->id,
            'saldo' => '8000.00',
            'status' => 'nonaktif',
        ]);
        $this->assertDatabaseCount('transaksis', 0);

        $this->actingAs($this->buatAdmin())->patch('/rekening/'.$rekening->id.'/status', ['status' => 'aktif'])
            ->assertRedirect('/rekening/'.$rekening->id);
        $this->actingAs($this->petugas);

        $this->get('/rekening?status=aktif')
            ->assertOk()
            ->assertSee($rekening->no_rekening);

        $this->actingAs($this->buatAdmin())->patch('/rekening/'.$rekening->id.'/status', ['status' => 'nonaktif'])
            ->assertRedirect('/rekening/'.$rekening->id);
        $this->actingAs($this->petugas);

        $this->get('/rekening?status=nonaktif')
            ->assertOk()
            ->assertSee($rekening->no_rekening);
    }

    public function test_deactivated_customer_account_cannot_be_reactivated(): void
    {
        $rekening = $this->buatRekening(8000);

        $this->delete('/nasabah/'.$rekening->nasabah->id)->assertForbidden();
        $this->actingAs($this->buatAdmin())->delete('/nasabah/'.$rekening->nasabah->id)->assertRedirect('/nasabah');
        $this->patch('/rekening/'.$rekening->id.'/status', ['status' => 'aktif'])
            ->assertSessionHasErrors('status');

        $this->assertDatabaseHas('rekenings', [
            'id' => $rekening->id,
            'saldo' => '8000.00',
            'status' => 'nonaktif',
        ]);
    }

    public function test_account_list_search_and_detail_show_owner_and_mutation_history(): void
    {
        $rekening = $this->buatRekening(10000);
        $this->buatTransaksi($rekening, 'setoran', 10000, '0.00', '10000.00');
        $rekeningNonaktif = $this->buatRekening(5000, 'nonaktif');
        $this->buatTransaksi($rekeningNonaktif, 'setoran', 5000, '0.00', '5000.00');

        $response = $this->get('/rekening?status=aktif&search='.$rekening->nasabah->nama)
            ->assertOk()
            ->assertSee($rekening->no_rekening)
            ->assertSee($rekening->nasabah->nama)
            ->assertSee('Jumlah Rekening Aktif')
            ->assertSee('Jumlah Rekening Nonaktif');
        $response->assertViewHas('jumlahRekeningAktif', 1);
        $response->assertViewHas('jumlahRekeningNonaktif', 1);
        $response->assertDontSee($rekeningNonaktif->no_rekening);

        $this->get('/rekening?status=nonaktif&search='.$rekeningNonaktif->no_rekening)
            ->assertOk()
            ->assertSee($rekeningNonaktif->no_rekening)
            ->assertSee('Rp 5.000')
            ->assertDontSee($rekening->no_rekening);

        $this->get('/rekening/'.$rekening->id)
            ->assertOk()
            ->assertSee('Petugas hanya melihat saldo pada halaman ini.')
            ->assertDontSee('TRX-TEST-');

        $this->actingAs($this->buatAdmin())->get('/rekening/'.$rekening->id)
            ->assertOk()
            ->assertSee('Riwayat Mutasi Rekening')
            ->assertSee('TRX-TEST-')
            ->assertSee('Saldo Sebelum')
            ->assertSee('Rp 10.000');

        $this->get('/rekening/'.$rekeningNonaktif->id)
            ->assertOk()
            ->assertSee('Nonaktif')
            ->assertSee('TRX-TEST-');
    }

    public function test_transaction_account_search_matches_name_identity_and_account_number(): void
    {
        $rekening = $this->buatRekening(15000);

        foreach ([$rekening->nasabah->nama, $rekening->nasabah->nis, $rekening->no_rekening] as $search) {
            $this->get('/transaksi/create?jenis=setoran&search='.urlencode($search))
                ->assertOk()
                ->assertSee($rekening->nasabah->nama)
                ->assertSee($rekening->nasabah->nis)
                ->assertSee($rekening->no_rekening)
                ->assertSee('Pilih');
        }
    }

    public function test_transaction_selection_shows_account_summary_and_then_the_amount_form(): void
    {
        $rekening = $this->buatRekening(15000);

        $this->get('/transaksi/create?jenis=penarikan&search=Nasabah&rekening_id='.$rekening->id)
            ->assertOk()
            ->assertSee('Nasabah dan rekening terpilih')
            ->assertSee($rekening->nasabah->nama)
            ->assertSee($rekening->nasabah->nis)
            ->assertSee($rekening->no_rekening)
            ->assertSee('Saldo Sebelum')
            ->assertSee('Rp 15.000')
            ->assertSee('name="jumlah"', false)
            ->assertSee('name="jenis" value="penarikan"', false)
            ->assertSee('Simpan Transaksi');
    }

    public function test_transaction_search_paginates_ten_results_and_keeps_the_search_term(): void
    {
        for ($index = 0; $index < 12; $index++) {
            $this->buatRekening();
        }

        $response = $this->get('/transaksi/create?jenis=setoran&search=Nasabah')
            ->assertOk()
            ->assertSee('Maksimal 10 hasil');

        $response->assertViewHas('rekening', function ($rekening): bool {
            return $rekening->perPage() === 10 && $rekening->total() === 12;
        });
        $response->assertSee('search=Nasabah');
    }

    public function test_inactive_accounts_are_not_offered_for_transaction_selection(): void
    {
        $rekening = $this->buatRekening(15000, 'nonaktif');

        $this->get('/transaksi/create?search='.$rekening->no_rekening)
            ->assertOk()
            ->assertSee('tidak ditemukan')
            ->assertDontSee('<td>'.$rekening->no_rekening.'</td>', false);

        $this->get('/transaksi/create?search='.$rekening->no_rekening.'&rekening_id='.$rekening->id)
            ->assertOk()
            ->assertSee('Rekening tidak ditemukan atau tidak memenuhi status yang diperlukan');
    }

    public function test_transaction_history_search_and_type_filter_work(): void
    {
        $rekening = $this->buatRekening(10000);
        $setoran = $this->buatTransaksi($rekening, 'setoran', 10000, '0.00', '10000.00');
        $this->buatTransaksi($rekening, 'penarikan', 2000, '10000.00', '8000.00');

        $this->get('/transaksi?search='.$setoran->kode_transaksi.'&jenis=setoran')
            ->assertOk()
            ->assertSee($setoran->kode_transaksi)
            ->assertSee('Saldo Sebelum')
            ->assertSee('Saldo Sesudah');
    }

    public function test_receipt_and_print_report_contain_snapshots_and_have_no_javascript(): void
    {
        $rekening = $this->buatRekening(10000);
        $transaksi = $this->buatTransaksi($rekening, 'setoran', 10000, '0.00', '10000.00');

        $this->get('/transaksi/'.$transaksi->id.'/struk')
            ->assertOk()
            ->assertSee('BANK MINI')
            ->assertSee('Saldo sebelum')
            ->assertSee('Saldo sesudah')
            ->assertSee('Petugas')
            ->assertDontSee('<script', false)
            ->assertDontSee('onclick=', false)
            ->assertDontSee('onload=', false);

        $this->get('/laporan/cetak')
            ->assertOk()
            ->assertSee('Guru Pembimbing')
            ->assertSee('Petugas Bank')
            ->assertDontSee('<script', false)
            ->assertDontSee('onclick=', false)
            ->assertDontSee('onload=', false);
    }

    public function test_report_filters_and_totals_are_calculated_from_matching_database_rows(): void
    {
        $rekening = $this->buatRekening(7500);
        $this->buatTransaksi($rekening, 'setoran', 10000, '0.00', '10000.00');
        $this->buatTransaksi($rekening, 'penarikan', 2500, '10000.00', '7500.00');
        $this->actingAs($this->buatAdmin());

        $today = now('Asia/Jakarta')->toDateString();
        $this->get('/laporan?tanggal_mulai='.$today.'&tanggal_selesai='.$today.'&jenis=setoran')
            ->assertOk()
            ->assertSee('Rp 10.000,00')
            ->assertSee('Jumlah Transaksi')
            ->assertSee('TRX-TEST-')
            ->assertDontSee('Rp 2.500,00');

        $this->get('/laporan?tanggal_mulai='.now('Asia/Jakarta')->addDay()->toDateString().'&tanggal_selesai='.$today)
            ->assertSessionHasErrors('tanggal_selesai');
    }

    public function test_layout_and_transaction_form_do_not_load_or_embed_javascript(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Petugas Bank')
            ->assertDontSee('<script', false)
            ->assertDontSee('jquery', false);

        $this->get('/transaksi/create')
            ->assertOk()
            ->assertDontSee('<script', false)
            ->assertDontSee('onchange=', false)
            ->assertDontSee('fetch(', false);
    }

    private function buatRekening(int $saldo = 0, string $status = 'aktif'): Rekening
    {
        $this->nomorNasabah++;
        $nasabah = Nasabah::create([
            'nis' => 'NIS-'.$this->nomorNasabah,
            'kategori' => 'siswa',
            'nama' => 'Nasabah '.$this->nomorNasabah,
            'kelas' => 'XII RPL 1',
        ]);

        return Rekening::create([
            'nasabah_id' => $nasabah->id,
            'no_rekening' => '100'.str_pad((string) $nasabah->id, 5, '0', STR_PAD_LEFT),
            'saldo' => $saldo,
            'status' => $status,
        ]);
    }

    private function buatTransaksi(
        Rekening $rekening,
        string $jenis,
        int $jumlah,
        string $saldoSebelum,
        string $saldoSesudah
    ): Transaksi {
        return Transaksi::create([
            'rekening_id' => $rekening->id,
            'user_id' => $this->petugas->id,
            'kode_transaksi' => 'TRX-TEST-'.str_pad((string) Transaksi::count() + 1, 4, '0', STR_PAD_LEFT),
            'jenis' => $jenis,
            'jumlah' => $jumlah,
            'saldo_sebelum' => $saldoSebelum,
            'saldo_sesudah' => $saldoSesudah,
            'keterangan' => 'Uji laporan',
        ]);
    }

    private function buatAdmin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }
}
