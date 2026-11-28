@extends('layouts.app')

@section('title', 'Detail Tutup Kasir')

@section('content')
<div class="container-fluid">
    <h1 class="h3 mb-4 text-gray-800">Detail Tutup Kasir · {{ $tutupKasir->penanggungJawabJadwal->nama_sesi ?? $tutupKasir->sesi }}</h1>
    <div class="row">
        <div class="col-xl-8 col-lg-10">
            <div class="card shadow mb-4">
                <div class="card-header py-3"><h2 class="h6 m-0 font-weight-bold text-primary">Rekonsiliasi sesi</h2></div>
                <div class="card-body">
                    <dl class="row">
                        <dt class="col-sm-5">Penanggung Jawab Kas</dt><dd class="col-sm-7">{{ $tutupKasir->user->name ?? '-' }}</dd>
                        <dt class="col-sm-5">Dikirim</dt><dd class="col-sm-7">{{ $tutupKasir->dikirim_pada?->copy()->timezone('Asia/Jakarta')->format('d/m/Y H:i:s') }} WIB</dd>
                        <dt class="col-sm-5">Saldo Awal Kas</dt><dd class="col-sm-7">Rp {{ number_format((float) $tutupKasir->saldo_awal_kas, 0, ',', '.') }}</dd>
                        <dt class="col-sm-5">Total Setor</dt><dd class="col-sm-7">Rp {{ number_format((float) $tutupKasir->total_setor, 0, ',', '.') }}</dd>
                        <dt class="col-sm-5">Total Tarik</dt><dd class="col-sm-7">Rp {{ number_format((float) $tutupKasir->total_tarik, 0, ',', '.') }}</dd>
                        <dt class="col-sm-5">Kas Seharusnya</dt><dd class="col-sm-7 font-weight-bold">Rp {{ number_format((float) $tutupKasir->kas_seharusnya, 0, ',', '.') }}</dd>
                        <dt class="col-sm-5">Uang Fisik</dt><dd class="col-sm-7">Rp {{ number_format((float) $tutupKasir->uang_fisik, 0, ',', '.') }}</dd>
                        <dt class="col-sm-5">Selisih</dt><dd class="col-sm-7 font-weight-bold {{ (float) $tutupKasir->selisih === 0.0 ? 'text-success' : 'text-danger' }}">Rp {{ number_format((float) $tutupKasir->selisih, 0, ',', '.') }}</dd>
                        <dt class="col-sm-5">Catatan Petugas</dt><dd class="col-sm-7">{{ $tutupKasir->catatan ?: '-' }}</dd>
                        <dt class="col-sm-5">Status</dt><dd class="col-sm-7"><span class="badge badge-{{ $tutupKasir->status === 'disetujui' ? 'success' : ($tutupKasir->status === 'perlu_pemeriksaan' ? 'warning' : 'secondary') }}">{{ str_replace('_', ' ', ucfirst($tutupKasir->status)) }}</span></dd>
                        @if($tutupKasir->ditinjau_oleh)<dt class="col-sm-5">Ditinjau Admin</dt><dd class="col-sm-7">{{ $tutupKasir->adminPeninjau->name ?? '-' }} · {{ $tutupKasir->ditinjau_pada?->copy()->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</dd>@endif
                        @if($tutupKasir->catatan_admin)<dt class="col-sm-5">Catatan Admin</dt><dd class="col-sm-7">{{ $tutupKasir->catatan_admin }}</dd>@endif
                        <dt class="col-sm-5">Revisi</dt><dd class="col-sm-7">{{ $tutupKasir->revisi }}</dd>
                    </dl>

                    @if(auth()->user()->isAdmin() && $tutupKasir->status !== 'disetujui')
                        <hr>
                        @if($tutupKasir->status === 'perlu_pemeriksaan')
                            <form method="POST" action="{{ route('admin.tutup-kasir.correct', $tutupKasir) }}" class="mb-4">
                                @csrf
                                <h3 class="h6 font-weight-bold text-warning">Catat pemeriksaan atau koreksi kas</h3>
                                <p class="text-muted">Masukkan hasil hitung fisik terbaru. Total transaksi sesi dihitung ulang, dan revisinya tercatat.</p>
                                <div class="form-group"><label for="uang_fisik">Uang fisik hasil pemeriksaan (Rp)</label><input id="uang_fisik" type="number" name="uang_fisik" min="0" step="1" class="form-control" value="{{ old('uang_fisik', $tutupKasir->uang_fisik) }}" required>@error('uang_fisik')<small class="text-danger">{{ $message }}</small>@enderror</div>
                                <div class="form-group"><label for="catatan_koreksi">Catatan pemeriksaan</label><textarea id="catatan_koreksi" name="catatan_koreksi" rows="3" maxlength="2000" class="form-control" required>{{ old('catatan_koreksi') }}</textarea>@error('catatan_koreksi')<small class="text-danger">{{ $message }}</small>@enderror</div>
                                <button type="submit" class="btn btn-info">Simpan Koreksi</button>
                            </form>
                            <hr>
                        @endif
                        <form method="POST" action="{{ route('admin.tutup-kasir.review', $tutupKasir) }}">
                            @csrf
                            <div class="form-group"><label for="catatan_admin">Catatan Admin</label><textarea id="catatan_admin" name="catatan_admin" rows="3" maxlength="2000" class="form-control">{{ old('catatan_admin') }}</textarea>@error('catatan_admin')<small class="text-danger">{{ $message }}</small>@enderror</div>
                            <button type="submit" name="status" value="perlu_pemeriksaan" class="btn btn-warning">Minta Pemeriksaan Ulang</button>
                            <button type="submit" name="status" value="disetujui" class="btn btn-success">Setujui Rekonsiliasi</button>
                        </form>
                    @endif
                    <a href="{{ route('tutup-kasir.index') }}" class="btn btn-secondary mt-3">Kembali</a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
