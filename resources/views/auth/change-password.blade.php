@extends('layouts.app')

@section('title', 'Ganti Kata Sandi')

@section('content')
<div class="container-fluid">
    <div class="row justify-content-center">
        <div class="col-lg-7">
            <div class="card shadow mb-4">
                <div class="card-header py-3"><h1 class="h6 m-0 font-weight-bold text-primary">Ganti Kata Sandi</h1></div>
                <div class="card-body">
                    @if(auth()->user()->must_change_password)
                        <div class="alert alert-warning">Untuk keamanan, ganti kata sandi sementara sebelum menggunakan sistem.</div>
                    @endif
                    <form method="POST" action="{{ route('password.update') }}">
                        @csrf
                        @method('PUT')
                        <div class="form-group">
                            <label for="current_password">Kata sandi saat ini</label>
                            <input id="current_password" type="password" name="current_password" class="form-control" autocomplete="current-password" required>
                            @error('current_password')<small class="text-danger">{{ $message }}</small>@enderror
                        </div>
                        <div class="form-group">
                            <label for="password">Kata sandi baru</label>
                            <input id="password" type="password" name="password" class="form-control" autocomplete="new-password" minlength="8" required>
                            <small class="form-text text-muted">Minimal 8 karakter.</small>
                        </div>
                        <div class="form-group">
                            <label for="password_confirmation">Ulangi kata sandi baru</label>
                            <input id="password_confirmation" type="password" name="password_confirmation" class="form-control" autocomplete="new-password" minlength="8" required>
                        </div>
                        <button type="submit" class="btn btn-primary">Simpan Kata Sandi</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
