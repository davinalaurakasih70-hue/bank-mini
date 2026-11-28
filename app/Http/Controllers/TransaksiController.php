<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\BankSetting;
use App\Models\JadwalPiket;
use App\Models\Nasabah;
use App\Models\Rekening;
use App\Models\Transaksi;
use App\Models\TutupKasir;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TransaksiController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'jenis' => ['nullable', 'in:setoran,penarikan'],
            'tanggal_mulai' => ['nullable', 'date_format:Y-m-d'],
            'tanggal_selesai' => ['nullable', 'date_format:Y-m-d'],
            'status' => ['nullable', 'in:sah,dibatalkan'],
            'petugas_id' => ['nullable', 'integer', 'exists:users,id'],
            'nasabah_id' => ['nullable', 'integer', 'exists:nasabahs,id'],
        ]);

        $this->ensureValidDateRange($filters);

        $search = trim($filters['search'] ?? '');
        $query = Transaksi::query()
            ->with(['rekening.nasabah', 'user'])
            ->when(Auth::user()?->isPetugas(), function (Builder $query): void {
                $query->where('user_id', Auth::id());
            })
            ->when($filters['status'] ?? null, function (Builder $query, string $status): void {
                $query->where('status', $status);
            })
            ->when($filters['petugas_id'] ?? null, function (Builder $query, int $petugasId): void {
                $query->where('user_id', $petugasId);
            })
            ->when($filters['nasabah_id'] ?? null, function (Builder $query, int $nasabahId): void {
                $query->whereHas('rekening', fn (Builder $rekeningQuery) => $rekeningQuery->where('nasabah_id', $nasabahId));
            })
            ->when($filters['jenis'] ?? null, function (Builder $query, string $jenis): void {
                $query->where('jenis', $jenis);
            })
            ->when($filters['tanggal_mulai'] ?? null, function (Builder $query, string $tanggalMulai): void {
                $query->where('created_at', '>=', CarbonImmutable::parse($tanggalMulai, 'Asia/Jakarta')->startOfDay()->utc());
            })
            ->when($filters['tanggal_selesai'] ?? null, function (Builder $query, string $tanggalSelesai): void {
                $query->where('created_at', '<=', CarbonImmutable::parse($tanggalSelesai, 'Asia/Jakarta')->endOfDay()->utc());
            })
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('kode_transaksi', 'like', "%{$search}%")
                        ->orWhereHas('rekening', function (Builder $rekeningQuery) use ($search): void {
                            $rekeningQuery->where('no_rekening', 'like', "%{$search}%")
                                ->orWhereHas('nasabah', function (Builder $nasabahQuery) use ($search): void {
                                    $nasabahQuery->where('nama', 'like', "%{$search}%")
                                        ->orWhere('nis', 'like', "%{$search}%");
                                });
                        });
                });
            });

        $transaksi = $query->latest()->paginate(15)->withQueryString();

        return view('transaksi.index', [
            'transaksi' => $transaksi,
            'search' => $search,
            'jenis' => $filters['jenis'] ?? '',
            'status' => $filters['status'] ?? '',
            'tanggalMulai' => $filters['tanggal_mulai'] ?? '',
            'tanggalSelesai' => $filters['tanggal_selesai'] ?? '',
            'petugasId' => $filters['petugas_id'] ?? '',
            'nasabahId' => $filters['nasabah_id'] ?? '',
            'petugasOptions' => Auth::user()?->isAdmin() ? User::query()->where('role', 'petugas')->orderBy('name')->get(['id', 'name', 'nis']) : collect(),
            'nasabahOptions' => Auth::user()?->isAdmin() ? Nasabah::withTrashed()->orderBy('nama')->get(['id', 'nama', 'nis']) : collect(),
        ]);
    }

    public function create(Request $request): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'jenis' => ['nullable', 'in:setoran,penarikan'],
            'rekening_id' => ['nullable', 'integer', 'min:1'],
            'saldo_akhir' => ['nullable', 'boolean'],
        ]);

        $search = trim($validated['search'] ?? '');
        $jenisPilihan = $validated['jenis'] ?? 'setoran';
        $bolehPilihNonaktif = Auth::user()?->isAdmin() && ($validated['saldo_akhir'] ?? false) && $jenisPilihan === 'penarikan';
        $rekeningTerpilih = null;
        $selectionError = null;

        if (isset($validated['rekening_id'])) {
            $rekeningTerpilih = Rekening::query()
                ->with('nasabah')
                ->when(! $bolehPilihNonaktif, function (Builder $query): void {
                    $query->where('status', 'aktif')
                        ->whereHas('nasabah', fn (Builder $nasabahQuery) => $nasabahQuery->whereNull('deleted_at'));
                })
                ->find($validated['rekening_id']);

            if ($rekeningTerpilih === null) {
                $selectionError = 'Rekening tidak ditemukan atau tidak memenuhi status yang diperlukan. Cari dan pilih rekening yang sesuai.';
            }
        }

        $rekening = Rekening::query()
            ->with('nasabah')
            ->when(! $bolehPilihNonaktif, function (Builder $query): void {
                $query->where('status', 'aktif')
                    ->whereHas('nasabah', fn (Builder $nasabahQuery) => $nasabahQuery->whereNull('deleted_at'));
            })
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('no_rekening', 'like', "%{$search}%")
                        ->orWhereHas('nasabah', function (Builder $nasabahQuery) use ($search): void {
                            $nasabahQuery->where('nama', 'like', "%{$search}%")
                                ->orWhere('nis', 'like', "%{$search}%");
                        });
                });
            })
            ->orderBy('no_rekening')
            ->paginate(10)
            ->withQueryString();

        return view('transaksi.create', [
            'rekening' => $rekening,
            'rekeningTerpilih' => $rekeningTerpilih,
            'selectionError' => $selectionError,
            'search' => $search,
            'jenisPilihan' => $jenisPilihan,
            'bolehPilihNonaktif' => (bool) $bolehPilihNonaktif,
            'saldoAkhir' => (bool) ($validated['saldo_akhir'] ?? false),
            'setoranMinimal' => BankSetting::integer('minimum_deposit_amount', 1),
            'saldoMinimal' => BankSetting::integer('minimum_balance_amount', 0),
            'waktuSekarang' => now('Asia/Jakarta'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'rekening_id' => ['required', 'integer', 'exists:rekenings,id'],
            'jenis' => ['required', 'in:setoran,penarikan'],
            'jumlah' => ['required', 'integer', 'min:1', 'max:9999999999999'],
            'keterangan' => ['nullable', 'string', 'max:255'],
            'saldo_akhir' => ['nullable', 'boolean'],
        ]);

        $isAdmin = Auth::user()?->isAdmin() ?? false;
        $isSaldoAkhir = (bool) ($validated['saldo_akhir'] ?? false);

        abort_if($isSaldoAkhir && ! $isAdmin, 403);

        $transaksi = DB::transaction(function () use ($validated, $request, $isAdmin, $isSaldoAkhir): Transaksi {
            $jadwalPiket = $request->attributes->get('jadwal_piket_aktif');

            if (! $isAdmin) {
                if (! $jadwalPiket instanceof JadwalPiket) {
                    abort(403);
                }

                $jadwalTerkunci = JadwalPiket::query()->lockForUpdate()->findOrFail($jadwalPiket->id);

                if ($jadwalTerkunci->user_id !== Auth::id()
                    || $jadwalTerkunci->status !== 'aktif'
                    || $jadwalTerkunci->starts_at > now('Asia/Jakarta')->format('Y-m-d H:i:s')
                    || $jadwalTerkunci->ends_at < now('Asia/Jakarta')->format('Y-m-d H:i:s')) {
                    abort(403);
                }

                if (TutupKasir::query()->where('sesi', $jadwalTerkunci->sesi)->exists()) {
                    throw ValidationException::withMessages([
                        'rekening_id' => 'Sesi ini sudah ditutup. Petugas tidak dapat menambah transaksi setelah tutup kasir dikirim.',
                    ]);
                }
            }

            $rekening = Rekening::query()
                ->with('nasabah')
                ->lockForUpdate()
                ->findOrFail($validated['rekening_id']);

            $nasabahNonaktif = $rekening->nasabah === null || $rekening->nasabah->trashed();
            $isPenarikanSaldoAkhir = $isAdmin
                && $isSaldoAkhir
                && $validated['jenis'] === 'penarikan'
                && $rekening->status === 'nonaktif'
                && $nasabahNonaktif;

            if (! $isPenarikanSaldoAkhir && $rekening->status !== 'aktif') {
                throw ValidationException::withMessages([
                    'rekening_id' => 'Rekening ini berstatus nonaktif dan tidak dapat digunakan untuk transaksi.',
                ]);
            }

            if (! $isPenarikanSaldoAkhir && $nasabahNonaktif) {
                throw ValidationException::withMessages([
                    'rekening_id' => 'Nasabah pada rekening ini sudah dinonaktifkan.',
                ]);
            }

            $saldoSebelum = $this->toMinorUnits((string) $rekening->saldo);
            $jumlah = (int) $validated['jumlah'];
            $jumlahDalamSen = $jumlah * 100;

            if ($validated['jenis'] === 'setoran'
                && $jumlah < (BankSetting::integer('minimum_deposit_amount', 1) ?? 1)) {
                throw ValidationException::withMessages([
                    'jumlah' => 'Nominal setoran belum memenuhi batas setoran minimal Bank Mini.',
                ]);
            }

            if ($isPenarikanSaldoAkhir && $jumlahDalamSen !== $saldoSebelum) {
                throw ValidationException::withMessages([
                    'jumlah' => 'Penarikan saldo akhir harus sama dengan seluruh saldo rekening.',
                ]);
            }

            if ($validated['jenis'] === 'penarikan' && $jumlahDalamSen > $saldoSebelum) {
                throw ValidationException::withMessages([
                    'jumlah' => 'Saldo tidak mencukupi. Saldo saat ini: Rp '.number_format($saldoSebelum / 100, 0, ',', '.'),
                ]);
            }

            $batasTarikHarian = BankSetting::integer('daily_withdrawal_limit_amount', 0) ?? 0;

            if ($validated['jenis'] === 'penarikan' && ! $isPenarikanSaldoAkhir && $batasTarikHarian > 0) {
                $nowJakarta = CarbonImmutable::now('Asia/Jakarta');
                $totalTarikHariIni = Transaksi::query()->where('rekening_id', $rekening->id)
                    ->where('jenis', 'penarikan')->where('status', 'sah')
                    ->whereBetween('created_at', [$nowJakarta->startOfDay()->utc(), $nowJakarta->endOfDay()->utc()])
                    ->get(['jumlah'])->sum(fn (Transaksi $item): int => $this->toMinorUnits((string) $item->jumlah));

                if ($totalTarikHariIni + $jumlahDalamSen > $batasTarikHarian * 100) {
                    throw ValidationException::withMessages([
                        'jumlah' => 'Nominal ini melewati batas tarik harian rekening Rp '.number_format($batasTarikHarian, 0, ',', '.').'.',
                    ]);
                }
            }

            $saldoSesudah = $validated['jenis'] === 'setoran'
                ? $saldoSebelum + $jumlahDalamSen
                : $saldoSebelum - $jumlahDalamSen;

            $saldoMinimal = (BankSetting::integer('minimum_balance_amount', 0) ?? 0) * 100;

            if ($validated['jenis'] === 'penarikan' && ! $isPenarikanSaldoAkhir && $saldoSesudah < $saldoMinimal) {
                throw ValidationException::withMessages([
                    'jumlah' => 'Penarikan harus menyisakan saldo minimal Rp '.number_format($saldoMinimal / 100, 0, ',', '.').'.',
                ]);
            }

            if ($saldoSesudah > 999999999999999) {
                throw ValidationException::withMessages([
                    'jumlah' => 'Saldo rekening melebihi batas penyimpanan yang didukung.',
                ]);
            }

            if ($isSaldoAkhir && ! $isPenarikanSaldoAkhir) {
                throw ValidationException::withMessages([
                    'rekening_id' => 'Penarikan saldo akhir hanya berlaku untuk rekening nasabah nonaktif.',
                ]);
            }

            $rekening->saldo = $this->fromMinorUnits($saldoSesudah);
            $rekening->save();

            $transaksi = Transaksi::create([
                'rekening_id' => $rekening->id,
                'user_id' => Auth::id(),
                'jadwal_piket_id' => $jadwalPiket?->id,
                'kode_transaksi' => 'TRX-'.now()->format('Ymd').'-'.Str::upper((string) Str::uuid()),
                'jenis' => $validated['jenis'],
                'status' => 'sah',
                'jumlah' => $validated['jumlah'],
                'saldo_sebelum' => $this->fromMinorUnits($saldoSebelum),
                'saldo_sesudah' => $this->fromMinorUnits($saldoSesudah),
                'keterangan' => $validated['keterangan']
                    ?? ($validated['jenis'] === 'setoran' ? 'Setoran tabungan' : 'Penarikan tabungan'),
            ]);

            ActivityLog::record(Auth::user(), $isPenarikanSaldoAkhir ? 'penarikan_saldo_akhir' : 'transaksi_'.$validated['jenis'], $request, $transaksi, after: [
                'kode_transaksi' => $transaksi->kode_transaksi,
                'rekening_id' => $rekening->id,
                'jumlah' => $transaksi->jumlah,
                'saldo_sebelum' => $transaksi->saldo_sebelum,
                'saldo_sesudah' => $transaksi->saldo_sesudah,
                'jadwal_piket_id' => $transaksi->jadwal_piket_id,
            ]);

            return $transaksi;
        }, 3);

        return redirect()->route('transaksi.show', $transaksi)
            ->with('success', 'Transaksi berhasil disimpan.');
    }

    public function show(Transaksi $transaksi): View
    {
        abort_unless(Auth::user()?->isAdmin() || $transaksi->user_id === Auth::id(), 403);
        $transaksi->load(['rekening.nasabah', 'user']);

        return view('transaksi.show', compact('transaksi'));
    }

    public function cetakStruk(Transaksi $transaksi): View
    {
        abort_unless(Auth::user()?->isAdmin() || $transaksi->user_id === Auth::id(), 403);
        $transaksi->load(['rekening.nasabah', 'user']);

        return view('transaksi.struk', compact('transaksi'));
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function ensureValidDateRange(array $filters): void
    {
        $tanggalMulai = $filters['tanggal_mulai'] ?? null;
        $tanggalSelesai = $filters['tanggal_selesai'] ?? null;

        if ($tanggalMulai !== null && $tanggalSelesai !== null && $tanggalMulai > $tanggalSelesai) {
            throw ValidationException::withMessages([
                'tanggal_selesai' => 'Tanggal selesai harus sama dengan atau setelah tanggal mulai.',
            ]);
        }
    }

    private function toMinorUnits(string $amount): int
    {
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '0');

        return ((int) $whole * 100) + (int) str_pad(substr($fraction, 0, 2), 2, '0');
    }

    private function fromMinorUnits(int $amount): string
    {
        return intdiv($amount, 100).'.'.str_pad((string) ($amount % 100), 2, '0', STR_PAD_LEFT);
    }
}
