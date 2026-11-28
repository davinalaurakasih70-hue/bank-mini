@extends('layouts.app')

@section('title', 'Informasi Rekening')

@section('content')
    <div class="container-fluid">
    <h1 class="h3 mb-4 text-gray-800">Informasi Rekening</h1>
    <div class="row">
        <div class="col-lg-8">
            <div class="card shadow mb-4">
                <div class="card-header py-3"><h2 class="h6 m-0 font-weight-bold text-primary">Ringkasan untuk pelayanan</h2></div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-4">Nama Nasabah</dt><dd class="col-sm-8">{{ $rekening->nasabah->nama ?? '-' }}</dd>
                        <dt class="col-sm-4">Jenis Nasabah</dt><dd class="col-sm-8">{{ ucfirst($rekening->nasabah->kategori ?? '-') }}</dd>
                        <dt class="col-sm-4">Identitas</dt><dd class="col-sm-8">{{ $rekening->nasabah->nis ?? '-' }}</dd>
                        @if(($rekening->nasabah->kategori ?? null) === 'siswa')<dt class="col-sm-4">Kelas</dt><dd class="col-sm-8">{{ $rekening->nasabah->kelas ?: '-' }}</dd>@endif
                        <dt class="col-sm-4">Nomor Rekening</dt><dd class="col-sm-8">{{ $rekening->no_rekening }}</dd>
                        <dt class="col-sm-4">Saldo</dt><dd class="col-sm-8 font-weight-bold">Rp {{ number_format((float) $rekening->saldo, 0, ',', '.') }}</dd>
                        <dt class="col-sm-4">Status</dt><dd class="col-sm-8"><span class="badge badge-{{ $rekening->is_closed ? 'dark' : ($rekening->status === 'aktif' && ! $rekening->nasabah?->trashed() ? 'success' : 'secondary') }}">{{ $rekening->is_closed ? 'Ditutup' : ($rekening->status === 'aktif' && ! $rekening->nasabah?->trashed() ? 'Aktif' : 'Nonaktif') }}</span></dd>
                    </dl>
                    <p class="small text-muted mt-3 mb-0">Petugas hanya melihat saldo pada halaman ini. Buku tabungan cetak tidak menampilkan nama Petugas yang melayani transaksi.</p>
                </div>
                <div class="card-footer">
                    <a href="{{ route('rekening.buku-tabungan', $rekening) }}" class="btn btn-outline-primary btn-sm">Cetak Buku Tabungan</a>
                    <a href="{{ route('rekening.index') }}" class="btn btn-secondary btn-sm">Kembali ke Daftar Rekening</a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
