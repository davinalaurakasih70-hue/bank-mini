@extends('layouts.app')

@section('title', 'Riwayat Aktivitas')

@section('content')
<div class="container-fluid"><h1 class="h3 mb-4 text-gray-800">Riwayat Aktivitas</h1>
    <div class="card shadow mb-4"><div class="card-header py-3"><h2 class="h6 m-0 font-weight-bold text-primary">Catatan audit · hanya baca</h2></div><div class="card-body">
        <form method="GET" action="{{ route('admin.aktivitas.index') }}" class="form-row align-items-end mb-3">
            <div class="col-lg-3 col-md-6 form-group"><label for="search">Aktivitas, pengguna, atau ID data</label><input id="search" name="search" type="search" value="{{ $search }}" class="form-control"></div>
            <div class="col-lg-3 col-md-6 form-group"><label for="user_id">Pengguna</label><select id="user_id" name="user_id" class="form-control"><option value="">Semua pengguna</option>@foreach($users as $user)<option value="{{ $user->id }}" {{ (string) $userId === (string) $user->id ? 'selected' : '' }}>{{ $user->name }} · {{ ucfirst($user->role) }}</option>@endforeach</select></div>
            <div class="col-lg-2 col-md-6 form-group"><label for="tanggal_mulai">Dari tanggal</label><input id="tanggal_mulai" type="date" name="tanggal_mulai" value="{{ $tanggalMulai }}" class="form-control"></div>
            <div class="col-lg-2 col-md-6 form-group"><label for="tanggal_selesai">Sampai tanggal</label><input id="tanggal_selesai" type="date" name="tanggal_selesai" value="{{ $tanggalSelesai }}" class="form-control"></div>
            <div class="col-lg-2 form-group"><button class="btn btn-primary" type="submit">Filter</button> <a href="{{ route('admin.aktivitas.index') }}" class="btn btn-link">Reset</a></div>
        </form>
        @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
        <div class="table-responsive"><table class="table table-bordered table-hover"><thead class="thead-light"><tr><th>Waktu (WIB)</th><th>Pengguna</th><th>Aktivitas</th><th>Data terkait</th><th>Alamat IP</th><th>Aksi</th></tr></thead><tbody>
            @forelse($logs as $log)
                <tr><td>{{ $log->created_at->copy()->timezone('Asia/Jakarta')->format('d/m/Y H:i:s') }}</td><td>{{ $log->user->name ?? 'Akun tidak tersedia' }}</td><td>{{ str_replace('_', ' ', ucfirst($log->activity)) }}</td><td>{{ $log->subject_type ? class_basename($log->subject_type).' #'.$log->subject_id : '-' }}</td><td>{{ $log->ip_address ?: '-' }}</td><td><a href="{{ route('admin.aktivitas.show', $log) }}" class="btn btn-info btn-sm">Detail</a></td></tr>
            @empty<tr><td colspan="6" class="text-center text-muted">Belum ada aktivitas yang sesuai.</td></tr>@endforelse
        </tbody></table></div>
        {{ $logs->withQueryString()->links() }}
    </div></div>
</div>
@endsection
