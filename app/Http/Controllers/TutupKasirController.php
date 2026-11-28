<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\JadwalPiket;
use App\Models\Transaksi;
use App\Models\TutupKasir;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TutupKasirController extends Controller
{
    public function index(): View
    {
        $query = TutupKasir::query()->with(['user', 'adminPeninjau', 'penanggungJawabJadwal']);

        if (Auth::user()?->isPetugas()) {
            $query->where('user_id', Auth::id());
        }

        return view('tutup-kasir.index', [
            'tutupKasirs' => $query->latest('dikirim_pada')->paginate(15)->withQueryString(),
            'jadwalPj' => Auth::user()?->isPetugas()
                ? JadwalPiket::query()->where('user_id', Auth::id())
                    ->where('peran', 'penanggung_jawab')
                    ->activeAt(now('Asia/Jakarta')->format('Y-m-d H:i:s'))
                    ->orderBy('starts_at')->get()
                : collect(),
        ]);
    }

    public function create(JadwalPiket $jadwalPiket): View|RedirectResponse
    {
        $this->ensureResponsibleSchedule($jadwalPiket);

        $existing = TutupKasir::query()->where('sesi', $jadwalPiket->sesi)->first();

        if ($existing !== null && $existing->status !== 'perlu_pemeriksaan') {
            return redirect()->route('tutup-kasir.show', $existing)
                ->withErrors(['sesi' => 'Tutup kasir untuk sesi ini sudah dikirim dan tidak dapat diubah.']);
        }

        $ringkasan = $this->calculateSessionTotals($jadwalPiket->sesi);

        return view('tutup-kasir.create', [
            'jadwalPiket' => $jadwalPiket,
            'existing' => $existing,
            ...$ringkasan,
        ]);
    }

    public function store(Request $request, JadwalPiket $jadwalPiket): RedirectResponse
    {
        $validated = $request->validate([
            'saldo_awal_kas' => ['required', 'integer', 'min:0', 'max:9999999999999'],
            'uang_fisik' => ['required', 'integer', 'min:0', 'max:9999999999999'],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ]);

        $tutupKasir = DB::transaction(function () use ($request, $jadwalPiket, $validated): TutupKasir {
            $jadwalPj = JadwalPiket::query()->lockForUpdate()->findOrFail($jadwalPiket->id);
            $this->ensureResponsibleSchedule($jadwalPj);

            $existing = TutupKasir::query()->where('sesi', $jadwalPj->sesi)->lockForUpdate()->first();

            if ($existing !== null && $existing->status !== 'perlu_pemeriksaan') {
                throw ValidationException::withMessages([
                    'sesi' => 'Tutup kasir untuk sesi ini sudah dikirim dan tidak dapat diubah.',
                ]);
            }

            $ringkasan = $this->calculateSessionTotals($jadwalPj->sesi);
            $saldoAwal = (int) $validated['saldo_awal_kas'];
            $uangFisik = (int) $validated['uang_fisik'];
            $kasSeharusnya = ($saldoAwal * 100) + $ringkasan['totalSetor'] - $ringkasan['totalTarik'];
            $selisih = ($uangFisik * 100) - $kasSeharusnya;

            if ($selisih !== 0 && trim($validated['catatan'] ?? '') === '') {
                throw ValidationException::withMessages([
                    'catatan' => 'Catatan wajib diisi jika ditemukan selisih kas.',
                ]);
            }

            $before = $existing?->only([
                'saldo_awal_kas', 'uang_fisik', 'total_setor', 'total_tarik', 'kas_seharusnya', 'selisih', 'catatan', 'status', 'revisi',
            ]);

            $tutupKasir = $existing ?? new TutupKasir;
            $tutupKasir->fill([
                'sesi' => $jadwalPj->sesi,
                'penanggung_jawab_jadwal_id' => $jadwalPj->id,
                'user_id' => Auth::id(),
                'saldo_awal_kas' => $this->fromMinorUnits($saldoAwal * 100),
                'total_setor' => $this->fromMinorUnits($ringkasan['totalSetor']),
                'total_tarik' => $this->fromMinorUnits($ringkasan['totalTarik']),
                'kas_seharusnya' => $this->fromMinorUnits($kasSeharusnya),
                'uang_fisik' => $this->fromMinorUnits($uangFisik * 100),
                'selisih' => $this->fromMinorUnits($selisih),
                'catatan' => $validated['catatan'] ?? null,
                'status' => 'menunggu',
                'catatan_admin' => null,
                'ditinjau_oleh' => null,
                'dikirim_pada' => now(),
                'ditinjau_pada' => null,
                'revisi' => $existing === null ? 0 : $existing->revisi + 1,
            ]);
            $tutupKasir->save();

            ActivityLog::record($request->user(), $existing === null ? 'tutup_kasir_dikirim' : 'tutup_kasir_diperbarui', $request, $tutupKasir, $before, $tutupKasir->only([
                'sesi', 'saldo_awal_kas', 'uang_fisik', 'total_setor', 'total_tarik', 'kas_seharusnya', 'selisih', 'catatan', 'status', 'revisi',
            ]));

            return $tutupKasir;
        }, 3);

        return redirect()->route('tutup-kasir.show', $tutupKasir)
            ->with('success', 'Hasil tutup kasir telah dikirim kepada Admin.');
    }

    public function show(TutupKasir $tutupKasir): View
    {
        abort_unless(Auth::user()?->isAdmin() || $tutupKasir->user_id === Auth::id(), 403);
        $tutupKasir->load(['user', 'adminPeninjau', 'penanggungJawabJadwal']);

        return view('tutup-kasir.show', compact('tutupKasir'));
    }

    public function review(Request $request, TutupKasir $tutupKasir): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:disetujui,perlu_pemeriksaan'],
            'catatan_admin' => ['nullable', 'string', 'max:2000', 'required_if:status,perlu_pemeriksaan'],
        ]);

        DB::transaction(function () use ($request, $tutupKasir, $validated): void {
            $tutupKasirTerkunci = TutupKasir::query()->lockForUpdate()->findOrFail($tutupKasir->id);

            if ($tutupKasirTerkunci->status === 'disetujui') {
                throw ValidationException::withMessages([
                    'status' => 'Tutup kasir yang sudah disetujui tidak dapat diubah.',
                ]);
            }

            $before = $tutupKasirTerkunci->only(['status', 'catatan_admin', 'ditinjau_oleh', 'ditinjau_pada']);
            $tutupKasirTerkunci->status = $validated['status'];
            $tutupKasirTerkunci->catatan_admin = $validated['catatan_admin'] ?? null;
            $tutupKasirTerkunci->ditinjau_oleh = Auth::id();
            $tutupKasirTerkunci->ditinjau_pada = now();
            $tutupKasirTerkunci->save();

            ActivityLog::record($request->user(), 'rekonsiliasi_kas_'.$validated['status'], $request, $tutupKasirTerkunci, $before, $tutupKasirTerkunci->only([
                'status', 'catatan_admin', 'ditinjau_oleh', 'ditinjau_pada',
            ]));
        }, 3);

        return redirect()->route('tutup-kasir.show', $tutupKasir)->with('success', 'Hasil rekonsiliasi telah diperbarui.');
    }

    public function correct(Request $request, TutupKasir $tutupKasir): RedirectResponse
    {
        $validated = $request->validate([
            'uang_fisik' => ['required', 'integer', 'min:0', 'max:9999999999999'],
            'catatan_koreksi' => ['required', 'string', 'min:5', 'max:2000'],
        ]);

        DB::transaction(function () use ($request, $tutupKasir, $validated): void {
            $tutupKasirTerkunci = TutupKasir::query()->lockForUpdate()->findOrFail($tutupKasir->id);

            if ($tutupKasirTerkunci->status !== 'perlu_pemeriksaan') {
                throw ValidationException::withMessages([
                    'uang_fisik' => 'Koreksi kas hanya tersedia setelah Admin meminta pemeriksaan ulang.',
                ]);
            }

            $jadwal = JadwalPiket::query()->findOrFail($tutupKasirTerkunci->penanggung_jawab_jadwal_id);
            $ringkasan = $this->calculateSessionTotals($jadwal->sesi);
            $kasSeharusnya = $this->toMinorUnits((string) $tutupKasirTerkunci->saldo_awal_kas)
                + $ringkasan['totalSetor'] - $ringkasan['totalTarik'];
            $uangFisik = (int) $validated['uang_fisik'] * 100;
            $selisih = $uangFisik - $kasSeharusnya;
            $before = $tutupKasirTerkunci->only([
                'total_setor', 'total_tarik', 'kas_seharusnya', 'uang_fisik', 'selisih', 'catatan_admin', 'revisi',
            ]);
            $tutupKasirTerkunci->fill([
                'total_setor' => $this->fromMinorUnits($ringkasan['totalSetor']),
                'total_tarik' => $this->fromMinorUnits($ringkasan['totalTarik']),
                'kas_seharusnya' => $this->fromMinorUnits($kasSeharusnya),
                'uang_fisik' => $this->fromMinorUnits($uangFisik),
                'selisih' => $this->fromMinorUnits($selisih),
                'catatan_admin' => trim($validated['catatan_koreksi']),
                'ditinjau_oleh' => Auth::id(),
                'ditinjau_pada' => now(),
                'revisi' => $tutupKasirTerkunci->revisi + 1,
            ])->save();

            ActivityLog::record($request->user(), 'tutup_kasir_dikoreksi_admin', $request, $tutupKasirTerkunci, $before, $tutupKasirTerkunci->only([
                'total_setor', 'total_tarik', 'kas_seharusnya', 'uang_fisik', 'selisih', 'catatan_admin', 'ditinjau_oleh', 'ditinjau_pada', 'revisi',
            ]));
        }, 3);

        return redirect()->route('tutup-kasir.show', $tutupKasir)->with('success', 'Koreksi kas tercatat. Rekonsiliasi menunggu persetujuan Admin.');
    }

    /** @return array{totalSetor: int, totalTarik: int, kasSeharusnya: int} */
    private function calculateSessionTotals(string $sesi): array
    {
        $jadwalIds = JadwalPiket::query()->where('sesi', $sesi)->pluck('id');
        $transaksi = Transaksi::query()->whereIn('jadwal_piket_id', $jadwalIds)->get(['jenis', 'jumlah']);
        $totalSetor = $transaksi->where('jenis', 'setoran')->sum(fn (Transaksi $item): int => $this->toMinorUnits((string) $item->jumlah));
        $totalTarik = $transaksi->where('jenis', 'penarikan')->sum(fn (Transaksi $item): int => $this->toMinorUnits((string) $item->jumlah));

        return [
            'totalSetor' => $totalSetor,
            'totalTarik' => $totalTarik,
            'kasSeharusnya' => $totalSetor - $totalTarik,
        ];
    }

    private function ensureResponsibleSchedule(JadwalPiket $jadwalPiket): void
    {
        abort_unless(
            $jadwalPiket->user_id === Auth::id()
                && $jadwalPiket->peran === 'penanggung_jawab'
                && $jadwalPiket->status === 'aktif'
                && $jadwalPiket->starts_at <= now('Asia/Jakarta')->format('Y-m-d H:i:s')
                && $jadwalPiket->ends_at >= now('Asia/Jakarta')->format('Y-m-d H:i:s'),
            403,
        );
    }

    private function toMinorUnits(string $amount): int
    {
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '0');

        return ((int) $whole * 100) + (int) str_pad(substr($fraction, 0, 2), 2, '0');
    }

    private function fromMinorUnits(int $amount): string
    {
        $sign = $amount < 0 ? '-' : '';
        $absoluteAmount = abs($amount);

        return $sign.intdiv($absoluteAmount, 100).'.'
            .str_pad((string) ($absoluteAmount % 100), 2, '0', STR_PAD_LEFT);
    }
}
