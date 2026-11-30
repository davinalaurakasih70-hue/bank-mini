<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\BankSetting;
use App\Models\Nasabah;
use App\Models\Rekening;
use App\Models\Transaksi;
use App\Models\TutupKasir;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();

        // JIKA YANG LOGIN ADALAH NASABAH:
        if ($user->isNasabah()) {
            $nasabah = Nasabah::with('rekenings')->where('nis', $user->nis)->first();
            $rekening = $nasabah?->rekenings()->first();
            $transaksiTerbaru = $rekening
                ? $rekening->transaksis()->with('user')->latest()->take(5)->get()
                : collect();

            return view('dashboard-nasabah', compact('user', 'nasabah', 'rekening', 'transaksiTerbaru'));
        }

        // ... kode lama untuk Admin & Petugas ...
        $nowJakarta = CarbonImmutable::now('Asia/Jakarta');
        $startOfDayUtc = $nowJakarta->startOfDay()->utc();
        $endOfDayUtc = $nowJakarta->endOfDay()->utc();
        $transaksiHariIniQuery = Transaksi::query()
            ->whereBetween('created_at', [$startOfDayUtc, $endOfDayUtc]);

        if ($user->isPetugas()) {
            $transaksiHariIniQuery->where('user_id', $user->id);
        }

        $jadwalAktif = $user->isPetugas()
            ? $user->jadwalPikets()->activeAt($nowJakarta->format('Y-m-d H:i:s'))->first()
            : null;
        $jadwalBerikutnya = $user->isPetugas()
            ? $user->jadwalPikets()->where('status', 'aktif')
                ->where('starts_at', '>', $nowJakarta->format('Y-m-d H:i:s'))
                ->orderBy('starts_at')->first()
            : null;
        request()->attributes->set('jadwal_piket_aktif', $jadwalAktif);

        $transaksiHariIni = $transaksiHariIniQuery->count();
        $jumlahSetoranHariIni = (clone $transaksiHariIniQuery)->where('jenis', 'setoran')->count();
        $jumlahPenarikanHariIni = (clone $transaksiHariIniQuery)->where('jenis', 'penarikan')->count();
        $totalSetoranHariIni = (clone $transaksiHariIniQuery)->where('jenis', 'setoran')->sum('jumlah');
        $totalPenarikanHariIni = (clone $transaksiHariIniQuery)->where('jenis', 'penarikan')->sum('jumlah');

        $transaksiTerbaruQuery = Transaksi::query()
            ->with(['rekening.nasabah', 'user']);

        if ($user->isPetugas()) {
            $transaksiTerbaruQuery->where('user_id', $user->id);
        }

        $cutoffUtc = $nowJakarta->subMonths(BankSetting::integer('inactive_review_months', 6) ?? 6)->utc();
        $cashToday = TutupKasir::query()->whereBetween('dikirim_pada', [$startOfDayUtc, $endOfDayUtc]);
        $activityQuery = ActivityLog::query()->with('user')->latest('created_at');

        if ($user->isPetugas()) {
            $activityQuery->where('user_id', $user->id);
        }

        return view('dashboard', [
            'totalNasabah' => Nasabah::withTrashed()->count(),
            'totalRekening' => Rekening::query()->where('status', 'aktif')->count(),
            'totalSaldo' => Rekening::query()->sum('saldo'),
            'transaksiHariIni' => $transaksiHariIni,
            'transaksiTerbaru' => $transaksiTerbaruQuery->latest()->take(5)->get(),
            'user' => $user,
            'jadwalAktif' => $jadwalAktif,
            'jadwalBerikutnya' => $jadwalBerikutnya,
            'jumlahSetoranHariIni' => $jumlahSetoranHariIni,
            'jumlahPenarikanHariIni' => $jumlahPenarikanHariIni,
            'totalSetoranHariIni' => $totalSetoranHariIni,
            'totalPenarikanHariIni' => $totalPenarikanHariIni,
            'aktivitasTerbaru' => $activityQuery->take(5)->get(),
            'jumlahNasabahAktif' => Nasabah::query()->count(),
            'jumlahNasabahNonaktif' => Nasabah::onlyTrashed()->count(),
            'nasabahPerluDitinjau' => Nasabah::query()->whereDoesntHave('rekenings.transaksis', function ($query) use ($cutoffUtc): void {
                $query->where('status', 'sah')->where('created_at', '>=', $cutoffUtc);
            })->count(),
            'jumlahRekeningNonaktif' => Rekening::query()->where('status', 'nonaktif')->count(),
            'jumlahSetoran' => Transaksi::query()->where('jenis', 'setoran')->where('status', 'sah')->count(),
            'jumlahPenarikan' => Transaksi::query()->where('jenis', 'penarikan')->where('status', 'sah')->count(),
            'jumlahTutupKasirHariIni' => (clone $cashToday)->count(),
            'jumlahTutupMenunggu' => (clone $cashToday)->where('status', 'menunggu')->count(),
            'jumlahTutupPemeriksaan' => (clone $cashToday)->where('status', 'perlu_pemeriksaan')->count(),
        ]);
    }
}