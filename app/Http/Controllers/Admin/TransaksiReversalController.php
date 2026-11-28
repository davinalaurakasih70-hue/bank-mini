<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\JadwalPiket;
use App\Models\Rekening;
use App\Models\Transaksi;
use App\Models\TutupKasir;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TransaksiReversalController extends Controller
{
    public function create(Transaksi $transaksi): View
    {
        abort_if($transaksi->reversal_of_id !== null || $transaksi->status !== 'sah', 404);

        $transaksi->load(['rekening.nasabah', 'user']);

        return view('admin.transaksi.reversal', compact('transaksi'));
    }

    public function store(Request $request, Transaksi $transaksi): RedirectResponse
    {
        $validated = $request->validate([
            'alasan' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        $reversal = DB::transaction(function () use ($request, $transaksi, $validated): Transaksi {
            $transaksiAsli = Transaksi::query()->lockForUpdate()->findOrFail($transaksi->id);

            if ($transaksiAsli->status !== 'sah'
                || $transaksiAsli->reversal_of_id !== null
                || $transaksiAsli->reversed_by_id !== null) {
                throw ValidationException::withMessages([
                    'alasan' => 'Transaksi ini sudah dibatalkan atau tidak dapat direversal.',
                ]);
            }

            $jadwalPiket = $transaksiAsli->jadwal_piket_id === null
                ? null
                : JadwalPiket::query()->lockForUpdate()->findOrFail($transaksiAsli->jadwal_piket_id);
            $rekening = Rekening::query()->lockForUpdate()->findOrFail($transaksiAsli->rekening_id);
            $saldoSebelum = $this->toMinorUnits((string) $rekening->saldo);
            $jumlah = $this->toMinorUnits((string) $transaksiAsli->jumlah);
            $jenisReversal = $transaksiAsli->jenis === 'setoran' ? 'penarikan' : 'setoran';

            if ($jenisReversal === 'penarikan' && $saldoSebelum < $jumlah) {
                throw ValidationException::withMessages([
                    'alasan' => 'Saldo saat ini tidak mencukupi untuk membalikkan setoran tersebut. Rekening memerlukan pemeriksaan manual.',
                ]);
            }

            $saldoSesudah = $jenisReversal === 'setoran'
                ? $saldoSebelum + $jumlah
                : $saldoSebelum - $jumlah;

            if ($saldoSesudah > 999999999999999) {
                throw ValidationException::withMessages([
                    'alasan' => 'Saldo setelah reversal melebihi batas penyimpanan.',
                ]);
            }

            $rekening->saldo = $this->fromMinorUnits($saldoSesudah);
            $rekening->save();

            $reversal = Transaksi::create([
                'rekening_id' => $rekening->id,
                'user_id' => $request->user()->id,
                'jadwal_piket_id' => $transaksiAsli->jadwal_piket_id,
                'kode_transaksi' => 'REV-'.now()->format('Ymd').'-'.Str::upper((string) Str::uuid()),
                'jenis' => $jenisReversal,
                'status' => 'sah',
                'jumlah' => $this->fromMinorUnits($jumlah),
                'saldo_sebelum' => $this->fromMinorUnits($saldoSebelum),
                'saldo_sesudah' => $this->fromMinorUnits($saldoSesudah),
                'keterangan' => 'Reversal '.$transaksiAsli->kode_transaksi.' — '.$validated['alasan'],
                'reversal_of_id' => $transaksiAsli->id,
            ]);

            $transaksiAsli->status = 'dibatalkan';
            $transaksiAsli->reversed_by_id = $reversal->id;
            $transaksiAsli->save();

            $tutupKasir = $jadwalPiket === null
                ? null
                : TutupKasir::query()->where('sesi', $jadwalPiket->sesi)->lockForUpdate()->first();

            if ($tutupKasir !== null) {
                $transaksiSesi = Transaksi::query()
                    ->whereIn('jadwal_piket_id', JadwalPiket::query()->where('sesi', $jadwalPiket->sesi)->select('id'))
                    ->get(['jenis', 'jumlah']);
                $totalSetor = $transaksiSesi->where('jenis', 'setoran')
                    ->sum(fn (Transaksi $item): int => $this->toMinorUnits((string) $item->jumlah));
                $totalTarik = $transaksiSesi->where('jenis', 'penarikan')
                    ->sum(fn (Transaksi $item): int => $this->toMinorUnits((string) $item->jumlah));
                $kasSeharusnya = $this->toMinorUnits((string) $tutupKasir->saldo_awal_kas) + $totalSetor - $totalTarik;
                $selisih = $this->toMinorUnits((string) $tutupKasir->uang_fisik) - $kasSeharusnya;
                $beforeTutupKasir = $tutupKasir->only([
                    'total_setor', 'total_tarik', 'kas_seharusnya', 'selisih', 'status', 'catatan_admin', 'revisi',
                ]);
                $tutupKasir->fill([
                    'total_setor' => $this->fromMinorUnits($totalSetor),
                    'total_tarik' => $this->fromMinorUnits($totalTarik),
                    'kas_seharusnya' => $this->fromMinorUnits($kasSeharusnya),
                    'selisih' => $this->fromMinorUnits($selisih),
                    'status' => 'perlu_pemeriksaan',
                    'catatan_admin' => 'Angka kas dihitung ulang setelah reversal '.$reversal->kode_transaksi.'. Periksa kembali kecocokan uang fisik.',
                    'ditinjau_oleh' => $request->user()->id,
                    'ditinjau_pada' => now(),
                    'revisi' => $tutupKasir->revisi + 1,
                ])->save();

                ActivityLog::record($request->user(), 'tutup_kasir_dikoreksi_setelah_reversal', $request, $tutupKasir, $beforeTutupKasir, $tutupKasir->only([
                    'total_setor', 'total_tarik', 'kas_seharusnya', 'selisih', 'status', 'catatan_admin', 'ditinjau_oleh', 'ditinjau_pada', 'revisi',
                ]));
            }

            ActivityLog::record($request->user(), 'transaksi_direversal', $request, $transaksiAsli, [
                'status' => 'sah',
                'reversed_by_id' => null,
            ], [
                'status' => 'dibatalkan',
                'reversed_by_id' => $reversal->id,
                'reversal_id' => $reversal->id,
                'alasan' => $validated['alasan'],
            ]);

            return $reversal;
        }, 3);

        return redirect()->route('transaksi.show', $transaksi->id)
            ->with('success', 'Transaksi dibatalkan melalui reversal '.$reversal->kode_transaksi.'.');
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
