@extends('layouts.app')

@section('title', 'Mutasi Tabungan · Bank Mini')

@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 text-gray-800 mb-1">Mutasi Tabungan</h1>
            <p class="text-muted mb-0">{{ $nasabah->nama }} · Rekening {{ $rekening->no_rekening ?? 'belum tersedia' }}</p>
        </div>
        <a href="{{ route('portal.profil') }}" class="btn btn-outline-primary">Lihat Profil</a>
    </div>

    @if($rekening)
        <div class="card shadow mb-4">
            <div class="card-header py-3 d-flex justify-content-between align-items-center">
                <h6 class="m-0 font-weight-bold text-primary">Riwayat Transaksi</h6>
                <span class="badge badge-{{ $rekening->status === 'aktif' ? 'success' : 'secondary' }}">{{ ucfirst($rekening->status) }}</span>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover">
                        <thead class="thead-light">
                            <tr><th>Tanggal</th><th>Kode</th><th>Jenis</th><th>Jumlah</th><th>Saldo Sesudah</th><th>Petugas</th><th>Status</th></tr>
                        </thead>
                        <tbody>
                            @forelse($transaksis as $transaksi)
                                <tr>
                                    <td>{{ $transaksi->created_at?->copy()->timezone('Asia/Jakarta')->format('d/m/Y H:i') ?? '-' }}</td>
                                    <td>{{ $transaksi->kode_transaksi }}</td>
                                    <td><span class="badge badge-{{ $transaksi->jenis === 'setoran' ? 'success' : 'danger' }}">{{ ucfirst($transaksi->jenis) }}</span></td>
                                    <td>Rp {{ number_format((float) $transaksi->jumlah, 0, ',', '.') }}</td>
                                    <td>{{ $transaksi->saldo_sesudah !== null ? 'Rp '.number_format((float) $transaksi->saldo_sesudah, 0, ',', '.') : '—' }}</td>
                                    <td>{{ $transaksi->user?->name ?? 'Admin Sistem' }}</td>
                                    <td><span class="badge badge-{{ $transaksi->status === 'sah' ? 'success' : 'secondary' }}">{{ ucfirst($transaksi->status) }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="text-center text-muted">Belum ada transaksi pada rekening Anda.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($transaksis instanceof \Illuminate\Contracts\Pagination\Paginator || $transaksis instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator)
                    {{ $transaksis->withQueryString()->links() }}
                @endif
            </div>
        </div>
    @else
        <div class="alert alert-info">Rekening tabungan Anda belum tersedia. Silakan hubungi petugas Bank Mini.</div>
    @endif
</div>
@endsection
