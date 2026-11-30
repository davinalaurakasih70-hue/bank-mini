@extends('layouts.app')

@section('title', 'Buku Mutasi Tabungan Saya')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 text-gray-800 font-weight-bold">Buku Mutasi Tabungan</h1>
        <a href="{{ route('dashboard') }}" class="btn btn-secondary btn-sm"><i class="fas fa-arrow-left mr-1"></i> Dashboard</a>
    </div>

    <!-- Ringkasan Saldo -->
    <div class="card shadow mb-4">
        <div class="card-body">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <h5 class="mb-1 font-weight-bold text-gray-800">{{ $nasabah->nama }}</h5>
                    <p class="text-muted mb-0">NIS: {{ $nasabah->nis }} | Kelas: {{ $nasabah->kelas ?? 'Umum' }}</p>
                    <p class="text-muted mb-0">No. Rekening: <strong>{{ $rekening->no_rekening ?? '-' }}</strong></p>
                </div>
                <div class="col-md-6 text-md-right mt-3 mt-md-0">
                    <span class="text-muted">Total Saldo Aktif:</span>
                    <h2 class="font-weight-bold text-success mb-0">Rp {{ number_format($rekening->saldo ?? 0, 0, ',', '.') }}</h2>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabel Mutasi Lengkap -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Riwayat Transaksi Tabungan (Dilayani Petugas)</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead class="thead-light">
                        <tr>
                            <th>No</th>
                            <th>Tanggal & Jam</th>
                            <th>Kode TRX</th>
                            <th>Jenis Transaksi</th>
                            <th>Nominal</th>
                            <th>Saldo Sesudah</th>
                            <th>Petugas / Penjaga</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transaksis as $index => $trx)
                            <tr>
                                <td>{{ $transaksis->firstItem() + $index }}</td>
                                <td>{{ $trx->created_at->format('d/m/Y H:i') }}</td>
                                <td>{{ $trx->kode_transaksi }}</td>
                                <td>
                                    <span class="badge badge-{{ $trx->jenis === 'setoran' ? 'success' : 'danger' }}">
                                        {{ strtoupper($trx->jenis) }}
                                    </span>
                                </td>
                                <td class="font-weight-bold {{ $trx->jenis === 'setoran' ? 'text-success' : 'text-danger' }}">
                                    {{ $trx->jenis === 'setoran' ? '+' : '-' }} Rp {{ number_format($trx->jumlah, 0, ',', '.') }}
                                </td>
                                <td class="text-primary font-weight-bold">
                                    Rp {{ number_format($trx->saldo_sesudah ?? $rekening->saldo, 0, ',', '.') }}
                                </td>
                                <td>
                                    <i class="fas fa-user-check text-muted mr-1"></i>
                                    {{ $trx->user->name ?? 'Admin' }}
                                </td>
                                <td>{{ $trx->keterangan ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">Belum ada riwayat transaksi.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $transaksis->links() }}
        </div>
    </div>
</div>
@endsection