@extends('layouts.app')

@section('title', 'Import Petugas')

@section('content')
<div class="container-fluid"><h1 class="h3 mb-4 text-gray-800">Import Akun Petugas dari CSV</h1><div class="row"><div class="col-lg-8"><div class="card shadow mb-4"><div class="card-header py-3"><h2 class="h6 m-0 font-weight-bold text-primary">Pilih berkas CSV</h2></div><div class="card-body">
    <p>Susunan kolom: <code>Nama,NIS,Kelas</code>. Baris judul boleh disertakan. Sistem melewati data ganda, melaporkan alasan setiap baris gagal, dan membuat kata sandi sementara berbeda untuk setiap akun baru.</p>
    <form method="POST" action="{{ route('admin.petugas.import.store') }}" enctype="multipart/form-data">@csrf<div class="form-group"><label for="file">Berkas CSV / TXT (maksimal 5 MB)</label><input id="file" type="file" name="file" class="form-control-file" accept=".csv,.txt" required>@error('file')<small class="text-danger">{{ $message }}</small>@enderror</div><a href="{{ route('admin.petugas.index') }}" class="btn btn-secondary">Kembali</a> <button type="submit" class="btn btn-primary">Import Petugas</button></form>
</div></div></div></div></div>
@endsection
