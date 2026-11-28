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

class NasabahTest extends TestCase
{
    use RefreshDatabase;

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
            'sesi' => 'UJI-NASABAH-1',
            'nama_sesi' => 'Sesi Uji Nasabah',
            'starts_at' => $waktuSekarang->copy()->subHour()->format('Y-m-d H:i:s'),
            'ends_at' => $waktuSekarang->copy()->addHour()->format('Y-m-d H:i:s'),
            'peran' => 'penanggung_jawab',
        ]);
        BankSetting::create(['key' => 'initial_deposit_amount', 'value' => '5000']);
        BankSetting::create(['key' => 'minimum_deposit_amount', 'value' => '1000']);
        BankSetting::create(['key' => 'minimum_balance_amount', 'value' => '0']);

        $this->actingAs($this->petugas);
    }

    public function test_can_view_nasabah_index_and_search_by_name_or_identity(): void
    {
        Nasabah::create([
            'nis' => '12345',
            'kategori' => 'siswa',
            'nama' => 'Budi Santoso',
            'kelas' => 'XII RPL 1',
        ]);

        $this->get('/nasabah')
            ->assertOk()
            ->assertSee('Data Nasabah')
            ->assertSee('Budi Santoso');

        $this->get('/nasabah?search=12345')
            ->assertOk()
            ->assertSee('Budi Santoso');
    }

    public function test_can_create_student_and_automatically_create_one_active_account(): void
    {
        $response = $this->post('/nasabah', [
            'nis' => '12345',
            'kategori' => 'siswa',
            'nama' => 'Budi Santoso',
            'kelas' => 'XII RPL 1',
            'alamat' => 'Jl. Merdeka No. 1',
            'no_hp' => '08123456789',
        ]);

        $response->assertRedirect('/nasabah');
        $nasabah = Nasabah::where('nis', '12345')->firstOrFail();
        $this->assertDatabaseHas('rekenings', [
            'nasabah_id' => $nasabah->id,
            'no_rekening' => '10000001',
            'saldo' => '5000.00',
            'status' => 'aktif',
        ]);
        $this->assertDatabaseHas('transaksis', [
            'rekening_id' => $nasabah->rekenings()->firstOrFail()->id,
            'jenis' => 'setoran',
            'jumlah' => '5000.00',
            'saldo_sebelum' => '0.00',
            'saldo_sesudah' => '5000.00',
            'user_id' => $this->petugas->id,
        ]);
    }

    public function test_can_create_teacher_without_class_and_with_optional_phone(): void
    {
        $this->post('/nasabah', [
            'nis' => 'NIP-7788',
            'kategori' => 'guru',
            'nama' => 'Dewi Guru',
            'kelas' => '',
            'no_hp' => '',
        ])->assertRedirect('/nasabah');

        $nasabah = Nasabah::where('nis', 'NIP-7788')->firstOrFail();
        $this->assertSame('guru', $nasabah->kategori);
        $this->assertNull($nasabah->kelas);
        $this->assertNull($nasabah->no_hp);
        $this->assertSame(1, $nasabah->rekenings()->count());
    }

    public function test_student_requires_a_class_and_identity_must_be_unique(): void
    {
        $this->post('/nasabah', [
            'nis' => '12345',
            'kategori' => 'siswa',
            'nama' => 'Tanpa Kelas',
        ])->assertSessionHasErrors(['kelas']);

        Nasabah::create([
            'nis' => '12345',
            'kategori' => 'siswa',
            'nama' => 'Budi Santoso',
            'kelas' => 'XII RPL 1',
        ]);

        $this->post('/nasabah', [
            'nis' => '12345',
            'kategori' => 'guru',
            'nama' => 'Dewi Guru',
        ])->assertSessionHasErrors(['nis']);
    }

    public function test_can_update_and_view_nasabah_details(): void
    {
        $nasabah = Nasabah::create([
            'nis' => '12345',
            'kategori' => 'siswa',
            'nama' => 'Budi Santoso',
            'kelas' => 'XII RPL 1',
        ]);

        $this->put('/nasabah/'.$nasabah->id, [
            'nis' => '12345',
            'kategori' => 'guru',
            'nama' => 'Budi Santoso Updated',
            'kelas' => '',
        ])->assertRedirect('/nasabah/'.$nasabah->id);

        $this->assertDatabaseHas('nasabahs', [
            'id' => $nasabah->id,
            'kategori' => 'guru',
            'nama' => 'Budi Santoso Updated',
            'kelas' => null,
        ]);

        $this->get('/nasabah/'.$nasabah->id)
            ->assertOk()
            ->assertSee('Budi Santoso Updated')
            ->assertSee('Rekening Nasabah');
    }

    public function test_deleting_a_customer_deactivates_it_and_preserves_account_and_transaction_history(): void
    {
        $nasabah = Nasabah::create([
            'nis' => '12345',
            'kategori' => 'siswa',
            'nama' => 'Budi Santoso',
            'kelas' => 'XII RPL 1',
        ]);
        $rekening = Rekening::create([
            'nasabah_id' => $nasabah->id,
            'no_rekening' => '10000001',
            'saldo' => '5000.00',
            'status' => 'aktif',
        ]);
        $transaksi = Transaksi::create([
            'rekening_id' => $rekening->id,
            'kode_transaksi' => 'TRX-TEST-0001',
            'jenis' => 'setoran',
            'jumlah' => '5000.00',
            'saldo_sebelum' => '0.00',
            'saldo_sesudah' => '5000.00',
        ]);

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get('/nasabah/'.$nasabah->id.'/konfirmasi-hapus')
            ->assertOk()
            ->assertSee('riwayat transaksi akan tetap tersimpan');

        $this->delete('/nasabah/'.$nasabah->id)->assertRedirect('/nasabah');

        $this->assertSoftDeleted('nasabahs', ['id' => $nasabah->id]);
        $this->assertDatabaseHas('rekenings', [
            'id' => $rekening->id,
            'saldo' => '5000.00',
            'status' => 'nonaktif',
        ]);
        $this->assertDatabaseHas('transaksis', [
            'id' => $transaksi->id,
            'kode_transaksi' => 'TRX-TEST-0001',
            'saldo_sebelum' => '0.00',
            'saldo_sesudah' => '5000.00',
        ]);
    }
}
