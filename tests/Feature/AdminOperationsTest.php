<?php

namespace Tests\Feature;

use App\Models\JadwalPiket;
use App\Models\Nasabah;
use App\Models\Rekening;
use App\Models\Transaksi;
use App\Models\TutupKasir;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminOperationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_a_petugas_account_with_one_time_initial_credentials(): void
    {
        $admin = $this->buatAdmin();

        $response = $this->actingAs($admin)->post('/admin/petugas', [
            'name' => 'Alya Petugas',
            'nis' => 'PET-0001',
            'kelas' => 'XI RPL 1',
        ]);

        $petugas = User::query()->where('nis', 'PET-0001')->firstOrFail();
        $response->assertRedirect('/admin/petugas/'.$petugas->id)
            ->assertSessionHas('generatedCredentials', fn (array $credentials): bool => $credentials['username'] === 'PET-0001'
                && $credentials['password'] !== ''
                && $credentials['password'] !== 'password');
        $this->assertSame('petugas', $petugas->role);
        $this->assertTrue($petugas->must_change_password);
        $this->assertNotSame('password', $petugas->password);
        $this->assertDatabaseHas('activity_logs', ['activity' => 'petugas_dibuat', 'user_id' => $admin->id]);
    }

    public function test_csv_import_reports_duplicate_rows_and_creates_unique_temporary_passwords(): void
    {
        $admin = $this->buatAdmin();
        $file = UploadedFile::fake()->createWithContent(
            'petugas.csv',
            "Nama,NIS,Kelas\nAlya,CSV-001,XI RPL 1\nDavina,CSV-002,XI RPL 2\nAlya Duplikat,CSV-001,XI RPL 1\nTanpa NIS,,XI RPL 1\n",
        );

        $response = $this->actingAs($admin)->post('/admin/petugas/import', ['file' => $file]);

        $response->assertRedirect('/admin/petugas')->assertSessionHas('importResult', function (array $result): bool {
            return $result['berhasil'] === 2
                && $result['gagal'] === 2
                && count($result['credentials']) === 2
                && $result['credentials'][0]['password'] !== $result['credentials'][1]['password'];
        });
        $this->assertDatabaseCount('users', 3);
        $this->assertDatabaseHas('users', ['nis' => 'CSV-001', 'username' => 'CSV-001', 'must_change_password' => 1]);
        $this->assertDatabaseHas('users', ['nis' => 'CSV-002', 'username' => 'CSV-002', 'must_change_password' => 1]);
    }

    public function test_admin_schedule_creation_assigns_one_cash_lead_and_rejects_overlaps(): void
    {
        $admin = $this->buatAdmin();
        $lead = $this->buatPetugas('JAD-001');
        $assistant = $this->buatPetugas('JAD-002');
        $start = now('Asia/Jakarta')->addDays(2)->setTime(8, 0);
        $end = $start->copy()->addHours(2);
        $dataJadwal = [
            'nama_sesi' => 'Piket Jumat Pagi',
            'starts_at' => $start->format('Y-m-d\TH:i'),
            'ends_at' => $end->format('Y-m-d\TH:i'),
            'penanggung_jawab_id' => $lead->id,
            'pendamping_ids' => [$assistant->id],
        ];

        $this->actingAs($admin)->post('/admin/jadwal-piket', $dataJadwal)
            ->assertRedirect('/admin/jadwal-piket');

        $sesi = JadwalPiket::query()->value('sesi');
        $this->assertSame(2, JadwalPiket::query()->where('sesi', $sesi)->where('status', 'aktif')->count());
        $this->assertSame(1, JadwalPiket::query()->where('sesi', $sesi)->where('peran', 'penanggung_jawab')->count());
        $this->assertSame($sesi, JadwalPiket::query()->where('sesi', $sesi)->where('peran', 'penanggung_jawab')->value('penanggung_jawab_sesi'));

        $dataJadwal['nama_sesi'] = 'Jadwal bentrok';
        $dataJadwal['penanggung_jawab_id'] = $assistant->id;
        $dataJadwal['pendamping_ids'] = [];
        $this->post('/admin/jadwal-piket', $dataJadwal)->assertSessionHasErrors('starts_at');
        $this->assertSame(2, JadwalPiket::query()->where('status', 'aktif')->count());
        $this->assertDatabaseHas('activity_logs', ['activity' => 'jadwal_piket_dibuat', 'user_id' => $admin->id]);
    }

    public function test_admin_cancellation_keeps_schedule_record_but_removes_operational_access(): void
    {
        $admin = $this->buatAdmin();
        $petugas = $this->buatPetugas('JAD-003');
        $jadwal = $this->buatJadwal($petugas, 'Piket yang dibatalkan', now('Asia/Jakarta')->copy()->subHour(), now('Asia/Jakarta')->copy()->addHour());

        $this->actingAs($admin)->patch('/admin/jadwal-piket/'.$jadwal->sesi.'/batal')
            ->assertRedirect('/admin/jadwal-piket');

        $this->assertDatabaseHas('jadwal_pikets', ['id' => $jadwal->id, 'status' => 'dibatalkan']);
        $this->actingAs($petugas->fresh())->get('/nasabah')->assertRedirect('/');
    }

    public function test_cash_close_calculates_reversal_aware_session_totals_and_freezes_petugas_transactions(): void
    {
        $admin = $this->buatAdmin();
        $petugas = $this->buatPetugas('KAS-001');
        $jadwal = $this->buatJadwal($petugas, 'Piket Kasir Uji', now('Asia/Jakarta')->copy()->subHour(), now('Asia/Jakarta')->copy()->addHour());
        $rekening = $this->buatRekening(8000);
        $this->buatTransaksi($rekening, $petugas, $jadwal, 'TRX-KAS-SETOR', 'setoran', 10000);
        $this->buatTransaksi($rekening, $petugas, $jadwal, 'TRX-KAS-TARIK', 'penarikan', 2000);

        $response = $this->actingAs($petugas->fresh())->post('/tutup-kasir/'.$jadwal->id, [
            'saldo_awal_kas' => 50000,
            'uang_fisik' => 58000,
        ]);
        $tutupKasir = TutupKasir::query()->firstOrFail();
        $response->assertRedirect('/tutup-kasir/hasil/'.$tutupKasir->id);
        $this->assertSame('58000.00', $tutupKasir->kas_seharusnya);
        $this->assertSame('10000.00', $tutupKasir->total_setor);
        $this->assertSame('2000.00', $tutupKasir->total_tarik);
        $this->assertSame('0.00', $tutupKasir->selisih);

        $this->post('/transaksi', [
            'rekening_id' => $rekening->id,
            'jenis' => 'setoran',
            'jumlah' => 1000,
        ])->assertSessionHasErrors('rekening_id');
        $this->assertDatabaseCount('transaksis', 2);

        $this->actingAs($admin)->post('/admin/tutup-kasir/'.$tutupKasir->id.'/review', [
            'status' => 'disetujui',
        ])->assertRedirect('/tutup-kasir/hasil/'.$tutupKasir->id);
        $this->assertDatabaseHas('tutup_kasirs', ['id' => $tutupKasir->id, 'status' => 'disetujui', 'ditinjau_oleh' => $admin->id]);
        $this->assertDatabaseHas('activity_logs', ['activity' => 'rekonsiliasi_kas_disetujui', 'user_id' => $admin->id]);
    }

    public function test_cash_difference_requires_a_note_and_petugas_cannot_read_global_activity(): void
    {
        $petugas = $this->buatPetugas('KAS-002');
        $jadwal = $this->buatJadwal($petugas, 'Piket Selisih', now('Asia/Jakarta')->copy()->subHour(), now('Asia/Jakarta')->copy()->addHour());

        $this->actingAs($petugas->fresh())->post('/tutup-kasir/'.$jadwal->id, [
            'saldo_awal_kas' => 50000,
            'uang_fisik' => 49900,
        ])->assertSessionHasErrors('catatan');
        $this->assertDatabaseCount('tutup_kasirs', 0);
        $this->get('/admin/aktivitas')->assertForbidden();
    }

    public function test_reversal_after_cash_close_recalculates_cash_and_requires_audited_correction(): void
    {
        $admin = $this->buatAdmin();
        $petugas = $this->buatPetugas('KAS-003');
        $jadwal = $this->buatJadwal($petugas, 'Piket Koreksi', now('Asia/Jakarta')->copy()->subHour(), now('Asia/Jakarta')->copy()->addHour());
        $rekening = $this->buatRekening(10000);
        $this->buatTransaksi($rekening, $petugas, $jadwal, 'TRX-KOREKSI-ASLI', 'setoran', 10000);

        $this->actingAs($petugas)->post('/tutup-kasir/'.$jadwal->id, [
            'saldo_awal_kas' => 50000,
            'uang_fisik' => 60000,
        ])->assertRedirect();
        $tutupKasir = TutupKasir::query()->firstOrFail();

        $this->actingAs($admin)->post('/admin/transaksi/'.$this->transaksiId('TRX-KOREKSI-ASLI').'/reversal', [
            'alasan' => 'Nominal setoran salah',
        ])->assertRedirect();

        $reversal = Transaksi::query()->where('reversal_of_id', $this->transaksiId('TRX-KOREKSI-ASLI'))->firstOrFail();
        $this->assertSame($jadwal->id, $reversal->jadwal_piket_id);
        $tutupKasir->refresh();
        $this->assertSame('10000.00', $tutupKasir->total_setor);
        $this->assertSame('10000.00', $tutupKasir->total_tarik);
        $this->assertSame('50000.00', $tutupKasir->kas_seharusnya);
        $this->assertSame('10000.00', $tutupKasir->selisih);
        $this->assertSame('perlu_pemeriksaan', $tutupKasir->status);
        $this->assertSame(1, $tutupKasir->revisi);

        $this->post('/admin/tutup-kasir/'.$tutupKasir->id.'/koreksi', [
            'uang_fisik' => 50000,
            'catatan_koreksi' => 'Hitung ulang kas setelah reversal',
        ])->assertRedirect();
        $tutupKasir->refresh();
        $this->assertSame('0.00', $tutupKasir->selisih);
        $this->assertSame('50000.00', $tutupKasir->uang_fisik);
        $this->assertSame(2, $tutupKasir->revisi);
        $this->assertDatabaseHas('activity_logs', [
            'activity' => 'tutup_kasir_dikoreksi_admin',
            'subject_id' => $tutupKasir->id,
        ]);
    }

    private function transaksiId(string $kode): int
    {
        return (int) Transaksi::query()->where('kode_transaksi', $kode)->value('id');
    }

    private function buatAdmin(): User
    {
        return User::factory()->create(['role' => 'admin'])->fresh();
    }

    private function buatPetugas(string $nis): User
    {
        return User::factory()->create(['nis' => $nis, 'username' => $nis])->fresh();
    }

    private function buatJadwal(User $petugas, string $namaSesi, $mulai, $selesai): JadwalPiket
    {
        return JadwalPiket::create([
            'user_id' => $petugas->id,
            'sesi' => 'PIT-'.Str::upper((string) Str::uuid()),
            'nama_sesi' => $namaSesi,
            'starts_at' => $mulai->format('Y-m-d H:i:s'),
            'ends_at' => $selesai->format('Y-m-d H:i:s'),
            'peran' => 'penanggung_jawab',
            'status' => 'aktif',
        ]);
    }

    private function buatRekening(int $saldo): Rekening
    {
        $nasabah = Nasabah::create([
            'nis' => 'NAS-'.Str::upper(Str::random(10)),
            'kategori' => 'siswa',
            'nama' => 'Nasabah Kas',
            'kelas' => 'XI RPL 1',
        ]);

        return Rekening::create([
            'nasabah_id' => $nasabah->id,
            'no_rekening' => '100'.str_pad((string) $nasabah->id, 5, '0', STR_PAD_LEFT),
            'saldo' => $saldo,
            'status' => 'aktif',
        ]);
    }

    private function buatTransaksi(Rekening $rekening, User $petugas, JadwalPiket $jadwal, string $kode, string $jenis, int $jumlah): void
    {
        Transaksi::create([
            'rekening_id' => $rekening->id,
            'user_id' => $petugas->id,
            'jadwal_piket_id' => $jadwal->id,
            'kode_transaksi' => $kode,
            'jenis' => $jenis,
            'status' => 'sah',
            'jumlah' => $jumlah,
            'saldo_sebelum' => '0.00',
            'saldo_sesudah' => number_format($jumlah, 2, '.', ''),
        ]);
    }
}
