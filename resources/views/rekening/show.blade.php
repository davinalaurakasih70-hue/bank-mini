@extends('layouts.app')

@section('title', 'Detail Rekening')

@section('content')
<div class="container-fluid">
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <h1 class="h3 text-gray-800 mb-2 mb-sm-0">Detail Rekening</h1>
        <div>
            <a href="{{ route('rekening.buku-tabungan', $rekening) }}" class="btn btn-outline-primary btn-sm">Cetak Buku Tabungan</a>
            <a href="{{ route('rekening.index', ['status' => $rekening->status]) }}" class="btn btn-secondary btn-sm">Kembali ke Data Rekening</a>
        </div>
    </div>

    <div class="card shadow mb-4">
        <div class="card-header py-3"><h6 class="m-0 font-weight-bold text-primary">Buku Tabungan</h6></div>
        <div class="card-body">
            <div class="row">
                <div class="col-lg-7">
                    <dl class="row">
                        <dt class="col-sm-5">Nomor Rekening</dt><dd class="col-sm-7">{{ $rekening->no_rekening }}</dd>
                        <dt class="col-sm-5">Nama Pemilik</dt><dd class="col-sm-7">{{ $rekening->nasabah->nama ?? '-' }}</dd>
                        <dt class="col-sm-5">Kategori</dt><dd class="col-sm-7">{{ $rekening->nasabah ? ucfirst($rekening->nasabah->kategori) : '-' }}</dd>
                        <dt class="col-sm-5">NIS / NIP / Identitas</dt><dd class="col-sm-7">{{ $rekening->nasabah->nis ?? '-' }}</dd>
                        <dt class="col-sm-5">Kelas</dt><dd class="col-sm-7">{{ $rekening->nasabah->kelas ?? '-' }}</dd>
                        <dt class="col-sm-5">Status Rekening</dt>
                        <dd class="col-sm-7"><span class="badge badge-{{ $rekening->is_closed ? 'dark' : ($rekening->status === 'aktif' ? 'success' : 'secondary') }}">{{ $rekening->is_closed ? 'Ditutup' : ucfirst($rekening->status) }}</span></dd>
                    </dl>
                </div>
                <div class="col-lg-5 text-lg-right">
                    <span class="text-muted">Saldo saat ini</span>
                    <h2 class="font-weight-bold text-primary">Rp {{ number_format((float) $rekening->saldo, 0, ',', '.') }}</h2>
                    @if(auth()->user()->isAdmin() && !$rekening->is_closed && (float) $rekening->saldo === 0.0)
                        <form action="{{ route('rekening.close', $rekening) }}" method="POST" class="d-inline-block">
                            @csrf
                            <button type="submit" class="btn btn-outline-danger btn-sm">Tutup rekening saldo Rp0</button>
                        </form>
                    @endif
                    @if(auth()->user()->isAdmin() && $rekening->is_closed && $rekening->nasabah && !$rekening->nasabah->trashed())
                        <form action="{{ route('rekening.update-status', $rekening) }}" method="POST" class="d-inline-block">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status" value="aktif">
                            <button type="submit" class="btn btn-outline-success btn-sm">Aktifkan rekening lama</button>
                        </form>
                    @elseif($rekening->nasabah && !$rekening->nasabah->trashed() && !$rekening->is_closed)
                        <form action="{{ route('rekening.update-status', $rekening) }}" method="POST" class="d-inline-block">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status" value="{{ $rekening->status === 'aktif' ? 'nonaktif' : 'aktif' }}">
                            <button type="submit" class="btn btn-{{ $rekening->status === 'aktif' ? 'outline-danger' : 'outline-success' }} btn-sm">
                                {{ $rekening->status === 'aktif' ? 'Nonaktifkan rekening' : 'Aktifkan rekening' }}
                            </button>
                        </form>
                        <p class="small text-muted mt-2">Perubahan status tidak mengubah saldo atau riwayat.</p>
                    @else
                        <p class="small text-danger">Pemilik nasabah sudah dinonaktifkan.</p>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow mb-4">
        <div class="card-header py-3"><h6 class="m-0 font-weight-bold text-primary">Riwayat Mutasi Rekening</h6></div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-sm">
                    <thead class="thead-light">
                        <tr><th>Tanggal dan Waktu</th><th>Kode Transaksi</th><th>Jenis</th><th>Nominal</th><th>Saldo Sebelum</th><th>Saldo Sesudah</th><th>Petugas</th></tr>
                    </thead>
                    <tbody>
                        @forelse($transaksi as $item)
                            <tr>
                                <td>{{ $item->created_at->format('d/m/Y H:i:s') }}</td>
                                <td><a href="{{ route('transaksi.show', $item) }}">{{ $item->kode_transaksi }}</a></td>
                                <td>{{ $item->jenis === 'setoran' ? 'Setor Tunai' : 'Tarik Tunai' }}</td>
                                <td>Rp {{ number_format((float) $item->jumlah, 0, ',', '.') }}</td>
                                <td>{{ $item->saldo_sebelum !== null ? 'Rp ' . number_format((float) $item->saldo_sebelum, 0, ',', '.') : 'Tidak tersedia' }}</td>
                                <td>{{ $item->saldo_sesudah !== null ? 'Rp ' . number_format((float) $item->saldo_sesudah, 0, ',', '.') : 'Tidak tersedia' }}</td>
                                <td>{{ $item->user->name ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted">Belum ada mutasi rekening.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $transaksi->withQueryString()->links() }}
        </div>
    </div>
</div>
@endsection
