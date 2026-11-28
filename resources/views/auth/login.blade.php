<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login · BANK MINI</title>
    <link href="{{ asset('assets/vendor/fontawesome-free/css/all.min.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/css/sb-admin-2.min.css') }}" rel="stylesheet">
</head>
<body class="bg-gradient-primary">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-xl-5 col-lg-6 col-md-8">
                <div class="card o-hidden border-0 shadow-lg my-5">
                    <div class="card-body p-0">
                        <div class="p-5">
                            <div class="text-center mb-4">
                                <h1 class="h3 text-gray-900 font-weight-bold">BANK MINI</h1>
                                <p class="text-muted mb-0">Sistem Informasi Bank Mini Sekolah</p>
                            </div>
                            @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
                            @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
                            <form method="POST" action="{{ route('login.store') }}">
                                @csrf
                                <div class="form-group">
                                    <label for="identifier">Email Admin atau NIS Petugas</label>
                                    <input id="identifier" type="text" name="identifier" class="form-control" value="{{ old('identifier') }}" autocomplete="username" maxlength="255" required autofocus>
                                </div>
                                <div class="form-group">
                                    <label for="password">Kata Sandi</label>
                                    <input id="password" type="password" name="password" class="form-control" autocomplete="current-password" required>
                                </div>
                                <button type="submit" class="btn btn-primary btn-block">Masuk</button>
                            </form>
                            <hr>
                            <div class="text-center text-muted small">Bank Mini Sekolah © 2026</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
