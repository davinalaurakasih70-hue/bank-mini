@extends('layouts.app')

@section('title', 'Reversal Transaksi')

@section('content')
<div class="container-fluid">
    <h1 class="h3 mb-4 text-gray-800">Batalkan Transaksi dengan Reversal</h1>
    <div class="row">
        <div class="col-lg-8">
            <div class="card shadow mb-4">
                <div class="card-header py-3"><h2 class="h6 m-0 font-weight-bold text-primary">Transaksi asli tetap disimpan</h2></div>
                <div class="card-body">
                    <div class="alert alert-warning">Sistem akan membuat transaksi pembalik dan menandai transaksi asli sebagai Dibatalkan. Saldo yang tidak cukup untuk membalikkan setoran akan ditolak.</div>
                    <dl class="row">
                        <dt class="col-sm-4">Kode</dt><dd class="col-sm-8">{{ $transaksi->kode_transaksi }}</dd>
                        <dt class="col-sm-4">Tanggal</dt><dd class="col-sm-8">{{ $transaksi->created_at->copy()->timezone('Asia/Jakarta')->format('d/m/Y H:i:s') }} WIB</dd>
                        <dt class="col-sm-4">Nasabah</dt><dd class="col-sm-8">{{ $transaksi->rekening->nasabah->nama ?? '-' }}</dd>
                        <dt class="col-sm-4">Rekening</dt><dd class="col-sm-8">{{ $transaksi->rekening->no_rekening }}</dd>
                        <dt class="col-sm-4">Jenis dan nominal</dt><dd class="col-sm-8">{{ ucfirst($transaksi->jenis) }} · Rp {{ number_format((float) $transaksi->jumlah, 0, ',', '.') }}</dd>
                        <dt class="col-sm-4">Saldo saat transaksi</dt><dd class="col-sm-8">{{ $transaksi->saldo_sebelum !== null ? 'Rp '.number_format((float) $transaksi->saldo_sebelum, 0, ',', '.') : 'Snapshot lama tidak tersedia' }} → {{ $transaksi->saldo_sesudah !== null ? 'Rp '.number_format((float) $transaksi->saldo_sesudah, 0, ',', '.') : '-' }}</dd>
                        <dt class="col-sm-4">Petugas</dt><dd class="col-sm-8">{{ $transaksi->user->name ?? '-' }}</dd>
                    </dl>
                    <form method="POST" action="{{ route('admin.transaksi.reversal.store', $transaksi) }}">
                        @csrf
                        <div class="form-group">
                            <label for="alasan">Alasan pembatalan <span class="text-danger">*</span></label>
                            <textarea id="alasan" name="alasan" class="form-control" rows="3" minlength="5" maxlength="500" required>{{ old('alasan') }}</textarea>
                            @error('alasan')<small class="text-danger">{{ $message }}</small>@enderror
                        </div>
                        <a href="{{ route('transaksi.show', $transaksi) }}" class="btn btn-secondary">Kembali</a>
                        <button type="submit" class="btn btn-danger">Buat Reversal</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
