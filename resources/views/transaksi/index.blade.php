@extends('layouts.app')

@section('title', 'Riwayat Transaksi')

@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <h1 class="h3 text-gray-800 mb-2 mb-sm-0">{{ auth()->user()->isAdmin() ? 'Monitoring Transaksi' : 'Riwayat Transaksi Saya' }}</h1>
        <a href="{{ route('transaksi.create') }}" class="btn btn-primary">Transaksi Baru</a>
    </div>

    @if($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <div class="card shadow mb-4">
        <div class="card-header py-3"><h6 class="m-0 font-weight-bold text-primary">Cari dan Filter Transaksi</h6></div>
        <div class="card-body">
            <form method="GET" action="{{ route('transaksi.index') }}" class="row align-items-end">
                <div class="col-lg-3 col-md-6 form-group">
                    <label for="search-transaksi">Kode, nama, identitas, atau rekening</label>
                    <input id="search-transaksi" type="search" name="search" class="form-control" value="{{ $search }}">
                </div>
                <div class="col-lg-2 col-md-6 form-group">
                    <label for="jenis">Jenis transaksi</label>
                    <select id="jenis" name="jenis" class="form-control">
                        <option value="">Semua jenis</option>
                        <option value="setoran" {{ $jenis === 'setoran' ? 'selected' : '' }}>Setor tunai</option>
                        <option value="penarikan" {{ $jenis === 'penarikan' ? 'selected' : '' }}>Tarik tunai</option>
                    </select>
                </div>
                <div class="col-lg-2 col-md-6 form-group">
                    <label for="status">Status</label>
                    <select id="status" name="status" class="form-control">
                        <option value="">Semua status</option>
                        <option value="sah" {{ $status === 'sah' ? 'selected' : '' }}>Sah</option>
                        <option value="dibatalkan" {{ $status === 'dibatalkan' ? 'selected' : '' }}>Dibatalkan</option>
                    </select>
                </div>
                @if(auth()->user()->isAdmin())
                    <div class="col-lg-2 col-md-6 form-group"><label for="petugas_id">Petugas</label><select id="petugas_id" name="petugas_id" class="form-control"><option value="">Semua Petugas</option>@foreach($petugasOptions as $petugasOption)<option value="{{ $petugasOption->id }}" {{ (string) $petugasId === (string) $petugasOption->id ? 'selected' : '' }}>{{ $petugasOption->name }} · {{ $petugasOption->nis }}</option>@endforeach</select></div>
                    <div class="col-lg-3 col-md-6 form-group"><label for="nasabah_id">Nasabah</label><select id="nasabah_id" name="nasabah_id" class="form-control"><option value="">Semua Nasabah</option>@foreach($nasabahOptions as $nasabahOption)<option value="{{ $nasabahOption->id }}" {{ (string) $nasabahId === (string) $nasabahOption->id ? 'selected' : '' }}>{{ $nasabahOption->nama }} · {{ $nasabahOption->nis }}</option>@endforeach</select></div>
                @endif
                <div class="col-lg-2 col-md-6 form-group">
                    <label for="tanggal_mulai">Tanggal mulai</label>
                    <input id="tanggal_mulai" type="date" name="tanggal_mulai" class="form-control" value="{{ $tanggalMulai }}">
                </div>
                <div class="col-lg-2 col-md-6 form-group">
                    <label for="tanggal_selesai">Tanggal selesai</label>
                    <input id="tanggal_selesai" type="date" name="tanggal_selesai" class="form-control" value="{{ $tanggalSelesai }}">
                </div>
                <div class="col-lg-3 form-group">
                    <button type="submit" class="btn btn-primary">Terapkan Filter</button>
                    <a href="{{ route('transaksi.index') }}" class="btn btn-link">Reset</a>
                </div>
            </form>
        </div>
        <div class="card-body pt-0">
            <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead class="thead-light">
                        <tr>
                            <th>Tanggal dan Waktu</th><th>Kode Transaksi</th><th>Nasabah</th><th>No. Rekening</th>
                            <th>Jenis</th><th>Nominal</th><th>Status</th><th>Saldo Sebelum</th><th>Saldo Sesudah</th><th>Petugas</th><th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transaksi as $item)
                            <tr>
                                <td>{{ $item->created_at->copy()->timezone('Asia/Jakarta')->format('d/m/Y H:i:s') }}</td>
                                <td>{{ $item->kode_transaksi }}</td>
                                <td>{{ $item->rekening->nasabah->nama ?? '-' }}</td>
                                <td>{{ $item->rekening->no_rekening ?? '-' }}</td>
                                <td><span class="badge badge-{{ $item->jenis === 'setoran' ? 'success' : 'danger' }}">{{ ucfirst($item->jenis) }}</span>@if($item->reversal_of_id)<small class="d-block text-muted">Reversal</small>@endif</td>
                                <td>Rp {{ number_format((float) $item->jumlah, 0, ',', '.') }}</td>
                                <td><span class="badge badge-{{ $item->status === 'dibatalkan' ? 'danger' : 'success' }}">{{ ucfirst($item->status) }}</span></td>
                                <td>{{ $item->saldo_sebelum !== null ? 'Rp ' . number_format((float) $item->saldo_sebelum, 0, ',', '.') : 'Tidak tersedia' }}</td>
                                <td>{{ $item->saldo_sesudah !== null ? 'Rp ' . number_format((float) $item->saldo_sesudah, 0, ',', '.') : 'Tidak tersedia' }}</td>
                                <td>{{ $item->user->name ?? '-' }}</td>
                                <td class="text-nowrap">
                                    <a href="{{ route('transaksi.show', $item) }}" class="btn btn-info btn-sm">Detail</a>
                                    <a href="{{ route('transaksi.struk', $item) }}" class="btn btn-secondary btn-sm">Struk</a>
                                    @if(auth()->user()->isAdmin() && $item->status === 'sah' && $item->reversal_of_id === null)
                                        <a href="{{ route('admin.transaksi.reversal.create', $item) }}" class="btn btn-danger btn-sm">Reversal</a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="11" class="text-center text-muted">Tidak ada transaksi yang sesuai filter.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $transaksi->withQueryString()->links() }}
        </div>
    </div>
</div>
@endsection
