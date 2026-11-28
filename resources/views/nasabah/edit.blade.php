@extends('layouts.app')

@section('title', 'Edit Nasabah')

@section('content')
<div class="container-fluid">
    <h1 class="h3 mb-4 text-gray-800">Edit Nasabah</h1>
    <div class="row">
        <div class="col-lg-8">
            <div class="card shadow mb-4">
                <div class="card-header py-3"><h6 class="m-0 font-weight-bold text-primary">Perbarui Data Nasabah</h6></div>
                <div class="card-body">
                    @include('nasabah._form', [
                        'action' => route('nasabah.update', $nasabah),
                        'backUrl' => route('nasabah.show', $nasabah),
                        'editing' => true,
                        'submitLabel' => 'Simpan Perubahan',
                    ])
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
