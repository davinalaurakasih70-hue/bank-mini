<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\BankSetting;
use App\Models\Nasabah;
use App\Models\Rekening;
use App\Models\Transaksi;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class NasabahController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $search = trim($validated['search'] ?? '');

        $nasabah = Nasabah::query()
            ->withCount('rekenings')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('nama', 'like', "%{$search}%")
                        ->orWhere('nis', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('nasabah.index', compact('nasabah', 'search'));
    }

    public function create(): View
    {
        return view('nasabah.create', [
            'setoranAwal' => BankSetting::integer('initial_deposit_amount'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateNasabah($request);

        $setoranAwal = BankSetting::integer('initial_deposit_amount');

        if ($setoranAwal === null || $setoranAwal < 1) {
            throw ValidationException::withMessages([
                'setoran_awal' => 'Admin harus mengatur nominal setoran awal sebelum nasabah baru dapat didaftarkan.',
            ]);
        }

        DB::transaction(function () use ($validated, $setoranAwal, $request): void {
            $nasabah = Nasabah::create($validated);
            $nomorRekening = '100'.str_pad((string) $nasabah->id, 5, '0', STR_PAD_LEFT);

            $rekening = $nasabah->rekenings()->create([
                'no_rekening' => $nomorRekening,
                'saldo' => '0.00',
                'status' => 'aktif',
            ]);

            $jadwalPiket = $request->attributes->get('jadwal_piket_aktif');
            $rekening->saldo = number_format($setoranAwal, 2, '.', '');
            $rekening->save();

            $transaksi = Transaksi::create([
                'rekening_id' => $rekening->id,
                'user_id' => $request->user()->id,
                'jadwal_piket_id' => $jadwalPiket?->id,
                'kode_transaksi' => 'TRX-'.now()->format('Ymd').'-'.Str::upper((string) Str::uuid()),
                'jenis' => 'setoran',
                'status' => 'sah',
                'jumlah' => number_format($setoranAwal, 2, '.', ''),
                'saldo_sebelum' => '0.00',
                'saldo_sesudah' => number_format($setoranAwal, 2, '.', ''),
                'keterangan' => 'Setoran awal pembukaan rekening',
            ]);

            ActivityLog::record($request->user(), 'nasabah_dibuat', $request, $nasabah, after: [
                'nama' => $nasabah->nama,
                'nis' => $nasabah->nis,
                'kategori' => $nasabah->kategori,
                'rekening_id' => $rekening->id,
                'transaksi_awal_id' => $transaksi->id,
            ]);
            ActivityLog::record($request->user(), 'transaksi_setoran_awal', $request, $transaksi, after: [
                'kode_transaksi' => $transaksi->kode_transaksi,
                'jumlah' => $transaksi->jumlah,
            ]);
        });

        return redirect()->route('nasabah.index')
            ->with('success', 'Nasabah, rekening, dan setoran awal berhasil dicatat.');
    }

    public function show(Nasabah $nasabah): View
    {
        $nasabah->load([
            'rekenings' => fn (HasMany $query) => $query->withCount('transaksis'),
        ]);

        return view('nasabah.show', compact('nasabah'));
    }

    public function edit(Nasabah $nasabah): View
    {
        return view('nasabah.edit', compact('nasabah'));
    }

    public function update(Request $request, Nasabah $nasabah): RedirectResponse
    {
        $before = $nasabah->only(['nis', 'kategori', 'nama', 'kelas', 'alamat', 'no_hp']);
        $nasabah->update($this->validateNasabah($request, $nasabah));
        ActivityLog::record($request->user(), 'nasabah_diedit', $request, $nasabah, $before, $nasabah->only(array_keys($before)));

        return redirect()->route('nasabah.show', $nasabah)
            ->with('success', 'Data nasabah berhasil diperbarui.');
    }

    public function confirmDelete(Nasabah $nasabah): View
    {
        $nasabah->load([
            'rekenings' => fn (HasMany $query) => $query->withCount('transaksis'),
        ]);

        return view('nasabah.confirm-delete', compact('nasabah'));
    }

    public function destroy(Request $request, Nasabah $nasabah): RedirectResponse
    {
        DB::transaction(function () use ($nasabah, $request): void {
            $nasabahTerkunci = Nasabah::query()
                ->lockForUpdate()
                ->findOrFail($nasabah->id);

            $rekenings = Rekening::query()
                ->where('nasabah_id', $nasabahTerkunci->id)
                ->lockForUpdate()
                ->get();

            foreach ($rekenings as $rekening) {
                $rekening->status = 'nonaktif';
                $rekening->save();
            }

            $nasabahTerkunci->delete();
            ActivityLog::record($request->user(), 'nasabah_dinonaktifkan', $request, $nasabahTerkunci, [
                'aktif' => true,
                'saldo_rekening' => $rekenings->sum('saldo'),
            ], [
                'aktif' => false,
            ]);
        });

        return redirect()->route('nasabah.index')
            ->with('success', 'Nasabah dinonaktifkan. Rekening dan seluruh riwayat transaksi tetap tersimpan.');
    }

    public function updateStatus(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:aktif,nonaktif'],
        ]);
        $nasabah = Nasabah::withTrashed()->findOrFail($id);

        DB::transaction(function () use ($request, $validated, $nasabah): void {
            $nasabahTerkunci = Nasabah::withTrashed()->lockForUpdate()->findOrFail($nasabah->id);
            $sebelumnyaAktif = ! $nasabahTerkunci->trashed();
            $rekenings = Rekening::query()->where('nasabah_id', $nasabahTerkunci->id)
                ->lockForUpdate()->get();

            if ($validated['status'] === 'nonaktif') {
                if (! $nasabahTerkunci->trashed()) {
                    $nasabahTerkunci->delete();
                }

                foreach ($rekenings as $rekening) {
                    $rekening->status = 'nonaktif';
                    $rekening->save();
                }
            } elseif ($nasabahTerkunci->trashed()) {
                $nasabahTerkunci->restore();
            }

            ActivityLog::record($request->user(), 'status_nasabah_diubah', $request, $nasabahTerkunci, [
                'status' => $sebelumnyaAktif ? 'aktif' : 'nonaktif',
            ], [
                'status' => $validated['status'],
            ]);
        });

        return redirect()->route('nasabah.index')
            ->with('success', 'Status nasabah berhasil diperbarui. Saldo dan riwayat transaksi tetap tersimpan.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateNasabah(Request $request, ?Nasabah $nasabah = null): array
    {
        $nomorIdentitasRule = Rule::unique('nasabahs', 'nis');

        if ($nasabah !== null) {
            $nomorIdentitasRule->ignore($nasabah->id);
        }

        return $request->validate([
            'nis' => ['required', 'string', 'max:255', $nomorIdentitasRule],
            'kategori' => ['required', 'in:siswa,guru'],
            'nama' => ['required', 'string', 'max:255'],
            'kelas' => ['required_if:kategori,siswa', 'nullable', 'string', 'max:30'],
            'alamat' => ['nullable', 'string'],
            'no_hp' => ['nullable', 'string', 'max:20'],
        ]);
    }
}
