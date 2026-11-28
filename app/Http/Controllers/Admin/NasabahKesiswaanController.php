<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\BankSetting;
use App\Models\Nasabah;
use App\Models\Rekening;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class NasabahKesiswaanController extends Controller
{
    public function index(): View
    {
        $kelas = Nasabah::query()->where('kategori', 'siswa')
            ->select('kelas')
            ->selectRaw('COUNT(*) as jumlah_siswa')
            ->groupBy('kelas')->orderBy('kelas')->get();
        $siswaNonaktif = Nasabah::onlyTrashed()->where('kategori', 'siswa')
            ->with('rekenings')->orderBy('kelas')->orderBy('nama')->paginate(25);

        return view('admin.nasabah.kesiswaan', compact('kelas', 'siswaNonaktif'));
    }

    public function promote(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kelas_asal' => ['required', 'string', 'max:30'],
            'kelas_baru' => ['required', 'string', 'max:30', 'different:kelas_asal'],
        ]);

        $jumlahSiswa = DB::transaction(function () use ($request, $validated): int {
            $siswa = Nasabah::query()->where('kategori', 'siswa')->where('kelas', $validated['kelas_asal'])
                ->orderBy('id')->lockForUpdate()->get();

            if ($siswa->isEmpty()) {
                throw ValidationException::withMessages(['kelas_asal' => 'Tidak ditemukan siswa aktif pada kelas yang dipilih.']);
            }

            foreach ($siswa as $nasabah) {
                $nasabah->kelas = trim($validated['kelas_baru']);
                $nasabah->save();
            }

            ActivityLog::record($request->user(), 'kenaikan_kelas_massal', $request, after: [
                'kelas_asal' => $validated['kelas_asal'],
                'kelas_baru' => trim($validated['kelas_baru']),
                'jumlah_siswa' => $siswa->count(),
                'nasabah_ids' => $siswa->modelKeys(),
            ]);

            return $siswa->count();
        }, 3);

        return redirect()->route('admin.nasabah.kesiswaan')->with('success', $jumlahSiswa.' data siswa diperbarui ke kelas '.trim($validated['kelas_baru']).'.');
    }

    public function graduate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kelas' => ['required', 'string', 'max:30'],
            'konfirmasi' => ['required', 'accepted'],
        ]);

        $result = DB::transaction(function () use ($request, $validated): array {
            $siswa = Nasabah::query()->where('kategori', 'siswa')->where('kelas', $validated['kelas'])
                ->orderBy('id')->lockForUpdate()->get();

            if ($siswa->isEmpty()) {
                throw ValidationException::withMessages(['kelas' => 'Tidak ditemukan siswa aktif pada kelas yang dipilih.']);
            }

            $rekenings = Rekening::query()->whereIn('nasabah_id', $siswa->modelKeys())
                ->orderBy('id')->lockForUpdate()->get();
            $saldoTersisa = $rekenings->sum(fn (Rekening $rekening): int => $this->toMinorUnits((string) $rekening->saldo));

            foreach ($rekenings as $rekening) {
                $rekening->status = 'nonaktif';
                $rekening->save();
            }

            foreach ($siswa as $nasabah) {
                $nasabah->delete();
            }

            ActivityLog::record($request->user(), 'kelulusan_siswa_massal', $request, after: [
                'kelas' => $validated['kelas'],
                'jumlah_siswa' => $siswa->count(),
                'saldo_tersisa' => $this->fromMinorUnits($saldoTersisa),
                'rekening_ids' => $rekenings->modelKeys(),
                'nasabah_ids' => $siswa->modelKeys(),
            ]);

            return [
                'jumlah' => $siswa->count(),
                'jumlah_rekening' => $rekenings->count(),
                'saldo' => $this->fromMinorUnits($saldoTersisa),
            ];
        }, 3);

        return redirect()->route('admin.nasabah.kesiswaan')->with('success', $result['jumlah'].' siswa dinonaktifkan dan '.$result['jumlah_rekening'].' rekening dinonaktifkan. Saldo tersisa Rp '.number_format((float) $result['saldo'], 0, ',', '.').' tetap tersimpan untuk peninjauan Admin.');
    }

    public function review(Request $request): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $search = trim($validated['search'] ?? '');
        $cutoffUtc = CarbonImmutable::now('Asia/Jakarta')
            ->subMonths(BankSetting::integer('inactive_review_months', 6) ?? 6)
            ->utc()->format('Y-m-d H:i:s');
        $latestPerAccount = DB::table('transaksis')->select('rekening_id')
            ->selectRaw('MAX(created_at) as transaksi_terakhir_pada')
            ->where('status', 'sah')->groupBy('rekening_id');

        $nasabah = DB::table('nasabahs')
            ->leftJoin('rekenings', 'rekenings.nasabah_id', '=', 'nasabahs.id')
            ->leftJoinSub($latestPerAccount, 'transaksi_terakhir', 'transaksi_terakhir.rekening_id', '=', 'rekenings.id')
            ->whereNull('nasabahs.deleted_at')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('nasabahs.nama', 'like', "%{$search}%")
                        ->orWhere('nasabahs.nis', 'like', "%{$search}%")
                        ->orWhere('nasabahs.kelas', 'like', "%{$search}%");
                });
            })
            ->select([
                'nasabahs.id', 'nasabahs.nama', 'nasabahs.nis', 'nasabahs.kategori', 'nasabahs.kelas',
                'transaksi_terakhir.transaksi_terakhir_pada',
            ])
            ->selectRaw('COALESCE(SUM(rekenings.saldo), 0) as total_saldo')
            ->groupBy('nasabahs.id', 'nasabahs.nama', 'nasabahs.nis', 'nasabahs.kategori', 'nasabahs.kelas', 'transaksi_terakhir.transaksi_terakhir_pada')
            ->havingRaw('(MAX(transaksi_terakhir.transaksi_terakhir_pada) < ? OR MAX(transaksi_terakhir.transaksi_terakhir_pada) IS NULL)', [$cutoffUtc])
            ->orderBy('transaksi_terakhir.transaksi_terakhir_pada')->orderBy('nasabahs.nama')
            ->paginate(25)->withQueryString();

        return view('admin.nasabah.review', [
            'nasabah' => $nasabah,
            'search' => $search,
            'reviewMonths' => BankSetting::integer('inactive_review_months', 6) ?? 6,
            'cutoff' => CarbonImmutable::parse($cutoffUtc, 'UTC')->setTimezone('Asia/Jakarta'),
        ]);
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
