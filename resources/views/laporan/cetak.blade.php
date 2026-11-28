<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laporan Transaksi Bank Mini</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 20px; color: #111; font-family: Arial, sans-serif; font-size: 12px; }
        .no-print { margin-bottom: 18px; }
        .kop { text-align: center; border-bottom: 3px double #000; padding-bottom: 10px; margin-bottom: 18px; }
        .kop h1, .kop h2, .kop p { margin: 3px 0; }
        .meta { margin-bottom: 14px; }
        table { border-collapse: collapse; }
        table.data { width: 100%; margin-bottom: 16px; }
        table.data th, table.data td { border: 1px solid #444; padding: 5px 6px; vertical-align: top; }
        table.data th { background: #edf2f7; text-align: center; }
        .right { text-align: right; white-space: nowrap; }
        .center { text-align: center; }
        .rekap { width: 360px; max-width: 100%; margin-left: auto; margin-bottom: 28px; }
        .rekap td { padding: 4px 6px; }
        h3 { margin: 18px 0 8px; }
        .ttd { width: 100%; margin-top: 35px; }
        .ttd td { width: 50%; text-align: center; vertical-align: top; }
        @media print {
            @page { size: landscape; margin: 10mm; }
            body { padding: 0; font-size: 10px; }
            .no-print { display: none !important; }
            table.data th, table.data td { padding: 4px; }
            thead { display: table-header-group; }
            tr { page-break-inside: avoid; }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <a href="{{ route('laporan.index', ['tanggal_mulai' => $tanggalMulai, 'tanggal_selesai' => $tanggalSelesai, 'jenis' => $jenis]) }}">Kembali ke laporan</a>
        <span> · Untuk mencetak, gunakan perintah cetak pada browser.</span>
    </div>

    <header class="kop">
        <h1>BANK MINI</h1>
        <h2>LAPORAN TRANSAKSI TABUNGAN</h2>
        <p>Bank Mini Sekolah</p>
    </header>

    <table class="meta">
        <tr><td><strong>Periode</strong></td><td>: {{ date('d/m/Y', strtotime($tanggalMulai)) }} s.d. {{ date('d/m/Y', strtotime($tanggalSelesai)) }}</td></tr>
        <tr><td><strong>Jenis Transaksi</strong></td><td>: {{ $jenis === 'semua' ? 'Semua' : ucfirst($jenis) }}</td></tr>
        <tr><td><strong>Waktu Cetak</strong></td><td>: {{ $waktuCetak->format('d/m/Y H:i:s') }}</td></tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th>No</th><th>Tanggal dan Waktu</th><th>Kode</th><th>No. Rekening</th><th>Nama Nasabah</th>
                <th>Identitas</th><th>Jenis</th><th>Nominal</th><th>Saldo Sebelum</th><th>Saldo Sesudah</th><th>Petugas</th>
            </tr>
        </thead>
        <tbody>
            @forelse($transaksi as $item)
                <tr>
                    <td class="center">{{ $loop->iteration }}</td>
                    <td>{{ $item->created_at->copy()->timezone('Asia/Jakarta')->format('d/m/Y H:i:s') }} WIB</td>
                    <td>{{ $item->kode_transaksi }}</td>
                    <td>{{ $item->rekening->no_rekening ?? '-' }}</td>
                    <td>{{ $item->rekening->nasabah->nama ?? '-' }}</td>
                    <td>{{ $item->rekening->nasabah->nis ?? '-' }}</td>
                    <td>{{ $item->jenis === 'setoran' ? 'Setor' : 'Tarik' }}</td>
                    <td class="right">Rp {{ number_format((float) $item->jumlah, 2, ',', '.') }}</td>
                    <td class="right">{{ $item->saldo_sebelum !== null ? 'Rp ' . number_format((float) $item->saldo_sebelum, 2, ',', '.') : 'Tidak tersedia' }}</td>
                    <td class="right">{{ $item->saldo_sesudah !== null ? 'Rp ' . number_format((float) $item->saldo_sesudah, 2, ',', '.') : 'Tidak tersedia' }}</td>
                    <td>{{ $item->user->name ?? '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="11" class="center">Tidak ada transaksi pada rentang ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    @if(auth()->user()->isAdmin())
        <h3>Transaksi dibatalkan</h3>
        <table class="data">
            <thead><tr><th>No</th><th>Tanggal dan Waktu</th><th>Kode Asli</th><th>Nama Nasabah</th><th>Jenis</th><th>Nominal</th><th>Kode Reversal</th><th>Alasan</th></tr></thead>
            <tbody>
            @forelse($transaksiDibatalkan as $item)
                <tr>
                    <td class="center">{{ $loop->iteration }}</td>
                    <td>{{ $item->created_at->copy()->timezone('Asia/Jakarta')->format('d/m/Y H:i:s') }} WIB</td>
                    <td>{{ $item->kode_transaksi }}</td>
                    <td>{{ $item->rekening->nasabah->nama ?? '-' }}</td>
                    <td>{{ $item->jenis === 'setoran' ? 'Setor' : 'Tarik' }}</td>
                    <td class="right">Rp {{ number_format((float) $item->jumlah, 2, ',', '.') }}</td>
                    <td>{{ $item->reversedBy->kode_transaksi ?? '-' }}</td>
                    <td>{{ $item->reversedBy->keterangan ?? '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="8" class="center">Tidak ada transaksi dibatalkan pada filter ini.</td></tr>
            @endforelse
            </tbody>
        </table>
    @endif

    <table class="rekap">
        <tr><td>Total setor tunai</td><td class="right"><strong>Rp {{ number_format((float) $totalSetoran, 2, ',', '.') }}</strong></td></tr>
        <tr><td>Total tarik tunai</td><td class="right"><strong>Rp {{ number_format((float) $totalPenarikan, 2, ',', '.') }}</strong></td></tr>
        <tr><td>Selisih setoran dan penarikan</td><td class="right"><strong>Rp {{ number_format((float) $saldoBersih, 2, ',', '.') }}</strong></td></tr>
        <tr><td>Jumlah transaksi</td><td class="right"><strong>{{ number_format($totalTransaksi) }}</strong></td></tr>
    </table>

    <table class="ttd">
        <tr>
            <td>Petugas Bank<br><br><br><br>( __________________________ )</td>
            <td>Guru Pembimbing<br><br><br><br>( __________________________ )</td>
        </tr>
    </table>
</body>
</html>
