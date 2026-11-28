@extends('layouts.app')

@section('title', 'Tambah Petugas')

@section('content')
<div class="container-fluid"><h1 class="h3 mb-4 text-gray-800">Tambah Akun Petugas</h1><div class="row"><div class="col-lg-7"><div class="card shadow mb-4"><div class="card-header py-3"><h2 class="h6 m-0 font-weight-bold text-primary">Identitas Petugas</h2></div><div class="card-body">
    <p class="text-muted">Login menggunakan NIS. Sistem membuat kata sandi sementara acak dan meminta Petugas menggantinya pada login pertama.</p>
    <form method="POST" action="{{ route('admin.petugas.store') }}">@csrf
        <div class="form-group"><label for="name">Nama lengkap</label><input id="name" name="name" class="form-control" value="{{ old('name') }}" maxlength="255" required>@error('name')<small class="text-danger">{{ $message }}</small>@enderror</div>
        <div class="form-group"><label for="nis">NIS / identitas login</label><input id="nis" name="nis" class="form-control" value="{{ old('nis') }}" maxlength="255" required>@error('nis')<small class="text-danger">{{ $message }}</small>@enderror</div>
        <div class="form-group"><label for="kelas">Kelas</label><input id="kelas" name="kelas" class="form-control" value="{{ old('kelas') }}" maxlength="30" required>@error('kelas')<small class="text-danger">{{ $message }}</small>@enderror</div>
        <a href="{{ route('admin.petugas.index') }}" class="btn btn-secondary">Kembali</a> <button type="submit" class="btn btn-primary">Buat Akun</button>
    </form>
</div></div></div></div></div>
@endsection
