@extends('layouts.app')

@section('title', 'Profil Nasabah · Bank Mini')

@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <h1 class="h3 text-gray-800 mb-2 mb-sm-0">Profil Saya</h1>
        <a href="{{ route('portal.mutasi') }}" class="btn btn-outline-primary">Lihat Mutasi</a>
    </div>

    <div class="row">
        <div class="col-lg-7 mb-4">
            <div class="card shadow h-100">
                <div class="card-header py-3"><h6 class="m-0 font-weight-bold text-primary">Data Nasabah</h6></div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-4">Nama</dt><dd class="col-sm-8">{{ $nasabah->nama }}</dd>
                        <dt class="col-sm-4">NIS / NIP</dt><dd class="col-sm-8">{{ $nasabah->nis }}</dd>
                        <dt class="col-sm-4">Kategori</dt><dd class="col-sm-8">{{ ucfirst($nasabah->kategori) }}</dd>
                        <dt class="col-sm-4">Kelas</dt><dd class="col-sm-8">{{ $nasabah->kelas ?: '—' }}</dd>
                        <dt class="col-sm-4">Alamat</dt><dd class="col-sm-8">{{ $nasabah->alamat ?: '—' }}</dd>
                        <dt class="col-sm-4">No. HP</dt><dd class="col-sm-8">{{ $nasabah->no_hp ?: '—' }}</dd>
                    </dl>
                </div>
            </div>
        </div>

        <div class="col-lg-5 mb-4">
            <div class="card shadow h-100">
                <div class="card-header py-3"><h6 class="m-0 font-weight-bold text-primary">Rekening Tabungan</h6></div>
                <div class="card-body">
                    @if($rekening)
                        <p class="mb-2"><span class="text-muted">Nomor rekening</span><br><strong>{{ $rekening->no_rekening }}</strong></p>
                        <p class="mb-2"><span class="text-muted">Saldo</span><br><strong class="h4">Rp {{ number_format((float) $rekening->saldo, 0, ',', '.') }}</strong></p>
                        <p class="mb-0"><span class="text-muted">Status</span><br><span class="badge badge-{{ $rekening->status === 'aktif' ? 'success' : 'secondary' }}">{{ ucfirst($rekening->status) }}</span></p>
                    @else
                        <p class="text-muted mb-0">Rekening belum tersedia. Silakan hubungi petugas Bank Mini.</p>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
