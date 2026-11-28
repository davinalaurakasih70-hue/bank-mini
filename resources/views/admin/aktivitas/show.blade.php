@extends('layouts.app')

@section('title', 'Detail Aktivitas')

@section('content')
<div class="container-fluid"><h1 class="h3 mb-4 text-gray-800">Detail Riwayat Aktivitas</h1><div class="row"><div class="col-xl-9 col-lg-10"><div class="card shadow mb-4"><div class="card-header py-3"><h2 class="h6 m-0 font-weight-bold text-primary">Catatan tidak dapat diubah atau dihapus</h2></div><div class="card-body">
    <dl class="row"><dt class="col-sm-3">Waktu</dt><dd class="col-sm-9">{{ $activityLog->created_at->copy()->timezone('Asia/Jakarta')->format('d/m/Y H:i:s') }} WIB</dd><dt class="col-sm-3">Pengguna</dt><dd class="col-sm-9">{{ $activityLog->user->name ?? 'Akun tidak tersedia' }}</dd><dt class="col-sm-3">Aktivitas</dt><dd class="col-sm-9">{{ str_replace('_', ' ', ucfirst($activityLog->activity)) }}</dd><dt class="col-sm-3">Data terkait</dt><dd class="col-sm-9">{{ $activityLog->subject_type ? class_basename($activityLog->subject_type).' #'.$activityLog->subject_id : '-' }}</dd><dt class="col-sm-3">IP / Browser</dt><dd class="col-sm-9">{{ $activityLog->ip_address ?: '-' }} · {{ $activityLog->user_agent ?: '-' }}</dd></dl>
    <div class="row"><div class="col-md-6 mb-3"><h3 class="h6 font-weight-bold">Data sebelum</h3><pre class="bg-light border rounded p-3 text-wrap">{{ $activityLog->before !== null ? json_encode($activityLog->before, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) : 'Tidak ada' }}</pre></div><div class="col-md-6 mb-3"><h3 class="h6 font-weight-bold">Data sesudah</h3><pre class="bg-light border rounded p-3 text-wrap">{{ $activityLog->after !== null ? json_encode($activityLog->after, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) : 'Tidak ada' }}</pre></div></div>
    <a href="{{ route('admin.aktivitas.index') }}" class="btn btn-secondary">Kembali</a>
</div></div></div></div></div>
@endsection
