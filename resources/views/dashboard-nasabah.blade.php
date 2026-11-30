@php
    $user = Auth::user();
    $nasabah = $user->nasabah;               // may be null
    $rekening = $nasabah ? $nasabah->rekening : null;
@endphp
@extends('layouts.app')

@section('content')
<div class="container">
    <h2>Dashboard Nasabah</h2>

    <div class="card mb-4">
        <div class="card-header">Saldo Anda</div>
        <div class="card-body">
            <h3>Rp {{ number_format($rekening->saldo ?? 0, 0, ',', '.') }}</h3>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6">
            <a href="{{ route('nasabah.mutasi') }}" class="btn btn-primary btn-block">
                Mutasi
            </a>
        </div>
        <div class="col-md-6">
            <a href="{{ route('nasabah.profil') }}" class="btn btn-secondary btn-block">
                Profil
            </a>
        </div>
    </div>
</div>
@endsection

@section('title', 'Dashboard Nasabah · Bank Mini')

@section('content')
<div class="container-fluid">

    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800 font-weight-bold">Selamat Datang, {{ $nasabah->nama ?? $user->name }}!</h1>
        <span class="badge badge-primary px-3 py-2">Role: Nasabah Siswa</span>
    </div>

    <!-- Info Rekening Card -->
    <div class="row">
        <div class="col-xl-4 col-md-6 mb-4">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Saldo Tabungan Saat Ini</div>
                    <div class="h3 mb-0 font-weight-bold text-gray-800">
                        Rp {{ number_format($rekening->saldo ?? 0, 0, ',', '.') }}
                    </div>
                    <small class="text-muted mt-2 d-block">Nomor Rekening: <strong>{{ $rekening->no_rekening ?? '-' }}</strong></small>
                </div>
            </div>
        </div>

        <div class="col-xl-4 col-md-6 mb-4">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Status Rekening</div>
                    <div class="h5 mb-0 font-weight-bold text-gray-800">
                        <span class="badge badge-{{ ($rekening->status ?? '') === 'aktif' ? 'success' : 'secondary' }}">
                            {{ strtoupper($rekening->status ?? 'Nonaktif') }}
                        </span>
                    </div>
                    <small class="text-muted mt-2 d-block">Kelas: {{ $nasabah->kelas ?? 'Umum' }} (NIS: {{ $nasabah->nis ?? '-' }})</small>
                </div>
            </div>
        </div>

        <div class="col-xl-4 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Menu Cepat</div>
                    <a href="{{ route('portal.mutasi') }}" class="btn btn-outline-primary btn-sm btn-block mt-2">
                        <i class="fas fa-list mr-1"></i> Lihat Semua Mutasi Transaksi
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Riwayat Transaksi Terbaru -->
    <div class="card shadow mb-4">
        <div class="card-header py-3 d-flex justify-content-between align-items-center">
            <h6 class="m-0 font-weight-bold text-primary">5 Mutasi Terakhir (Dilayani oleh Petugas Teller)</h6>
            <a href="{{ route('portal.mutasi') }}" class="btn btn-sm btn-link">Lihat Lengkap</a>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-sm table-hover">
                    <thead class="thead-light">
                        <tr>
                            <th>Waktu Transaksi</th>
                            <th>Kode Transaksi</th>
                            <th>Jenis</th>
                            <th>Nominal</th>
                            <th>Petugas / Penjaga</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transaksiTerbaru as $trx)
                            <tr>
                                <td>{{ $trx->created_at->format('d/m/Y H:i') }}</td>
                                <td><span class="badge badge-light border">{{ $trx->kode_transaksi }}</span></td>
                                <td>
                                    <span class="badge badge-{{ $trx->jenis === 'setoran' ? 'success' : 'danger' }}">
                                        {{ strtoupper($trx->jenis) }}
                                    </span>
                                </td>
                                <td class="font-weight-bold {{ $trx->jenis === 'setoran' ? 'text-success' : 'text-danger' }}">
                                    {{ $trx->jenis === 'setoran' ? '+' : '-' }} Rp {{ number_format($trx->jumlah, 0, ',', '.') }}
                                </td>
                                <td>
                                    <i class="fas fa-user-check text-muted mr-1"></i>
                                    <strong>{{ $trx->user->name ?? 'Admin Sistem' }}</strong>
                                </td>
                                <td>{{ $trx->keterangan ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-3">Belum ada transaksi pada rekening Anda.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>
@endsection