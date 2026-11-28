@extends('layouts.app')

@section('title', 'Dashboard Bank Mini')

@section('content')
<div class="container-fluid">
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800 font-weight-bold">{{ $user->isAdmin() ? 'Dashboard Admin Bank Mini' : 'Dashboard Petugas Bank' }}</h1>
        @if($user->isAdmin() || $jadwalAktif)
        <div class="d-flex flex-wrap mt-3 mt-sm-0">
            <a href="{{ route('nasabah.create') }}" class="btn btn-primary btn-sm mr-2 mb-2">
                <i class="fas fa-user-plus mr-1"></i> Tambah Nasabah
            </a>
            <a href="{{ route('transaksi.create', ['jenis' => 'setoran']) }}" class="btn btn-success btn-sm mr-2 mb-2">
                <i class="fas fa-arrow-down mr-1"></i> Setor Tunai
            </a>
            <a href="{{ route('transaksi.create', ['jenis' => 'penarikan']) }}" class="btn btn-warning btn-sm mb-2">
                <i class="fas fa-arrow-up mr-1"></i> Tarik Tunai
            </a>
        </div>
        @endif
    </div>

    @if($user->isPetugas())
        @if($jadwalAktif)
            <div class="alert alert-success"><strong>Jadwal piket aktif:</strong> {{ $jadwalAktif->nama_sesi }} · {{ $jadwalAktif->peran === 'penanggung_jawab' ? 'Penanggung Jawab Kas' : 'Pendamping' }} · sampai {{ \Carbon\CarbonImmutable::parse($jadwalAktif->ends_at, 'Asia/Jakarta')->format('d/m/Y H:i') }} WIB</div>
        @else
            <div class="alert alert-warning">Anda sedang tidak memiliki jadwal piket aktif. Saat ini Anda hanya dapat melihat Dashboard.@if($jadwalBerikutnya) Jadwal berikutnya: {{ $jadwalBerikutnya->nama_sesi }} pada {{ \Carbon\CarbonImmutable::parse($jadwalBerikutnya->starts_at, 'Asia/Jakarta')->format('d/m/Y H:i') }} WIB.@endif</div>
        @endif
        <div class="row">
            <div class="col-xl-3 col-md-6 mb-4"><div class="card border-left-success shadow h-100 py-2"><div class="card-body"><div class="text-xs font-weight-bold text-success text-uppercase mb-1">Setoran Saya Hari Ini</div><div class="h5 mb-0 font-weight-bold">{{ number_format($jumlahSetoranHariIni) }} transaksi</div><small>Rp {{ number_format((float) $totalSetoranHariIni, 0, ',', '.') }}</small></div></div></div>
            <div class="col-xl-3 col-md-6 mb-4"><div class="card border-left-danger shadow h-100 py-2"><div class="card-body"><div class="text-xs font-weight-bold text-danger text-uppercase mb-1">Penarikan Saya Hari Ini</div><div class="h5 mb-0 font-weight-bold">{{ number_format($jumlahPenarikanHariIni) }} transaksi</div><small>Rp {{ number_format((float) $totalPenarikanHariIni, 0, ',', '.') }}</small></div></div></div>
            <div class="col-xl-6 col-md-12 mb-4"><div class="card border-left-primary shadow h-100 py-2"><div class="card-body"><div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Jadwal Piket Berikutnya</div><div class="h5 mb-0 font-weight-bold">{{ $jadwalBerikutnya?->nama_sesi ?? 'Belum ada jadwal berikutnya' }}</div>@if($jadwalBerikutnya)<small>{{ \Carbon\CarbonImmutable::parse($jadwalBerikutnya->starts_at, 'Asia/Jakarta')->format('d/m/Y H:i') }}–{{ \Carbon\CarbonImmutable::parse($jadwalBerikutnya->ends_at, 'Asia/Jakarta')->format('H:i') }} WIB</small>@endif</div></div></div>
        </div>
    @endif

    @if($user->isAdmin())
        <div class="row">
            <div class="col-xl-3 col-md-6 mb-4"><div class="card border-left-success shadow h-100 py-2"><div class="card-body"><div class="text-xs font-weight-bold text-success text-uppercase mb-1">Nasabah Aktif</div><div class="h5 mb-0 font-weight-bold">{{ number_format($jumlahNasabahAktif) }}</div></div></div></div>
            <div class="col-xl-3 col-md-6 mb-4"><div class="card border-left-secondary shadow h-100 py-2"><div class="card-body"><div class="text-xs font-weight-bold text-secondary text-uppercase mb-1">Nasabah Nonaktif</div><div class="h5 mb-0 font-weight-bold">{{ number_format($jumlahNasabahNonaktif) }}</div></div></div></div>
            <div class="col-xl-3 col-md-6 mb-4"><a href="{{ route('admin.nasabah.review') }}" class="text-decoration-none"><div class="card border-left-warning shadow h-100 py-2"><div class="card-body"><div class="text-xs font-weight-bold text-warning text-uppercase mb-1">Perlu Ditinjau</div><div class="h5 mb-0 font-weight-bold">{{ number_format($nasabahPerluDitinjau) }}</div><small>Belum bertransaksi dalam {{ \App\Models\BankSetting::integer('inactive_review_months', 6) }} bulan</small></div></div></a></div>
            <div class="col-xl-3 col-md-6 mb-4"><div class="card border-left-danger shadow h-100 py-2"><div class="card-body"><div class="text-xs font-weight-bold text-danger text-uppercase mb-1">Rekening Nonaktif</div><div class="h5 mb-0 font-weight-bold">{{ number_format($jumlahRekeningNonaktif) }}</div></div></div></div>
            <div class="col-xl-3 col-md-6 mb-4"><div class="card border-left-success shadow h-100 py-2"><div class="card-body"><div class="text-xs font-weight-bold text-success text-uppercase mb-1">Transaksi Setor Sah</div><div class="h5 mb-0 font-weight-bold">{{ number_format($jumlahSetoran) }}</div></div></div></div>
            <div class="col-xl-3 col-md-6 mb-4"><div class="card border-left-danger shadow h-100 py-2"><div class="card-body"><div class="text-xs font-weight-bold text-danger text-uppercase mb-1">Transaksi Tarik Sah</div><div class="h5 mb-0 font-weight-bold">{{ number_format($jumlahPenarikan) }}</div></div></div></div>
            <div class="col-xl-3 col-md-6 mb-4"><div class="card border-left-primary shadow h-100 py-2"><div class="card-body"><div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Tutup Kasir Hari Ini</div><div class="h5 mb-0 font-weight-bold">{{ number_format($jumlahTutupKasirHariIni) }}</div><small>{{ $jumlahTutupMenunggu }} menunggu · {{ $jumlahTutupPemeriksaan }} perlu pemeriksaan</small></div></div></div>
        </div>
    @endif

    <div class="row">
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Seluruh Nasabah</div>
                    <div class="h5 mb-0 font-weight-bold text-gray-800">{{ number_format($totalNasabah) }} Nasabah</div>
                    <small class="text-muted">Termasuk siswa dan guru</small>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Rekening Aktif</div>
                    <div class="h5 mb-0 font-weight-bold text-gray-800">{{ number_format($totalRekening) }}</div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Total Saldo Semua Rekening</div>
                    <div class="h5 mb-0 font-weight-bold text-gray-800">Rp {{ number_format((float) $totalSaldo, 0, ',', '.') }}</div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-warning shadow h-100 py-2">
                <div class="card-body">
                    <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">Transaksi Hari Ini</div>
                    <div class="h5 mb-0 font-weight-bold text-gray-800">{{ number_format($transaksiHariIni) }} Transaksi</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow mb-4">
        <div class="card-header py-3 d-flex justify-content-between align-items-center">
            <h6 class="m-0 font-weight-bold text-primary">Lima Transaksi Terbaru</h6>
            <a href="{{ route('transaksi.index') }}" class="btn btn-sm btn-link">Lihat Riwayat</a>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-sm table-bordered">
                    <thead class="thead-light">
                        <tr>
                            <th>Waktu</th>
                            <th>Kode Transaksi</th>
                            <th>No. Rekening</th>
                            <th>Nasabah</th>
                            <th>Jenis</th>
                            <th>Nominal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transaksiTerbaru as $trx)
                            <tr>
                                <td>{{ $trx->created_at->copy()->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}</td>
                                <td><a href="{{ route('transaksi.show', $trx) }}">{{ $trx->kode_transaksi }}</a></td>
                                <td>{{ $trx->rekening->no_rekening ?? '-' }}</td>
                                <td>{{ $trx->rekening->nasabah->nama ?? '-' }}</td>
                                <td>
                                    <span class="badge badge-{{ $trx->jenis === 'setoran' ? 'success' : 'danger' }}">
                                        {{ strtoupper($trx->jenis) }}
                                    </span>
                                </td>
                                <td class="font-weight-bold {{ $trx->jenis === 'setoran' ? 'text-success' : 'text-danger' }}">
                                    {{ $trx->jenis === 'setoran' ? '+' : '-' }} Rp {{ number_format((float) $trx->jumlah, 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted">Belum ada transaksi.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @if($aktivitasTerbaru->isNotEmpty())
        <div class="card shadow mb-4">
            <div class="card-header py-3"><h2 class="h6 m-0 font-weight-bold text-primary">{{ $user->isAdmin() ? 'Aktivitas Terbaru' : 'Aktivitas Saya' }}</h2></div>
            <div class="card-body table-responsive"><table class="table table-sm table-bordered"><thead class="thead-light"><tr><th>Waktu</th>@if($user->isAdmin())<th>Pengguna</th>@endif<th>Aktivitas</th><th>Data</th></tr></thead><tbody>@foreach($aktivitasTerbaru as $aktivitas)<tr><td>{{ $aktivitas->created_at->copy()->timezone('Asia/Jakarta')->format('d/m/Y H:i:s') }}</td>@if($user->isAdmin())<td>{{ $aktivitas->user->name ?? '-' }}</td>@endif<td>{{ str_replace('_', ' ', ucfirst($aktivitas->activity)) }}</td><td>{{ $aktivitas->subject_type ? class_basename($aktivitas->subject_type).' #'.$aktivitas->subject_id : '-' }}</td></tr>@endforeach</tbody></table></div>
        </div>
    @endif
</div>
@endsection
