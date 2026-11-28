@extends('layouts.app')

@section('title', 'Tutup Kasir dan Rekonsiliasi')

@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <h1 class="h3 text-gray-800 mb-2 mb-sm-0">{{ auth()->user()->isAdmin() ? 'Rekonsiliasi Kas Harian' : 'Tutup Kasir' }}</h1>
    </div>

    @if(auth()->user()->isPetugas())
        <div class="card shadow mb-4">
            <div class="card-header py-3"><h2 class="h6 m-0 font-weight-bold text-primary">Sesi yang dapat ditutup</h2></div>
            <div class="card-body">
                @forelse($jadwalPj as $jadwal)
                    <div class="d-flex flex-wrap justify-content-between align-items-center border-bottom py-2">
                        <div><strong>{{ $jadwal->nama_sesi }}</strong><br><small class="text-muted">{{ \Carbon\CarbonImmutable::parse($jadwal->starts_at, 'Asia/Jakarta')->format('d/m/Y H:i') }}–{{ \Carbon\CarbonImmutable::parse($jadwal->ends_at, 'Asia/Jakarta')->format('H:i') }} WIB · Penanggung Jawab Kas</small></div>
                        <a href="{{ route('tutup-kasir.create', $jadwal) }}" class="btn btn-primary btn-sm mt-2 mt-sm-0">Isi Tutup Kasir</a>
                    </div>
                @empty
                    <p class="text-muted mb-0">Tidak ada sesi piket aktif yang menetapkan Anda sebagai Penanggung Jawab Kas.</p>
                @endforelse
            </div>
        </div>
    @endif

    <div class="card shadow mb-4">
        <div class="card-header py-3"><h2 class="h6 m-0 font-weight-bold text-primary">{{ auth()->user()->isAdmin() ? 'Semua laporan tutup kasir' : 'Riwayat tutup kasir saya' }}</h2></div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead class="thead-light"><tr><th>Sesi</th><th>Penanggung Jawab</th><th>Saldo Awal</th><th>Kas Seharusnya</th><th>Uang Fisik</th><th>Selisih</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody>
                        @forelse($tutupKasirs as $item)
                            <tr>
                                <td>{{ $item->penanggungJawabJadwal->nama_sesi ?? $item->sesi }}</td>
                                <td>{{ $item->user->name ?? '-' }}</td>
                                <td>Rp {{ number_format((float) $item->saldo_awal_kas, 0, ',', '.') }}</td>
                                <td>Rp {{ number_format((float) $item->kas_seharusnya, 0, ',', '.') }}</td>
                                <td>Rp {{ number_format((float) $item->uang_fisik, 0, ',', '.') }}</td>
                                <td class="{{ (float) $item->selisih === 0.0 ? '' : 'font-weight-bold text-danger' }}">Rp {{ number_format((float) $item->selisih, 0, ',', '.') }}</td>
                                <td><span class="badge badge-{{ $item->status === 'disetujui' ? 'success' : ($item->status === 'perlu_pemeriksaan' ? 'warning' : 'secondary') }}">{{ str_replace('_', ' ', ucfirst($item->status)) }}</span></td>
                                <td><a href="{{ route('tutup-kasir.show', $item) }}" class="btn btn-info btn-sm">Detail</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center text-muted">Belum ada laporan tutup kasir.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $tutupKasirs->withQueryString()->links() }}
        </div>
    </div>
</div>
@endsection
