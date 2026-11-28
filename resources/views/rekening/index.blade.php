@extends('layouts.app')

@section('title', 'Data Rekening')

@section('content')
<div class="container-fluid">
    <h1 class="h3 mb-4 text-gray-800">Data Rekening</h1>

    @if($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <div class="row">
        <div class="col-md-6 mb-4">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Jumlah Rekening Aktif</div>
                    <div class="h5 mb-0 font-weight-bold text-gray-800">{{ number_format($jumlahRekeningAktif) }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-6 mb-4">
            <div class="card border-left-secondary shadow h-100 py-2">
                <div class="card-body">
                    <div class="text-xs font-weight-bold text-secondary text-uppercase mb-1">Jumlah Rekening Nonaktif</div>
                    <div class="h5 mb-0 font-weight-bold text-gray-800">{{ number_format($jumlahRekeningNonaktif) }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <ul class="nav nav-tabs card-header-tabs">
                <li class="nav-item">
                    <a class="nav-link {{ $status === 'aktif' ? 'active font-weight-bold' : '' }}"
                        href="{{ route('rekening.index', array_filter(['status' => 'aktif', 'search' => $search !== '' ? $search : null])) }}">
                        Rekening Aktif <span class="badge badge-success ml-1">{{ number_format($jumlahRekeningAktif) }}</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ $status === 'nonaktif' ? 'active font-weight-bold' : '' }}"
                        href="{{ route('rekening.index', array_filter(['status' => 'nonaktif', 'search' => $search !== '' ? $search : null])) }}">
                        Rekening Nonaktif <span class="badge badge-secondary ml-1">{{ number_format($jumlahRekeningNonaktif) }}</span>
                    </a>
                </li>
            </ul>
        </div>

        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
                <h6 class="m-0 font-weight-bold text-primary">Daftar Rekening {{ $status === 'aktif' ? 'Aktif' : 'Nonaktif' }}</h6>
                <form method="GET" action="{{ route('rekening.index') }}" class="form-inline mt-2 mt-md-0">
                    <input type="hidden" name="status" value="{{ $status }}">
                    <label for="search-rekening" class="sr-only">Cari nasabah atau nomor rekening</label>
                    <input id="search-rekening" type="search" name="search" class="form-control form-control-sm mr-2 mb-2 mb-sm-0"
                        placeholder="Nama, identitas, atau rekening" value="{{ $search }}" maxlength="100">
                    <button class="btn btn-primary btn-sm" type="submit">Cari</button>
                    @if($search !== '')
                        <a href="{{ route('rekening.index', ['status' => $status]) }}" class="btn btn-link btn-sm">Hapus pencarian</a>
                    @endif
                </form>
            </div>

            <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead class="thead-light">
                        <tr>
                            <th>No</th><th>No. Rekening</th><th>Nama Nasabah</th><th>Jenis Nasabah</th>
                            <th>NIS / Identitas</th><th>Kelas</th><th>Saldo</th><th>Status</th><th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($rekenings as $rekening)
                            <tr>
                                <td>{{ $rekenings->firstItem() + $loop->index }}</td>
                                <td><span class="badge badge-light border font-weight-bold">{{ $rekening->no_rekening }}</span></td>
                                <td>{{ $rekening->nasabah->nama ?? 'Nasabah tidak tersedia' }}</td>
                                <td>{{ $rekening->nasabah ? ucfirst($rekening->nasabah->kategori) : '-' }}</td>
                                <td>{{ $rekening->nasabah->nis ?? '-' }}</td>
                                <td>{{ $rekening->nasabah?->kategori === 'siswa' ? ($rekening->nasabah->kelas ?: '-') : '-' }}</td>
                                <td class="font-weight-bold text-primary">Rp {{ number_format((float) $rekening->saldo, 0, ',', '.') }}</td>
                                <td><span class="badge badge-{{ $rekening->is_closed ? 'dark' : ($rekening->status === 'aktif' ? 'success' : 'secondary') }}">{{ $rekening->is_closed ? 'Ditutup' : ucfirst($rekening->status) }}</span></td>
                                <td><a href="{{ route('rekening.show', $rekening) }}" class="btn btn-info btn-sm">Detail</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="text-center text-muted">
                                @if($search !== '')
                                    Tidak ada rekening {{ $status }} yang cocok dengan pencarian.
                                @else
                                    Belum ada rekening {{ $status }}.
                                @endif
                            </td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $rekenings->withQueryString()->links() }}
        </div>
    </div>
</div>
@endsection
