<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Bank Mini Sekolah')</title>
    <link href="{{ asset('assets/vendor/fontawesome-free/css/all.min.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/css/sb-admin-2.min.css') }}" rel="stylesheet">
</head>
<body id="page-top">
<div id="wrapper">
    @php
        $currentUser = auth()->user();
        $jadwalAktifUntukMenu = request()->attributes->get('jadwal_piket_aktif');
        $bolehOperasional = $currentUser->isAdmin() || $jadwalAktifUntukMenu !== null;
    @endphp

    <ul class="navbar-nav bg-gradient-primary sidebar sidebar-dark accordion">
        <a class="sidebar-brand d-flex align-items-center justify-content-center" href="{{ route('dashboard') }}">
            <div class="sidebar-brand-icon"><i class="fas fa-landmark"></i></div>
            <div class="sidebar-brand-text mx-2">BANK MINI</div>
        </a>

        <hr class="sidebar-divider my-0">

        <li class="nav-item {{ request()->routeIs('dashboard') ? 'active' : '' }}">
            <a class="nav-link" href="{{ route('dashboard') }}">
                <i class="fas fa-fw fa-tachometer-alt"></i>
                <span>Dashboard</span>
            </a>
        </li>

        @if($bolehOperasional)
            <hr class="sidebar-divider">
            <div class="sidebar-heading">{{ $currentUser->isAdmin() ? 'Pengawasan Bank' : 'Operasional Bank' }}</div>

            <li class="nav-item {{ request()->is('nasabah*') ? 'active' : '' }}">
                <a class="nav-link" href="{{ route('nasabah.index') }}">
                    <i class="fas fa-fw fa-users"></i><span>Data Nasabah</span>
                </a>
            </li>

            <li class="nav-item {{ request()->is('rekening*') ? 'active' : '' }}">
                <a class="nav-link" href="{{ route('rekening.index') }}">
                    <i class="fas fa-fw fa-wallet"></i><span>Data Rekening</span>
                </a>
            </li>

            <li class="nav-item {{ request()->is('transaksi*') ? 'active' : '' }}">
                <a class="nav-link" href="{{ route('transaksi.index') }}">
                    <i class="fas fa-fw fa-money-bill-wave"></i><span>Riwayat Transaksi</span>
                </a>
            </li>

            <li class="nav-item {{ request()->is('tutup-kasir*') ? 'active' : '' }}">
                <a class="nav-link" href="{{ route('tutup-kasir.index') }}">
                    <i class="fas fa-fw fa-cash-register"></i><span>{{ $currentUser->isAdmin() ? 'Rekonsiliasi Kas' : 'Tutup Kasir' }}</span>
                </a>
            </li>

            <li class="nav-item {{ request()->is('laporan*') ? 'active' : '' }}">
                <a class="nav-link" href="{{ route('laporan.index') }}">
                    <i class="fas fa-fw fa-file-alt"></i><span>Laporan</span>
                </a>
            </li>

            @if($currentUser->isAdmin())
                <li class="nav-item {{ request()->is('admin/petugas*') ? 'active' : '' }}">
                    <a class="nav-link" href="{{ route('admin.petugas.index') }}"><i class="fas fa-fw fa-user-tie"></i><span>Kelola Petugas</span></a>
                </li>
                <li class="nav-item {{ request()->is('admin/jadwal-piket*') ? 'active' : '' }}">
                    <a class="nav-link" href="{{ route('admin.jadwal.index') }}"><i class="fas fa-fw fa-calendar-alt"></i><span>Jadwal Piket</span></a>
                </li>
                <li class="nav-item {{ request()->is('admin/nasabah*') ? 'active' : '' }}">
                    <a class="nav-link" href="{{ route('admin.nasabah.kesiswaan') }}"><i class="fas fa-fw fa-user-graduate"></i><span>Kesiswaan & Peninjauan</span></a>
                </li>
                <li class="nav-item {{ request()->is('admin/aktivitas*') ? 'active' : '' }}">
                    <a class="nav-link" href="{{ route('admin.aktivitas.index') }}"><i class="fas fa-fw fa-history"></i><span>Riwayat Aktivitas</span></a>
                </li>
                <li class="nav-item {{ request()->is('admin/pengaturan*') ? 'active' : '' }}">
                    <a class="nav-link" href="{{ route('admin.settings.edit') }}">
                        <i class="fas fa-fw fa-cog"></i><span>Pengaturan</span>
                    </a>
                </li>
            @endif
        @endif

        {{-- MENU KHUSUS JIKA YANG LOGIN ADALAH NASABAH --}}
        @if($currentUser->isNasabah())
            <hr class="sidebar-divider">
            <div class="sidebar-heading">Layanan Nasabah</div>
            <li class="nav-item {{ request()->routeIs('portal.mutasi') ? 'active' : '' }}">
                <a class="nav-link" href="{{ route('portal.mutasi') }}">
                    <i class="fas fa-fw fa-wallet"></i>
                    <span>Tabungan & Mutasi</span>
                </a>
            </li>
            <li class="nav-item {{ request()->routeIs('portal.profil') ? 'active' : '' }}">
                <a class="nav-link" href="{{ route('portal.profil') }}">
                    <i class="fas fa-fw fa-user"></i>
                    <span>Profil Saya</span>
                </a>
            </li>
        @endif

        <li class="nav-item mt-auto">
            <form method="POST" action="{{ route('logout') }}" class="px-3 py-2">
                @csrf
                <button type="submit" class="btn btn-link nav-link p-0 text-white">
                    <i class="fas fa-fw fa-sign-out-alt"></i><span>Logout</span>
                </button>
            </form>
        </li>
    </ul>

    <div id="content-wrapper" class="d-flex flex-column">
        <div id="content">
            <nav class="navbar navbar-expand navbar-light bg-white topbar mb-4 shadow">
                <span class="font-weight-bold text-primary">Sistem Informasi Bank Mini</span>
                <div class="ml-auto text-right">
                    <span class="text-gray-800 font-weight-bold">{{ $currentUser->name }}</span>
                    <small class="text-gray-600 d-block">{{ $currentUser->isAdmin() ? 'Admin · Guru Pembimbing' : ($currentUser->isNasabah() ? 'Nasabah' : 'Petugas Bank') }}</small>
                </div>
            </nav>
            @if(session('success'))
                <div class="container-fluid"><div class="alert alert-success">{{ session('success') }}</div></div>
            @endif
            @if($errors->any())
                <div class="container-fluid"><div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div></div>
            @endif
            @yield('content')
        </div>
        <footer class="sticky-footer bg-white">
            <div class="container my-auto">
                <div class="text-center my-auto">
                    <span>Bank Mini Sekolah &copy; 2026</span>
                </div>
            </div>
        </footer>
    </div>

</div>

</body>
</html>