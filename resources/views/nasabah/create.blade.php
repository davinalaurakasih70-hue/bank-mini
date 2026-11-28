@extends('layouts.app')

@section('title', 'Tambah Nasabah')

@section('content')
<div class="container-fluid">
    <h1 class="h3 mb-4 text-gray-800">Tambah Nasabah</h1>
    <div class="row">
        <div class="col-lg-8">
            <div class="card shadow mb-4">
                <div class="card-header py-3"><h6 class="m-0 font-weight-bold text-primary">Data Nasabah Baru</h6></div>
                <div class="card-body">
                    @if($setoranAwal)
                        <div class="alert alert-info">Setoran awal sebesar <strong>Rp {{ number_format($setoranAwal, 0, ',', '.') }}</strong> akan dicatat sebagai transaksi dan langsung masuk ke saldo rekening.</div>
                    @else
                        <div class="alert alert-warning">Pendaftaran belum dapat dilakukan karena nominal setoran awal belum ditetapkan Admin.@if(auth()->user()->isAdmin()) <a href="{{ route('admin.settings.edit') }}">Atur kebijakan sekarang</a>.@endif</div>
                    @endif
                    @include('nasabah._form', [
                        'action' => route('nasabah.store'),
                        'backUrl' => route('nasabah.index'),
                        'editing' => false,
                        'submitLabel' => 'Simpan Nasabah dan Buat Rekening',
                    ])
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
