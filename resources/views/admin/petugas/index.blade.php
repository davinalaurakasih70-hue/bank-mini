@extends('layouts.app')

@section('title', 'Kelola Petugas')

@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <h1 class="h3 text-gray-800 mb-2 mb-sm-0">Kelola Akun Petugas</h1>
        <div>
            <a href="{{ route('admin.petugas.import') }}" class="btn btn-outline-primary btn-sm">Import CSV</a>
            <a href="{{ route('admin.petugas.create') }}" class="btn btn-primary btn-sm">Tambah Petugas</a>
        </div>
    </div>

    @if(session('generatedCredentials'))
        <div class="alert alert-warning"><strong>Kredensial awal ditampilkan satu kali.</strong><br>Petugas: {{ session('generatedCredentials.name') }} · NIS/login: <code>{{ session('generatedCredentials.username') }}</code> · Kata sandi sementara: <code>{{ session('generatedCredentials.password') }}</code><br>Berikan secara langsung kepada Petugas dan minta ia mengganti kata sandi saat login pertama.</div>
    @endif
    @if(session('importResult'))
        <div class="alert alert-info"><strong>Import selesai.</strong> Berhasil: {{ session('importResult.berhasil') }} · Gagal: {{ session('importResult.gagal') }}.</div>
        @if(count(session('importResult.failures', [])) > 0)
            <div class="card shadow mb-4"><div class="card-header font-weight-bold text-danger">Baris gagal</div><div class="card-body table-responsive"><table class="table table-sm"><thead><tr><th>Baris</th><th>NIS</th><th>Alasan</th></tr></thead><tbody>@foreach(session('importResult.failures') as $failure)<tr><td>{{ $failure['baris'] }}</td><td>{{ $failure['nis'] ?: '-' }}</td><td>{{ $failure['alasan'] }}</td></tr>@endforeach</tbody></table></div></div>
        @endif
        @if(count(session('importResult.credentials', [])) > 0)
            <div class="card shadow mb-4"><div class="card-header font-weight-bold text-primary">Kredensial sementara · simpan sekarang</div><div class="card-body"><p class="text-muted">Kata sandi hanya ditampilkan pada respons ini dan tidak disimpan sebagai teks biasa.</p><div class="table-responsive"><table class="table table-sm table-bordered"><thead><tr><th>Nama</th><th>NIS / Login</th><th>Kata sandi sementara</th></tr></thead><tbody>@foreach(session('importResult.credentials') as $credential)<tr><td>{{ $credential['name'] }}</td><td><code>{{ $credential['username'] }}</code></td><td><code>{{ $credential['password'] }}</code></td></tr>@endforeach</tbody></table></div></div></div>
        @endif
    @endif

    <div class="card shadow mb-4">
        <div class="card-header py-3"><h2 class="h6 m-0 font-weight-bold text-primary">Daftar Petugas</h2></div>
        <div class="card-body">
            <form method="GET" action="{{ route('admin.petugas.index') }}" class="form-row align-items-end mb-3">
                <div class="col-md-8 form-group"><label for="search">Cari nama, NIS, atau kelas</label><input id="search" type="search" name="search" value="{{ $search }}" class="form-control"></div>
                <div class="col-md-4 form-group"><button class="btn btn-primary" type="submit">Cari</button> <a href="{{ route('admin.petugas.index') }}" class="btn btn-link">Reset</a></div>
            </form>
            <div class="table-responsive"><table class="table table-bordered table-hover"><thead class="thead-light"><tr><th>Nama</th><th>NIS / Login</th><th>Kelas</th><th>Status Akun</th><th>Transaksi Dilayani</th><th>Aksi</th></tr></thead><tbody>
                @forelse($petugas as $item)
                    <tr><td>{{ $item->name }}</td><td>{{ $item->nis }}</td><td>{{ $item->kelas }}</td><td><span class="badge badge-{{ $item->is_active ? 'success' : 'secondary' }}">{{ $item->is_active ? 'Aktif' : 'Nonaktif' }}</span>@if($item->must_change_password)<small class="d-block text-warning">Menunggu ganti kata sandi</small>@endif</td><td>{{ number_format($item->transaksis_count) }}</td><td class="text-nowrap"><a href="{{ route('admin.petugas.show', $item) }}" class="btn btn-info btn-sm">Detail</a> <a href="{{ route('admin.petugas.edit', $item) }}" class="btn btn-secondary btn-sm">Edit</a></td></tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted">Belum ada akun Petugas.</td></tr>
                @endforelse
            </tbody></table></div>
            {{ $petugas->withQueryString()->links() }}
        </div>
    </div>
</div>
@endsection
