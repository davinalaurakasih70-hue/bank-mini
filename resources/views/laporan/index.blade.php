@extends('layouts.app')

@section('title', 'Laporan Transaksi')

@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <h1 class="h3 text-gray-800 mb-2 mb-sm-0">Laporan Transaksi</h1>
        <div class="d-flex flex-wrap">
            <a href="{{ route('laporan.cetak', ['tanggal_mulai' => $tanggalMulai, 'tanggal_selesai' => $tanggalSelesai, 'jenis' => $jenis]) }}" class="btn btn-outline-primary btn-sm mr-2 mb-2">Lihat Versi Cetak</a>
            <a href="{{ route('laporan.pdf', ['tanggal_mulai' => $tanggalMulai, 'tanggal_selesai' => $tanggalSelesai, 'jenis' => $jenis]) }}" class="btn btn-danger btn-sm mr-2 mb-2">Ekspor PDF</a>
            <a href="{{ route('laporan.excel', ['tanggal_mulai' => $tanggalMulai, 'tanggal_selesai' => $tanggalSelesai, 'jenis' => $jenis]) }}" class="btn btn-success btn-sm mb-2">Ekspor Excel</a>
        </div>
    </div>

    @if($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <div class="card shadow mb-4">
        <div class="card-header py-3"><h6 class="m-0 font-weight-bold text-primary">Filter Laporan</h6></div>
        <div class="card-body">
            <form method="GET" action="{{ route('laporan.index') }}" class="row align-items-end">
                <div class="col-md-3 form-group">
                    <label for="tanggal_mulai" class="font-weight-bold">Dari tanggal</label>
                    <input id="tanggal_mulai" type="date" name="tanggal_mulai" class="form-control" value="{{ $tanggalMulai }}" {{ auth()->user()->isPetugas() ? 'readonly' : '' }} required>
                </div>
                <div class="col-md-3 form-group">
                    <label for="tanggal_selesai" class="font-weight-bold">Sampai tanggal</label>
                    <input id="tanggal_selesai" type="date" name="tanggal_selesai" class="form-control" value="{{ $tanggalSelesai }}" {{ auth()->user()->isPetugas() ? 'readonly' : '' }} required>
                </div>
                <div class="col-md-3 form-group">
                    <label for="jenis" class="font-weight-bold">Jenis transaksi</label>
                    <select id="jenis" name="jenis" class="form-control">
                        <option value="semua" {{ $jenis === 'semua' ? 'selected' : '' }}>Semua</option>
                        <option value="setoran" {{ $jenis === 'setoran' ? 'selected' : '' }}>Setor tunai</option>
                        <option value="penarikan" {{ $jenis === 'penarikan' ? 'selected' : '' }}>Tarik tunai</option>
                    </select>
                </div>
                <div class="col-md-3 form-group">
                    <button class="btn btn-primary btn-block" type="submit">Terapkan Filter</button>
                </div>
            </form>
        </div>
    </div>

    <div class="row">
        <div class="col-xl-3 col-md-6 mb-4"><div class="card border-left-success shadow h-100 py-2"><div class="card-body">
            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Total Setor Tunai</div>
            <div class="h5 mb-0 font-weight-bold">Rp {{ number_format((float) $totalSetoran, 2, ',', '.') }}</div>
        </div></div></div>
        <div class="col-xl-3 col-md-6 mb-4"><div class="card border-left-danger shadow h-100 py-2"><div class="card-body">
            <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">Total Tarik Tunai</div>
            <div class="h5 mb-0 font-weight-bold">Rp {{ number_format((float) $totalPenarikan, 2, ',', '.') }}</div>
        </div></div></div>
        <div class="col-xl-3 col-md-6 mb-4"><div class="card border-left-info shadow h-100 py-2"><div class="card-body">
            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Selisih Setoran dan Penarikan</div>
            <div class="h5 mb-0 font-weight-bold">Rp {{ number_format((float) $saldoBersih, 2, ',', '.') }}</div>
        </div></div></div>
        <div class="col-xl-3 col-md-6 mb-4"><div class="card border-left-warning shadow h-100 py-2"><div class="card-body">
            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">Jumlah Transaksi</div>
            <div class="h5 mb-0 font-weight-bold">{{ number_format($totalTransaksi) }}</div>
        </div></div></div>
    </div>

    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Transaksi {{ date('d/m/Y', strtotime($tanggalMulai)) }} s.d. {{ date('d/m/Y', strtotime($tanggalSelesai)) }} · {{ ucfirst($jenis) }}</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-sm">
                    <thead class="thead-light">
                        <tr><th>Tanggal dan Waktu</th><th>Kode</th><th>No. Rekening</th><th>Nasabah</th><th>Identitas</th><th>Jenis</th><th>Nominal</th><th>Saldo Sebelum</th><th>Saldo Sesudah</th><th>Petugas</th></tr>
                    </thead>
                    <tbody>
                        @forelse($transaksi as $item)
                            <tr>
                                <td>{{ $item->created_at->copy()->timezone('Asia/Jakarta')->format('d/m/Y H:i:s') }}</td>
                                <td>{{ $item->kode_transaksi }}</td>
                                <td>{{ $item->rekening->no_rekening ?? '-' }}</td>
                                <td>{{ $item->rekening->nasabah->nama ?? '-' }}</td>
                                <td>{{ $item->rekening->nasabah->nis ?? '-' }}</td>
                                <td>{{ $item->jenis === 'setoran' ? 'Setor' : 'Tarik' }}</td>
                                <td>Rp {{ number_format((float) $item->jumlah, 2, ',', '.') }}</td>
                                <td>{{ $item->saldo_sebelum !== null ? 'Rp ' . number_format((float) $item->saldo_sebelum, 2, ',', '.') : 'Tidak tersedia' }}</td>
                                <td>{{ $item->saldo_sesudah !== null ? 'Rp ' . number_format((float) $item->saldo_sesudah, 2, ',', '.') : 'Tidak tersedia' }}</td>
                                <td>{{ $item->user->name ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="10" class="text-center text-muted">Tidak ada transaksi pada rentang dan jenis yang dipilih.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @if(auth()->user()->isAdmin())
        <div class="card shadow mb-4">
            <div class="card-header py-3"><h2 class="h6 m-0 font-weight-bold text-warning">Transaksi dibatalkan pada periode ini</h2></div>
            <div class="card-body table-responsive">
                <table class="table table-bordered table-sm">
                    <thead class="thead-light"><tr><th>Tanggal</th><th>Kode asli</th><th>Nasabah</th><th>Jenis</th><th>Nominal</th><th>Kode reversal</th><th>Alasan</th></tr></thead>
                    <tbody>
                    @forelse($transaksiDibatalkan as $item)
                        <tr>
                            <td>{{ $item->created_at->copy()->timezone('Asia/Jakarta')->format('d/m/Y H:i:s') }}</td>
                            <td><a href="{{ route('transaksi.show', $item) }}">{{ $item->kode_transaksi }}</a></td>
                            <td>{{ $item->rekening->nasabah->nama ?? '-' }}</td>
                            <td>{{ $item->jenis === 'setoran' ? 'Setor' : 'Tarik' }}</td>
                            <td>Rp {{ number_format((float) $item->jumlah, 2, ',', '.') }}</td>
                            <td>{{ $item->reversedBy->kode_transaksi ?? '-' }}</td>
                            <td>{{ $item->reversedBy->keterangan ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted">Tidak ada transaksi dibatalkan pada filter ini.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection
