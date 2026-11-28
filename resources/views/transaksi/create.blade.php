@extends('layouts.app')

@section('title', $jenisPilihan === 'setoran' ? 'Setor Tunai' : 'Tarik Tunai')

@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <h1 class="h3 text-gray-800 mb-2 mb-sm-0">{{ $jenisPilihan === 'setoran' ? 'Setor Tunai' : 'Tarik Tunai' }}</h1>
        <a href="{{ route('transaksi.index') }}" class="btn btn-secondary btn-sm">Kembali ke Riwayat</a>
    </div>

    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if($selectionError)
        <div class="alert alert-warning">{{ $selectionError }}</div>
    @endif

    <div class="card shadow mb-4">
        <div class="card-header py-3"><h6 class="m-0 font-weight-bold text-primary">1. Cari nasabah atau rekening</h6></div>
        <div class="card-body">
            <form method="GET" action="{{ route('transaksi.create') }}" class="row align-items-end">
                <input type="hidden" name="jenis" value="{{ $jenisPilihan }}">
                <div class="col-lg-9 form-group mb-lg-0">
                    <label for="search-rekening">Nama nasabah, NIS/identitas, atau nomor rekening</label>
                    <input id="search-rekening" type="search" name="search" class="form-control"
                        value="{{ $search }}" maxlength="100" placeholder="Contoh: Budi, NIS-123, atau 10000001">
                </div>
                <div class="col-lg-3 mt-3 mt-lg-0">
                    <button type="submit" class="btn btn-primary">Cari</button>
                    <a href="{{ route('transaksi.create', ['jenis' => $jenisPilihan]) }}" class="btn btn-link">Bersihkan</a>
                </div>
                @if(auth()->user()->isAdmin() && $jenisPilihan === 'penarikan')
                    <div class="col-12 mt-3">
                        <div class="custom-control custom-checkbox">
                            <input type="checkbox" class="custom-control-input" id="saldo_akhir" name="saldo_akhir" value="1" {{ $saldoAkhir ? 'checked' : '' }}>
                            <label class="custom-control-label" for="saldo_akhir">Tampilkan rekening nonaktif untuk penarikan saldo akhir oleh Admin</label>
                        </div>
                    </div>
                @endif
            </form>
        </div>
    </div>

    @if($search !== '')
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">2. {{ $bolehPilihNonaktif ? 'Pilih rekening untuk penarikan saldo akhir' : 'Pilih rekening aktif' }}</h6>
                <small class="text-muted">Maksimal 10 hasil ditampilkan per halaman.</small>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover">
                        <thead class="thead-light">
                            <tr>
                                <th>Nama Nasabah</th><th>Jenis</th><th>Identitas</th><th>Kelas</th>
                                <th>No. Rekening</th><th>Saldo Saat Ini</th><th>Status</th><th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($rekening as $item)
                                <tr>
                                    <td>{{ $item->nasabah->nama }}</td>
                                    <td>{{ ucfirst($item->nasabah->kategori) }}</td>
                                    <td>{{ $item->nasabah->nis }}</td>
                                    <td>{{ $item->nasabah->kategori === 'siswa' ? ($item->nasabah->kelas ?: '-') : '-' }}</td>
                                    <td>{{ $item->no_rekening }}</td>
                                    <td>Rp {{ number_format((float) $item->saldo, 0, ',', '.') }}</td>
                                    <td><span class="badge badge-{{ $item->status === 'aktif' && ! $item->nasabah->trashed() ? 'success' : 'secondary' }}">{{ $item->status === 'aktif' && ! $item->nasabah->trashed() ? 'Aktif' : 'Nonaktif' }}</span></td>
                                    <td>
                                        <form method="GET" action="{{ route('transaksi.create') }}">
                                            <input type="hidden" name="search" value="{{ $search }}">
                                            <input type="hidden" name="jenis" value="{{ $jenisPilihan }}">
                                            <input type="hidden" name="rekening_id" value="{{ $item->id }}">
                                            @if($saldoAkhir)<input type="hidden" name="saldo_akhir" value="1">@endif
                                            <button type="submit" class="btn btn-primary btn-sm">Pilih</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="text-center text-muted">Nasabah atau rekening tidak ditemukan, atau rekeningnya tidak memenuhi status untuk transaksi.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                {{ $rekening->withQueryString()->links() }}
            </div>
        </div>
    @else
        <div class="alert alert-info">Masukkan nama, NIS/identitas, atau nomor rekening untuk mencari rekening yang dapat digunakan.</div>
    @endif

    @if($rekeningTerpilih)
        <div class="card border-left-primary shadow mb-4">
            <div class="card-header py-3"><h6 class="m-0 font-weight-bold text-primary">3. Nasabah dan rekening terpilih</h6></div>
            <div class="card-body">
                @if($saldoAkhir && ($rekeningTerpilih->status !== 'aktif' || $rekeningTerpilih->nasabah->trashed()))
                    <div class="alert alert-warning">Penarikan saldo akhir khusus Admin. Transaksi harus menghabiskan seluruh saldo dan tidak mengaktifkan kembali rekening.</div>
                @endif
                <div class="row">
                    <div class="col-md-6">
                        <dl class="row mb-0">
                            <dt class="col-sm-5">Nama Nasabah</dt><dd class="col-sm-7">{{ $rekeningTerpilih->nasabah->nama }}</dd>
                            <dt class="col-sm-5">Jenis Nasabah</dt><dd class="col-sm-7">{{ ucfirst($rekeningTerpilih->nasabah->kategori) }}</dd>
                            <dt class="col-sm-5">Identitas</dt><dd class="col-sm-7">{{ $rekeningTerpilih->nasabah->nis }}</dd>
                            @if($rekeningTerpilih->nasabah->kategori === 'siswa')
                                <dt class="col-sm-5">Kelas</dt><dd class="col-sm-7">{{ $rekeningTerpilih->nasabah->kelas ?: '-' }}</dd>
                            @endif
                        </dl>
                    </div>
                    <div class="col-md-6">
                        <dl class="row mb-0">
                            <dt class="col-sm-5">Nomor Rekening</dt><dd class="col-sm-7">{{ $rekeningTerpilih->no_rekening }}</dd>
                            <dt class="col-sm-5">Saldo Sebelum</dt><dd class="col-sm-7 font-weight-bold text-primary">Rp {{ number_format((float) $rekeningTerpilih->saldo, 0, ',', '.') }}</dd>
                            <dt class="col-sm-5">Status Rekening</dt><dd class="col-sm-7"><span class="badge badge-{{ $rekeningTerpilih->status === 'aktif' && ! $rekeningTerpilih->nasabah->trashed() ? 'success' : 'secondary' }}">{{ $rekeningTerpilih->status === 'aktif' && ! $rekeningTerpilih->nasabah->trashed() ? 'Aktif' : 'Nonaktif' }}</span></dd>
                        </dl>
                    </div>
                </div>
                <small class="form-text text-muted mt-2">Saldo diperiksa ulang saat transaksi disimpan; snapshot pada bukti transaksi menunjukkan saldo tepat saat pemrosesan.</small>
            </div>
        </div>

        <div class="card shadow mb-4">
            <div class="card-header py-3"><h6 class="m-0 font-weight-bold text-primary">4. Data transaksi</h6></div>
            <div class="card-body">
                <p class="text-muted">Tanggal dan waktu transaksi dicatat otomatis saat transaksi berhasil disimpan. Waktu server sekarang: {{ $waktuSekarang->format('d/m/Y H:i:s') }}.</p>
                <form action="{{ route('transaksi.store') }}" method="POST">
                    @csrf
                    <input type="hidden" name="rekening_id" value="{{ $rekeningTerpilih->id }}">
                    <input type="hidden" name="jenis" value="{{ $jenisPilihan }}">
                    @if($saldoAkhir)<input type="hidden" name="saldo_akhir" value="1">@endif

                    <div class="form-group">
                        <label for="jumlah" class="font-weight-bold">Nominal (Rp) <span class="text-danger">*</span></label>
                        <input id="jumlah" type="number" name="jumlah" class="form-control" min="1" step="1"
                            value="{{ old('jumlah') }}" required>
                        <small class="form-text text-muted">Masukkan bilangan bulat. Setoran minimal Rp {{ number_format($setoranMinimal, 0, ',', '.') }}.@if($jenisPilihan === 'penarikan') Saldo minimal mengendap Rp {{ number_format($saldoMinimal, 0, ',', '.') }}.@endif</small>
                        @error('jumlah')<small class="text-danger">{{ $message }}</small>@enderror
                    </div>

                    <div class="form-group">
                        <label for="keterangan" class="font-weight-bold">Keterangan <span class="text-muted">(opsional)</span></label>
                        <input id="keterangan" type="text" name="keterangan" class="form-control" maxlength="255"
                            value="{{ old('keterangan') }}" placeholder="Contoh: Setoran tabungan mingguan">
                        @error('keterangan')<small class="text-danger">{{ $message }}</small>@enderror
                    </div>

                    <a href="{{ route('transaksi.create', ['jenis' => $jenisPilihan, 'search' => $search]) }}" class="btn btn-secondary">Pilih Rekening Lain</a>
                    <button type="submit" class="btn btn-primary">Simpan Transaksi</button>
                </form>
            </div>
        </div>
    @endif
</div>
@endsection
