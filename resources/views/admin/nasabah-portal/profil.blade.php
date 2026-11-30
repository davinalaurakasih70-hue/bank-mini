@extends('layouts.app')

@section('title', 'Profil Nasabah Saya')

@section('content')
<div class="container-fluid">
    <h1 class="h3 mb-4 text-gray-800 font-weight-bold">Profil Nasabah</h1>

    <div class="row">
        <div class="col-lg-6">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Data Identitas Siswa</h6>
                </div>
                <div class="card-body">
                    <table class="table table-borderless">
                        <tr><td class="text-muted" width="35%">Nama Lengkap</td><td class="font-weight-bold">: {{ $nasabah->nama }}</td></tr>
                        <tr><td class="text-muted">NIS</td><td class="font-weight-bold">: {{ $nasabah->nis }}</td></tr>
                        <tr><td class="text-muted">Kelas</td><td>: {{ $nasabah->kelas ?? '-' }}</td></tr>
                        <tr><td class="text-muted">Kategori</td><td>: {{ ucfirst($nasabah->kategori ?? 'Siswa') }}</td></tr>
                        <tr><td class="text-muted">No. Handphone</td><td>: {{ $nasabah->no_hp ?? '-' }}</td></tr>
                        <tr><td class="text-muted">Alamat</td><td>: {{ $nasabah->alamat ?? '-' }}</td></tr>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-success">Informasi Rekening Tabungan</h6>
                </div>
                <div class="card-body">
                    <table class="table table-borderless">
                        <tr><td class="text-muted" width="40%">Nomor Rekening</td><td class="font-weight-bold text-primary">: {{ $rekening->no_rekening ?? '-' }}</td></tr>
                        <tr><td class="text-muted">Status Rekening</td><td>: <span class="badge badge-success">{{ strtoupper($rekening->status ?? 'Aktif') }}</span></td></tr>
                        <tr><td class="text-muted">Saldo Tabungan</td><td class="font-weight-bold text-success h5">: Rp {{ number_format($rekening->saldo ?? 0, 0, ',', '.') }}</td></tr>
                    </table>
                    <hr>
                    <a href="{{ route('password.change') }}" class="btn btn-warning btn-sm">
                        <i class="fas fa-key mr-1"></i> Ganti Password Akun
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection