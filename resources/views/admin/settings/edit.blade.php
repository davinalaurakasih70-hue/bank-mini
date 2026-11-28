@extends('layouts.app')

@section('title', 'Pengaturan Bank Mini')

@section('content')
<div class="container-fluid">
    <h1 class="h3 mb-4 text-gray-800">Pengaturan Kebijakan Bank Mini</h1>
    <div class="row">
        <div class="col-xl-8 col-lg-10">
            <div class="card shadow mb-4">
                <div class="card-header py-3"><h2 class="h6 m-0 font-weight-bold text-primary">Aturan transaksi dan peninjauan</h2></div>
                <div class="card-body">
                    <p class="text-muted">Nominal diatur dalam rupiah bulat. Perubahan berlaku untuk transaksi baru dan tidak mengubah saldo atau riwayat lama.</p>
                    <form method="POST" action="{{ route('admin.settings.update') }}">
                        @csrf
                        @method('PUT')
                        <div class="form-group">
                            <label for="initial_deposit_amount">Setoran awal pembukaan rekening (Rp)</label>
                            <input id="initial_deposit_amount" type="number" name="initial_deposit_amount" min="1" step="1" class="form-control" value="{{ old('initial_deposit_amount', $initialDeposit) }}" required>
                            @error('initial_deposit_amount')<small class="text-danger">{{ $message }}</small>@enderror
                        </div>
                        <div class="form-group">
                            <label for="minimum_deposit_amount">Setoran minimal (Rp)</label>
                            <input id="minimum_deposit_amount" type="number" name="minimum_deposit_amount" min="1" step="1" class="form-control" value="{{ old('minimum_deposit_amount', $minimumDeposit) }}" required>
                            @error('minimum_deposit_amount')<small class="text-danger">{{ $message }}</small>@enderror
                        </div>
                        <div class="form-group">
                            <label for="minimum_balance_amount">Saldo minimal mengendap (Rp)</label>
                            <input id="minimum_balance_amount" type="number" name="minimum_balance_amount" min="0" step="1" class="form-control" value="{{ old('minimum_balance_amount', $minimumBalance) }}" required>
                            @error('minimum_balance_amount')<small class="text-danger">{{ $message }}</small>@enderror
                        </div>
                        <div class="form-group">
                            <label for="daily_withdrawal_limit">Batas tarik tunai per rekening per hari (Rp)</label>
                            <input id="daily_withdrawal_limit" type="number" name="daily_withdrawal_limit" min="0" step="1" class="form-control" value="{{ old('daily_withdrawal_limit', $dailyWithdrawalLimit) }}" required>
                            <small class="form-text text-muted">Isi 0 jika tidak ada batas. Penarikan saldo akhir oleh Admin tidak dibatasi nilai ini.</small>
                            @error('daily_withdrawal_limit')<small class="text-danger">{{ $message }}</small>@enderror
                        </div>
                        <div class="form-group">
                            <label for="inactive_review_months">Ambang nasabah perlu ditinjau (bulan)</label>
                            <input id="inactive_review_months" type="number" name="inactive_review_months" min="1" max="120" step="1" class="form-control" value="{{ old('inactive_review_months', $reviewMonths) }}" required>
                            @error('inactive_review_months')<small class="text-danger">{{ $message }}</small>@enderror
                        </div>
                        <button type="submit" class="btn btn-primary">Simpan Pengaturan</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-xl-8 col-lg-10">
            <div class="card shadow mb-4">
                <div class="card-header py-3"><h2 class="h6 m-0 font-weight-bold text-primary">Cadangan database</h2></div>
                <div class="card-body">
                    <p class="text-muted">Admin dapat mengunduh salinan database MySQL. Berkas cadangan memuat data sistem termasuk akun dan riwayat transaksi; simpan di lokasi yang aman.</p>
                    <form method="POST" action="{{ route('admin.backup.download') }}">
                        @csrf
                        <button type="submit" class="btn btn-outline-primary">Unduh backup database (.sql)</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
