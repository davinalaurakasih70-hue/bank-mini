@extends('layouts.app')

@section('title', 'Edit Petugas')

@section('content')
<div class="container-fluid"><h1 class="h3 mb-4 text-gray-800">Edit Data Petugas</h1><div class="row"><div class="col-lg-7"><div class="card shadow mb-4"><div class="card-body">
    <form method="POST" action="{{ route('admin.petugas.update', $petugas) }}">@csrf @method('PUT')
        <div class="form-group"><label for="name">Nama lengkap</label><input id="name" name="name" class="form-control" value="{{ old('name', $petugas->name) }}" maxlength="255" required>@error('name')<small class="text-danger">{{ $message }}</small>@enderror</div>
        <div class="form-group"><label for="nis">NIS / login</label><input id="nis" name="nis" class="form-control" value="{{ old('nis', $petugas->nis) }}" maxlength="255" required>@error('nis')<small class="text-danger">{{ $message }}</small>@enderror</div>
        <div class="form-group"><label for="kelas">Kelas</label><input id="kelas" name="kelas" class="form-control" value="{{ old('kelas', $petugas->kelas) }}" maxlength="30" required>@error('kelas')<small class="text-danger">{{ $message }}</small>@enderror</div>
        <a href="{{ route('admin.petugas.show', $petugas) }}" class="btn btn-secondary">Kembali</a> <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
    </form>
</div></div></div></div></div>
@endsection
