@extends('layouts.app')

@section('title', 'Jadwal Piket')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4"><h1 class="h3 text-gray-800">Jadwal Piket Mingguan</h1><a href="{{ route('admin.jadwal.create') }}" class="btn btn-primary">Buat Jadwal</a></div>
    <div class="alert alert-info">Jadwal menggunakan waktu lokal Asia/Jakarta. Satu sesi memiliki satu Penanggung Jawab Kas; jadwal yang bertabrakan ditolak.</div>
    <div class="card shadow mb-4"><div class="card-header py-3"><h2 class="h6 m-0 font-weight-bold text-primary">Daftar sesi piket</h2></div><div class="card-body">
        @forelse($sessions as $session)
            <div class="border rounded p-3 mb-3">
                <div class="d-flex flex-wrap justify-content-between align-items-start">
                    <div><h3 class="h6 font-weight-bold mb-1">{{ $session->nama_sesi }}</h3><div class="text-muted small">{{ \Carbon\CarbonImmutable::parse($session->starts_at, 'Asia/Jakarta')->format('d/m/Y H:i') }} – {{ \Carbon\CarbonImmutable::parse($session->ends_at, 'Asia/Jakarta')->format('d/m/Y H:i') }} WIB <span class="badge badge-{{ $session->masih_aktif ? 'success' : 'secondary' }} ml-1">{{ $session->masih_aktif ? 'Aktif' : 'Dibatalkan' }}</span></div></div>
                    <div class="d-flex">
                        @if($session->masih_aktif)
                            <a href="{{ route('admin.jadwal.edit', $session->sesi) }}" class="btn btn-sm btn-secondary mr-2">Edit</a>
                            <form method="POST" action="{{ route('admin.jadwal.cancel', $session->sesi) }}">@csrf @method('PATCH')<button type="submit" class="btn btn-sm btn-outline-danger">Batalkan</button></form>
                        @endif
                    </div>
                </div>
                <div class="table-responsive mt-3"><table class="table table-sm mb-0"><thead class="thead-light"><tr><th>Petugas</th><th>NIS</th><th>Peran</th><th>Status</th></tr></thead><tbody>@foreach($session->petugas as $jadwal)<tr class="{{ $jadwal->status === 'dibatalkan' ? 'text-muted' : '' }}"><td>{{ $jadwal->user->name ?? '-' }}</td><td>{{ $jadwal->user->nis ?? '-' }}</td><td>{{ $jadwal->peran === 'penanggung_jawab' ? 'Penanggung Jawab Kas' : 'Pendamping' }}</td><td>{{ ucfirst($jadwal->status) }}</td></tr>@endforeach</tbody></table></div>
            </div>
        @empty
            <p class="text-center text-muted">Belum ada jadwal piket.</p>
        @endforelse
        {{ $sessions->withQueryString()->links() }}
    </div></div>
</div>
@endsection
