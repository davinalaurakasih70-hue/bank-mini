@extends('layouts.app')

@section('title', 'Detail Transaksi')

@section('content')
<div class="container-fluid">
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex flex-wrap justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-primary">Bukti Transaksi</h6>
                    <a href="{{ route('transaksi.struk', $transaksi) }}" class="btn btn-primary btn-sm mt-2 mt-sm-0">Lihat Struk</a>
                </div>
                <div class="card-body">
                    @if($transaksi->status === 'dibatalkan')
                        <div class="alert alert-danger">Transaksi ini berstatus <strong>Dibatalkan</strong> melalui reversal {{ $transaksi->reversedBy?->kode_transaksi ?? '-' }}.</div>
                    @elseif($transaksi->reversal_of_id !== null)
                        <div class="alert alert-info">Transaksi ini merupakan pembalik transaksi {{ $transaksi->reversalOf?->kode_transaksi ?? '-' }}.</div>
                    @endif
                    <div class="text-center mb-4">
                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">BANK MINI SEKOLAH</div>
                        <h4 class="font-weight-bold mb-0">{{ $transaksi->kode_transaksi }}</h4>
                        <small class="text-muted">{{ $transaksi->created_at->copy()->timezone('Asia/Jakarta')->format('d/m/Y H:i:s') }} WIB</small>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-sm">
                            <tbody>
                                <tr><th scope="row">Jenis Transaksi</th><td>{{ $transaksi->jenis === 'setoran' ? 'Setor tunai' : 'Tarik tunai' }}</td></tr>
                                <tr><th scope="row">Status Transaksi</th><td><span class="badge badge-{{ $transaksi->status === 'dibatalkan' ? 'danger' : 'success' }}">{{ ucfirst($transaksi->status) }}</span></td></tr>
                                <tr><th scope="row">Nomor Rekening</th><td>{{ $transaksi->rekening->no_rekening }}</td></tr>
                                <tr><th scope="row">Nama Nasabah</th><td>{{ $transaksi->rekening->nasabah->nama ?? '-' }}</td></tr>
                                <tr><th scope="row">NIS / NIP / Identitas</th><td>{{ $transaksi->rekening->nasabah->nis ?? '-' }}</td></tr>
                                <tr><th scope="row">Petugas</th><td>{{ $transaksi->user->name ?? '-' }}</td></tr>
                                <tr><th scope="row">Keterangan</th><td>{{ $transaksi->keterangan ?: '-' }}</td></tr>
                                <tr><th scope="row">Nominal</th><td class="font-weight-bold">Rp {{ number_format((float) $transaksi->jumlah, 0, ',', '.') }}</td></tr>
                                <tr><th scope="row">Saldo Sebelum</th><td>{{ $transaksi->saldo_sebelum !== null ? 'Rp ' . number_format((float) $transaksi->saldo_sebelum, 0, ',', '.') : 'Tidak tersedia untuk transaksi lama' }}</td></tr>
                                <tr><th scope="row">Saldo Sesudah</th><td>{{ $transaksi->saldo_sesudah !== null ? 'Rp ' . number_format((float) $transaksi->saldo_sesudah, 0, ',', '.') : 'Tidak tersedia untuk transaksi lama' }}</td></tr>
                                @if($transaksi->reversal_of_id !== null)
                                    <tr><th scope="row">Membalik transaksi</th><td><a href="{{ route('transaksi.show', $transaksi->reversalOf) }}">{{ $transaksi->reversalOf?->kode_transaksi ?? '-' }}</a></td></tr>
                                @endif
                                @if($transaksi->reversed_by_id !== null)
                                    <tr><th scope="row">Transaksi pembalik</th><td><a href="{{ route('transaksi.show', $transaksi->reversedBy) }}">{{ $transaksi->reversedBy?->kode_transaksi ?? '-' }}</a></td></tr>
                                @endif
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4 pt-3 border-top d-flex flex-wrap justify-content-between">
                        <a href="{{ route('transaksi.index') }}" class="btn btn-secondary mb-2">Kembali ke Riwayat</a>
                        <div>
                            @if(auth()->user()->isAdmin() && $transaksi->status === 'sah' && $transaksi->reversal_of_id === null)
                                <a href="{{ route('admin.transaksi.reversal.create', $transaksi) }}" class="btn btn-danger mb-2">Batalkan dengan Reversal</a>
                            @endif
                            <a href="{{ route('transaksi.create') }}" class="btn btn-success mb-2">Transaksi Baru</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
