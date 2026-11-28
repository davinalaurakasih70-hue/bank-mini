@extends('layouts.app')

@section('title', 'Tutup Kasir')

@section('content')
<div class="container-fluid">
    <h1 class="h3 mb-4 text-gray-800">Tutup Kasir · {{ $jadwalPiket->nama_sesi }}</h1>
    @if($existing)
        <div class="alert alert-warning">Admin meminta pemeriksaan ulang. Perubahan ini akan tercatat sebagai revisi ke-{{ $existing->revisi + 1 }}.</div>
    @endif
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
    <div class="row">
        <div class="col-xl-8 col-lg-10">
            <div class="card shadow mb-4">
                <div class="card-header py-3"><h2 class="h6 m-0 font-weight-bold text-primary">Ringkasan transaksi sesi</h2></div>
                <div class="card-body">
                    <dl class="row">
                        <dt class="col-sm-5">Total setoran</dt><dd class="col-sm-7">Rp {{ number_format($totalSetor / 100, 2, ',', '.') }}</dd>
                        <dt class="col-sm-5">Total penarikan</dt><dd class="col-sm-7">Rp {{ number_format($totalTarik / 100, 2, ',', '.') }}</dd>
                    </dl>
                    <p class="text-muted">Kas Seharusnya = Saldo Awal Kas + Total Setor − Total Tarik. Jika ada selisih, catatan wajib diisi.</p>
                    <form method="POST" action="{{ route('tutup-kasir.store', $jadwalPiket) }}">
                        @csrf
                        <div class="form-group"><label for="saldo_awal_kas">Saldo awal kas (Rp)</label><input id="saldo_awal_kas" type="number" name="saldo_awal_kas" min="0" step="1" class="form-control" value="{{ old('saldo_awal_kas', $existing?->saldo_awal_kas) }}" required>@error('saldo_awal_kas')<small class="text-danger">{{ $message }}</small>@enderror</div>
                        <div class="form-group"><label for="uang_fisik">Uang fisik yang tersedia (Rp)</label><input id="uang_fisik" type="number" name="uang_fisik" min="0" step="1" class="form-control" value="{{ old('uang_fisik', $existing?->uang_fisik) }}" required>@error('uang_fisik')<small class="text-danger">{{ $message }}</small>@enderror</div>
                        <div class="form-group"><label for="catatan">Catatan selisih atau keterangan <span class="text-muted">(wajib jika ada selisih)</span></label><textarea id="catatan" name="catatan" rows="3" maxlength="2000" class="form-control">{{ old('catatan', $existing?->catatan) }}</textarea>@error('catatan')<small class="text-danger">{{ $message }}</small>@enderror</div>
                        <a href="{{ route('tutup-kasir.index') }}" class="btn btn-secondary">Kembali</a>
                        <button type="submit" class="btn btn-primary">{{ $existing ? 'Kirim Revisi' : 'Kirim Tutup Kasir' }}</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
