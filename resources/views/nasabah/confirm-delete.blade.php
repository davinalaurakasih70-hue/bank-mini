@extends('layouts.app')

@section('title', 'Konfirmasi Penonaktifan Nasabah')

@section('content')
<div class="container-fluid">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <h1 class="h3 mb-4 text-gray-800">Konfirmasi Penonaktifan Nasabah</h1>
            <div class="card border-left-danger shadow mb-4">
                <div class="card-body">
                    <p>Nasabah <strong>{{ $nasabah->nama }}</strong> ({{ $nasabah->nis }}) akan dinonaktifkan.</p>
                    <p>Rekening terkait akan menjadi nonaktif. Saldo, rekening, dan riwayat transaksi akan tetap tersimpan.</p>

                    <div class="table-responsive mb-4">
                        <table class="table table-sm table-bordered">
                            <thead class="thead-light"><tr><th>No. Rekening</th><th>Saldo tersimpan</th><th>Jumlah transaksi</th></tr></thead>
                            <tbody>
                                @forelse($nasabah->rekenings as $rekening)
                                    <tr>
                                        <td>{{ $rekening->no_rekening }}</td>
                                        <td>Rp {{ number_format((float) $rekening->saldo, 0, ',', '.') }}</td>
                                        <td>{{ $rekening->transaksis_count }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="text-center">Nasabah ini belum memiliki rekening.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <form action="{{ route('nasabah.destroy', $nasabah) }}" method="POST">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger">Ya, nonaktifkan nasabah</button>
                        <a href="{{ route('nasabah.show', $nasabah) }}" class="btn btn-secondary">Batal</a>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
