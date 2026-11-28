<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Buku Tabungan - {{ $rekening->no_rekening }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 22px; color: #17212f; font: 12px Arial, sans-serif; }
        .toolbar { margin-bottom: 20px; color: #334155; }
        .toolbar a { color: #1556a8; margin-right: 14px; }
        .header { border-bottom: 3px double #193b68; margin-bottom: 18px; padding-bottom: 10px; text-align: center; }
        .header h1, .header h2, .header p { margin: 4px 0; }
        .identity { display: grid; grid-template-columns: 1fr 1fr; gap: 5px 28px; margin-bottom: 18px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #64748b; padding: 6px; text-align: left; vertical-align: top; }
        th { background: #eaf1fb; }
        .right { text-align: right; white-space: nowrap; }
        .note { margin-top: 14px; color: #475569; font-size: 10px; }
        @media print {
            @page { size: landscape; margin: 12mm; }
            body { padding: 0; font-size: 10px; }
            .toolbar { display: none; }
            th, td { padding: 4px; }
            thead { display: table-header-group; }
            tr { page-break-inside: avoid; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <a href="{{ route('rekening.show', $rekening) }}">Kembali</a>
        <span>Gunakan fungsi cetak browser untuk mencetak atau menyimpan halaman ini sebagai PDF.</span>
    </div>
    <header class="header">
        <h1>BANK MINI</h1>
        <h2>BUKU TABUNGAN</h2>
        <p>Bank Mini Sekolah</p>
    </header>
    <section class="identity">
        <div><strong>Nama nasabah:</strong> {{ $rekening->nasabah->nama ?? '-' }}</div>
        <div><strong>Nomor rekening:</strong> {{ $rekening->no_rekening }}</div>
        <div><strong>Jenis nasabah:</strong> {{ ucfirst($rekening->nasabah->kategori ?? '-') }}</div>
        <div><strong>NIS / NIP / identitas:</strong> {{ $rekening->nasabah->nis ?? '-' }}</div>
        @if(($rekening->nasabah->kategori ?? null) === 'siswa')<div><strong>Kelas:</strong> {{ $rekening->nasabah->kelas ?: '-' }}</div>@endif
        <div><strong>Status rekening:</strong> {{ $rekening->is_closed ? 'Ditutup' : ucfirst($rekening->status) }}</div>
        <div><strong>Saldo terakhir:</strong> Rp {{ number_format((float) $rekening->saldo, 2, ',', '.') }}</div>
        <div><strong>Dicetak:</strong> {{ $dicetakPada->format('d/m/Y H:i:s') }} WIB</div>
    </section>
    <table>
        <thead><tr><th>No.</th><th>Tanggal dan waktu</th><th>Kode transaksi</th><th>Jenis</th><th class="right">Nominal</th><th class="right">Saldo sebelum</th><th class="right">Saldo sesudah</th><th>Status</th></tr></thead>
        <tbody>
        @forelse($transaksi as $item)
            <tr>
                <td>{{ $loop->iteration }}</td>
                <td>{{ $item->created_at->copy()->timezone('Asia/Jakarta')->format('d/m/Y H:i:s') }} WIB</td>
                <td>{{ $item->kode_transaksi }}</td>
                <td>{{ $item->jenis === 'setoran' ? 'Setor tunai' : 'Tarik tunai' }}</td>
                <td class="right">Rp {{ number_format((float) $item->jumlah, 2, ',', '.') }}</td>
                <td class="right">{{ $item->saldo_sebelum !== null ? 'Rp '.number_format((float) $item->saldo_sebelum, 2, ',', '.') : 'Tidak tersedia' }}</td>
                <td class="right">{{ $item->saldo_sesudah !== null ? 'Rp '.number_format((float) $item->saldo_sesudah, 2, ',', '.') : 'Tidak tersedia' }}</td>
                <td>{{ $item->status === 'dibatalkan' ? 'Dibatalkan' : 'Sah' }}</td>
            </tr>
        @empty
            <tr><td colspan="8" class="text-center">Belum ada mutasi rekening.</td></tr>
        @endforelse
        </tbody>
    </table>
    <p class="note">Snapshot saldo mengikuti catatan saat transaksi. Mutasi yang dibatalkan tetap dicantumkan untuk menjaga jejak koreksi. Nama Petugas tidak ditampilkan pada cetakan buku tabungan.</p>
</body>
</html>
