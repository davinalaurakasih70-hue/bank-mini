<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Struk {{ $transaksi->kode_transaksi }} - Bank Mini</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 18px; background: #f4f6f9; color: #111; font-family: Arial, sans-serif; font-size: 14px; }
        .receipt { width: 100%; max-width: 380px; margin: 0 auto; padding: 22px; background: #fff; border: 1px dashed #555; }
        .center { text-align: center; }
        .muted { color: #555; }
        .divider { margin: 12px 0; border-top: 1px dashed #777; }
        .row { display: flex; justify-content: space-between; gap: 16px; margin: 7px 0; }
        .row span:last-child { text-align: right; overflow-wrap: anywhere; }
        .label { color: #444; }
        .amount { font-size: 18px; font-weight: 700; }
        .no-print { max-width: 380px; margin: 0 auto 12px; }
        @media print {
            @page { margin: 8mm; }
            body { padding: 0; background: #fff; }
            .no-print { display: none !important; }
            .receipt { border: 0; padding: 0; }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <a href="{{ route('transaksi.show', $transaksi) }}">Kembali ke detail transaksi</a>
        <span class="muted"> · Untuk mencetak, gunakan perintah cetak pada browser.</span>
    </div>

    <main class="receipt">
        <header class="center">
            <h2 style="margin:0 0 4px">BANK MINI</h2>
            <p style="margin:0">Bank Mini Sekolah</p>
            <p class="muted" style="margin:5px 0 0">Bukti transaksi tabungan</p>
        </header>
        <div class="divider"></div>
        <div class="row"><span class="label">Kode transaksi</span><strong>{{ $transaksi->kode_transaksi }}</strong></div>
        <div class="row"><span class="label">Tanggal dan waktu</span><span>{{ $transaksi->created_at->copy()->timezone('Asia/Jakarta')->format('d/m/Y H:i:s') }} WIB</span></div>
        <div class="row"><span class="label">Nama nasabah</span><strong>{{ $transaksi->rekening->nasabah->nama ?? '-' }}</strong></div>
        <div class="row"><span class="label">Nomor rekening</span><span>{{ $transaksi->rekening->no_rekening }}</span></div>
        <div class="row"><span class="label">Jenis transaksi</span><strong>{{ $transaksi->jenis === 'setoran' ? 'SETOR TUNAI' : 'TARIK TUNAI' }}</strong></div>
        @if($transaksi->status === 'dibatalkan')<div class="row"><span class="label">Status</span><strong>DIBATALKAN</strong></div>@endif
        <div class="row amount"><span>Nominal</span><span>Rp {{ number_format((float) $transaksi->jumlah, 0, ',', '.') }}</span></div>
        <div class="divider"></div>
        <div class="row"><span class="label">Saldo sebelum</span><span>{{ $transaksi->saldo_sebelum !== null ? 'Rp ' . number_format((float) $transaksi->saldo_sebelum, 0, ',', '.') : 'Tidak tersedia (transaksi lama)' }}</span></div>
        <div class="row"><span class="label">Saldo sesudah</span><span>{{ $transaksi->saldo_sesudah !== null ? 'Rp ' . number_format((float) $transaksi->saldo_sesudah, 0, ',', '.') : 'Tidak tersedia (transaksi lama)' }}</span></div>
        <div class="row"><span class="label">Petugas</span><span>{{ $transaksi->user->name ?? '-' }}</span></div>
        @if($transaksi->keterangan)
            <div class="row"><span class="label">Keterangan</span><span>{{ $transaksi->keterangan }}</span></div>
        @endif
        <div class="divider"></div>
        <p class="center muted" style="margin:0">Simpan struk ini sebagai bukti transaksi.</p>
    </main>
</body>
</html>
