@extends('layouts.app')

@section('title', 'Kenaikan Kelas dan Kelulusan')

@section('content')
<div class="container-fluid">
    <h1 class="h3 mb-2 text-gray-800">Kenaikan Kelas dan Kelulusan</h1>
    <p class="text-muted mb-4">Pengelolaan hanya mengubah kelas atau status aktif. Saldo dan transaksi siswa tetap tersimpan.</p>

    <div class="card shadow mb-4">
        <div class="card-header py-3"><h2 class="h6 m-0 font-weight-bold text-primary">Kelas siswa aktif</h2></div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered align-middle">
                    <thead class="thead-light"><tr><th>Kelas saat ini</th><th>Jumlah siswa</th><th>Kenaikan kelas</th><th>Kelulusan</th></tr></thead>
                    <tbody>
                    @forelse($kelas as $item)
                        <tr>
                            <td class="font-weight-bold">{{ $item->kelas }}</td>
                            <td>{{ number_format($item->jumlah_siswa) }}</td>
                            <td>
                                <form method="POST" action="{{ route('admin.nasabah.promote') }}" class="form-inline">
                                    @csrf
                                    <input type="hidden" name="kelas_asal" value="{{ $item->kelas }}">
                                    <label class="sr-only" for="kelas-baru-{{ $loop->index }}">Kelas baru</label>
                                    <input id="kelas-baru-{{ $loop->index }}" type="text" name="kelas_baru" maxlength="30" class="form-control form-control-sm mr-2 mb-2" placeholder="Kelas berikutnya" required>
                                    <button type="submit" class="btn btn-primary btn-sm mb-2">Pindahkan kelas</button>
                                </form>
                                @error('kelas_baru')<small class="text-danger">{{ $message }}</small>@enderror
                            </td>
                            <td>
                                <form method="POST" action="{{ route('admin.nasabah.graduate') }}">
                                    @csrf
                                    <input type="hidden" name="kelas" value="{{ $item->kelas }}">
                                    <div class="custom-control custom-checkbox mb-2">
                                        <input type="checkbox" class="custom-control-input" id="konfirmasi-lulus-{{ $loop->index }}" name="konfirmasi" value="1" required>
                                        <label class="custom-control-label small" for="konfirmasi-lulus-{{ $loop->index }}">Saya sudah memeriksa kelas ini</label>
                                    </div>
                                    <button type="submit" class="btn btn-outline-danger btn-sm">Tandai lulus & nonaktifkan</button>
                                </form>
                                @error('kelas')<small class="text-danger">{{ $message }}</small>@enderror
                                @error('konfirmasi')<small class="text-danger">{{ $message }}</small>@enderror
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted">Belum ada siswa aktif dengan kelas terdaftar.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card shadow mb-4">
        <div class="card-header py-3"><h2 class="h6 m-0 font-weight-bold text-warning">Siswa nonaktif dan rekening untuk ditinjau</h2></div>
        <div class="card-body">
            <p class="text-muted">Kelulusan tidak menghapus data. Untuk rekening bersaldo, Admin dapat memproses penarikan saldo akhir; rekening baru dapat ditutup setelah saldonya Rp0.</p>
            <div class="table-responsive">
                <table class="table table-bordered table-sm">
                    <thead class="thead-light"><tr><th>Nama</th><th>NIS</th><th>Kelas arsip</th><th>Rekening</th><th>Saldo tersimpan</th><th>Tindakan</th></tr></thead>
                    <tbody>
                    @forelse($siswaNonaktif as $siswa)
                        @foreach($siswa->rekenings as $rekening)
                            <tr>
                                <td>{{ $siswa->nama }}</td><td>{{ $siswa->nis }}</td><td>{{ $siswa->kelas }}</td>
                                <td>{{ $rekening->no_rekening }} · {{ $rekening->is_closed ? 'Ditutup' : ucfirst($rekening->status) }}</td>
                                <td>Rp {{ number_format((float) $rekening->saldo, 0, ',', '.') }}</td>
                                <td><a class="btn btn-info btn-sm" href="{{ route('rekening.show', $rekening) }}">Tinjau mutasi</a></td>
                            </tr>
                        @endforeach
                    @empty
                        <tr><td colspan="6" class="text-center text-muted">Belum ada siswa nonaktif.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            {{ $siswaNonaktif->withQueryString()->links() }}
        </div>
    </div>
</div>
@endsection
