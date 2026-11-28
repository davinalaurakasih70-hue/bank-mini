<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Rekening;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RekeningController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:aktif,nonaktif'],
        ]);

        $search = trim($validated['search'] ?? '');
        $status = $validated['status'] ?? 'aktif';
        $jumlahRekeningAktif = Rekening::query()->where('status', 'aktif')->count();
        $jumlahRekeningNonaktif = Rekening::query()->where('status', 'nonaktif')->count();

        $rekenings = Rekening::query()
            ->with('nasabah')
            ->where('status', $status)
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('no_rekening', 'like', "%{$search}%")
                        ->orWhereHas('nasabah', function (Builder $nasabahQuery) use ($search): void {
                            $nasabahQuery->where('nama', 'like', "%{$search}%")
                                ->orWhere('nis', 'like', "%{$search}%");
                        });
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('rekening.index', compact(
            'rekenings',
            'search',
            'status',
            'jumlahRekeningAktif',
            'jumlahRekeningNonaktif'
        ));
    }

    public function show(Rekening $rekening): View
    {
        $rekening->load('nasabah');

        if (request()->user()?->isPetugas()) {
            return view('rekening.petugas-show', compact('rekening'));
        }

        $transaksi = $rekening->transaksis()
            ->with('user')
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('rekening.show', compact('rekening', 'transaksi'));
    }

    public function bukuTabungan(Rekening $rekening): View
    {
        $rekening->load('nasabah');
        $transaksi = $rekening->transaksis()->oldest('created_at')->orderBy('id')->get();

        return view('rekening.buku-tabungan', [
            'rekening' => $rekening,
            'transaksi' => $transaksi,
            'dicetakPada' => now('Asia/Jakarta'),
            'pengguna' => Auth::user(),
        ]);
    }

    public function updateStatus(Request $request, Rekening $rekening): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:aktif,nonaktif'],
        ]);

        DB::transaction(function () use ($rekening, $validated, $request): void {
            $rekeningTerkunci = Rekening::query()
                ->with('nasabah')
                ->lockForUpdate()
                ->findOrFail($rekening->id);

            if ($validated['status'] === 'aktif'
                && ($rekeningTerkunci->nasabah === null || $rekeningTerkunci->nasabah->trashed())) {
                throw ValidationException::withMessages([
                    'status' => 'Rekening nasabah yang sudah dinonaktifkan tidak dapat diaktifkan kembali.',
                ]);
            }

            $statusSebelumnya = $rekeningTerkunci->status;
            $rekeningTerkunci->status = $validated['status'];

            if ($validated['status'] === 'aktif') {
                $rekeningTerkunci->is_closed = false;
            }

            $rekeningTerkunci->save();

            ActivityLog::record($request->user(), 'status_rekening_diubah', $request, $rekeningTerkunci, [
                'status' => $statusSebelumnya,
                'saldo' => $rekeningTerkunci->getOriginal('saldo'),
            ], [
                'status' => $rekeningTerkunci->status,
                'saldo' => $rekeningTerkunci->saldo,
            ]);
        });

        return redirect()->route('rekening.show', $rekening)
            ->with('success', 'Status rekening berhasil diperbarui. Saldo dan riwayat transaksi tetap tersimpan.');
    }

    public function close(Request $request, Rekening $rekening): RedirectResponse
    {
        DB::transaction(function () use ($rekening, $request): void {
            $rekeningTerkunci = Rekening::query()->lockForUpdate()->findOrFail($rekening->id);

            if ((float) $rekeningTerkunci->saldo !== 0.0) {
                throw ValidationException::withMessages([
                    'rekening' => 'Rekening hanya dapat ditutup setelah saldonya mencapai Rp0 melalui transaksi resmi.',
                ]);
            }

            if ($rekeningTerkunci->is_closed) {
                throw ValidationException::withMessages([
                    'rekening' => 'Rekening ini sudah ditutup.',
                ]);
            }

            $before = $rekeningTerkunci->only(['status', 'is_closed', 'saldo']);
            $rekeningTerkunci->status = 'nonaktif';
            $rekeningTerkunci->is_closed = true;
            $rekeningTerkunci->save();

            ActivityLog::record($request->user(), 'rekening_ditutup', $request, $rekeningTerkunci, $before, $rekeningTerkunci->only([
                'status', 'is_closed', 'saldo',
            ]));
        });

        return redirect()->route('rekening.show', $rekening)->with('success', 'Rekening ditutup tanpa menghapus saldo maupun riwayat transaksi.');
    }
}
