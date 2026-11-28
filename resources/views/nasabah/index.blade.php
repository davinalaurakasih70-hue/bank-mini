@extends('layouts.app')

@section('title', 'Data Nasabah')

@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <h1 class="h3 text-gray-800 mb-2 mb-sm-0">Data Nasabah</h1>
        <a href="{{ route('nasabah.create') }}" class="btn btn-primary">Tambah Nasabah</a>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <div class="card shadow mb-4">
        <div class="card-header py-3 d-flex flex-wrap justify-content-between align-items-center">
            <h6 class="m-0 font-weight-bold text-primary">Daftar Nasabah</h6>
            <form method="GET" action="{{ route('nasabah.index') }}" class="form-inline mt-2 mt-md-0">
                <label for="search-nasabah" class="sr-only">Cari nama atau nomor identitas</label>
                <input id="search-nasabah" type="search" name="search" class="form-control form-control-sm mr-2 mb-2 mb-sm-0"
                    placeholder="Nama atau NIS/NIP" value="{{ $search }}">
                <button class="btn btn-primary btn-sm" type="submit">Cari</button>
                @if($search !== '')
                    <a href="{{ route('nasabah.index') }}" class="btn btn-link btn-sm">Hapus pencarian</a>
                @endif
            </form>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead class="thead-light">
                        <tr>
                            <th>No</th>
                            <th>Kategori</th>
                            <th>NIS / NIP / Identitas</th>
                            <th>Nama</th>
                            <th>Kelas</th>
                            <th>No. HP</th>
                            <th>Rekening</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($nasabah as $item)
                            <tr>
                                <td>{{ $nasabah->firstItem() + $loop->index }}</td>
                                <td>{{ ucfirst($item->kategori) }}</td>
                                <td>{{ $item->nis }}</td>
                                <td>{{ $item->nama }}</td>
                                <td>{{ $item->kelas ?: '-' }}</td>
                                <td>{{ $item->no_hp ?: '-' }}</td>
                                <td>{{ $item->rekenings_count }}</td>
                                <td class="text-nowrap">
                                    <a href="{{ route('nasabah.show', $item) }}" class="btn btn-info btn-sm">Detail</a>
                                    <a href="{{ route('nasabah.edit', $item) }}" class="btn btn-warning btn-sm">Edit</a>
                                    <a href="{{ route('nasabah.confirm-delete', $item) }}" class="btn btn-danger btn-sm">Nonaktifkan</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center text-muted">Belum ada data nasabah.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $nasabah->withQueryString()->links() }}
        </div>
    </div>
</div>
@endsection
