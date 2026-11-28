@extends('layouts.app')

@section('title', 'Detail Nasabah')

@section('content')
<div class="container-fluid">
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <h1 class="h3 text-gray-800 mb-2 mb-sm-0">Detail Nasabah</h1>
        <div>
            <a href="{{ route('nasabah.index') }}" class="btn btn-secondary btn-sm">Kembali</a>
            <a href="{{ route('nasabah.edit', $nasabah) }}" class="btn btn-warning btn-sm">Edit</a>
            <a href="{{ route('nasabah.confirm-delete', $nasabah) }}" class="btn btn-danger btn-sm">Nonaktifkan</a>
        </div>
    </div>

    <div class="card shadow mb-4">
        <div class="card-header py-3"><h6 class="m-0 font-weight-bold text-primary">Identitas Nasabah</h6></div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <dl class="row mb-0">
                        <dt class="col-sm-5">Kategori</dt><dd class="col-sm-7">{{ ucfirst($nasabah->kategori) }}</dd>
                        <dt class="col-sm-5">NIS / NIP / Identitas</dt><dd class="col-sm-7">{{ $nasabah->nis }}</dd>
                        <dt class="col-sm-5">Nama</dt><dd class="col-sm-7">{{ $nasabah->nama }}</dd>
                    </dl>
                </div>
                <div class="col-md-6">
                    <dl class="row mb-0">
                        <dt class="col-sm-5">Kelas</dt><dd class="col-sm-7">{{ $nasabah->kelas ?: '-' }}</dd>
                        <dt class="col-sm-5">Nomor HP</dt><dd class="col-sm-7">{{ $nasabah->no_hp ?: '-' }}</dd>
                        <dt class="col-sm-5">Alamat</dt><dd class="col-sm-7">{{ $nasabah->alamat ?: '-' }}</dd>
                    </dl>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow mb-4">
        <div class="card-header py-3"><h6 class="m-0 font-weight-bold text-primary">Rekening Nasabah</h6></div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered">
                    <thead class="thead-light"><tr><th>No. Rekening</th><th>Saldo</th><th>Status</th><th>Transaksi</th><th>Aksi</th></tr></thead>
                    <tbody>
                        @forelse($nasabah->rekenings as $rekening)
                            <tr>
                                <td>{{ $rekening->no_rekening }}</td>
                                <td>Rp {{ number_format((float) $rekening->saldo, 0, ',', '.') }}</td>
                                <td>{{ ucfirst($rekening->status) }}</td>
                                <td>{{ $rekening->transaksis_count }}</td>
                                <td><a href="{{ route('rekening.show', $rekening) }}" class="btn btn-info btn-sm">Buku Tabungan</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted">Belum ada rekening.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
