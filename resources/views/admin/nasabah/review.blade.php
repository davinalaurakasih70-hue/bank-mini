@extends('layouts.app')

@section('title', 'Nasabah Perlu Ditinjau')

@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
        <div><h1 class="h3 mb-1 text-gray-800">Nasabah Perlu Ditinjau</h1><p class="text-muted mb-0">Belum ada transaksi sah sejak {{ $cutoff->format('d/m/Y') }} (ambang {{ $reviewMonths }} bulan). Status tidak berubah otomatis.</p></div>
        <a href="{{ route('admin.nasabah.kesiswaan') }}" class="btn btn-outline-primary mt-2">Kenaikan kelas & kelulusan</a>
    </div>

    <div class="card shadow mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.nasabah.review') }}" class="form-inline">
                <label for="review-search" class="sr-only">Cari nasabah</label>
                <input id="review-search" type="search" name="search" class="form-control mr-2 mb-2" placeholder="Nama, identitas, atau kelas" value="{{ $search }}" maxlength="100">
                <button type="submit" class="btn btn-primary mb-2">Cari</button>
                @if($search !== '')<a href="{{ route('admin.nasabah.review') }}" class="btn btn-link mb-2">Hapus pencarian</a>@endif
            </form>
            <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead class="thead-light"><tr><th>Nama</th><th>Jenis</th><th>Identitas</th><th>Kelas</th><th>Transaksi terakhir</th><th>Lama tidak bertransaksi</th><th>Saldo aktif tersisa</th><th>Aksi</th></tr></thead>
                    <tbody>
                    @forelse($nasabah as $item)
                        @php($transaksiTerakhir = $item->transaksi_terakhir_pada ? \Carbon\CarbonImmutable::parse($item->transaksi_terakhir_pada, 'UTC')->setTimezone('Asia/Jakarta') : null)
                        <tr>
                            <td>{{ $item->nama }}</td><td>{{ ucfirst($item->kategori) }}</td><td>{{ $item->nis }}</td><td>{{ $item->kategori === 'siswa' ? ($item->kelas ?: '-') : '-' }}</td>
                            <td>{{ $transaksiTerakhir?->format('d/m/Y H:i') ?? 'Belum pernah bertransaksi' }}</td>
                            <td>{{ $transaksiTerakhir ? $transaksiTerakhir->locale('id')->diffForHumans(now('Asia/Jakarta'), true) : 'Belum pernah bertransaksi' }}</td>
                            <td>Rp {{ number_format((float) $item->total_saldo, 0, ',', '.') }}</td>
                            <td><a href="{{ route('nasabah.show', $item->id) }}" class="btn btn-info btn-sm">Detail</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted">Tidak ada nasabah yang perlu ditinjau pada pencarian ini.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            {{ $nasabah->withQueryString()->links() }}
        </div>
    </div>
</div>
@endsection
