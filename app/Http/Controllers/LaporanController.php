<?php

namespace App\Http\Controllers;

use App\Models\Transaksi;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;
use ZipArchive;

class LaporanController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $this->validatedFilters($request);
        $transaksi = $this->queryTransaksi($filters)->latest()->get();
        $transaksiDibatalkan = $this->queryTransaksiDibatalkan($filters);
        $totals = $this->calculateTotals($transaksi);

        return view('laporan.index', [
            'transaksi' => $transaksi,
            'transaksiDibatalkan' => $transaksiDibatalkan,
            ...$filters,
            ...$totals,
        ]);
    }

    public function cetak(Request $request): View
    {
        $filters = $this->validatedFilters($request);
        $transaksi = $this->queryTransaksi($filters)->latest()->get();
        $transaksiDibatalkan = $this->queryTransaksiDibatalkan($filters);
        $totals = $this->calculateTotals($transaksi);

        return view('laporan.cetak', [
            'transaksi' => $transaksi,
            'transaksiDibatalkan' => $transaksiDibatalkan,
            ...$filters,
            ...$totals,
            'waktuCetak' => now(),
        ]);
    }

    public function exportExcel(Request $request)
    {
        abort_unless(class_exists(ZipArchive::class), 503, 'Ekspor Excel memerlukan ekstensi ZIP pada PHP.');

        $filters = $this->validatedFilters($request);
        $transaksi = $this->queryTransaksi($filters)->latest()->get();
        $transaksiDibatalkan = $this->queryTransaksiDibatalkan($filters);
        $rows = [[
            'Tanggal dan waktu', 'Kode transaksi', 'Nomor rekening', 'Nama nasabah', 'Identitas', 'Jenis',
            'Nominal', 'Saldo sebelum', 'Saldo sesudah', 'Petugas',
        ]];

        foreach ($transaksi as $item) {
            $rows[] = [
                $item->created_at->copy()->timezone('Asia/Jakarta')->format('Y-m-d H:i:s'),
                $item->kode_transaksi,
                $item->rekening->no_rekening ?? '-',
                $item->rekening->nasabah->nama ?? '-',
                $item->rekening->nasabah->nis ?? '-',
                $item->jenis === 'setoran' ? 'Setor Tunai' : 'Tarik Tunai',
                $this->xlsxNumber((string) $item->jumlah),
                $item->saldo_sebelum === null ? 'Tidak tersedia' : $this->xlsxNumber((string) $item->saldo_sebelum),
                $item->saldo_sesudah === null ? 'Tidak tersedia' : $this->xlsxNumber((string) $item->saldo_sesudah),
                $item->user->name ?? '-',
            ];
        }

        $cancelledRows = [[
            'Tanggal dan waktu', 'Kode asli', 'Nomor rekening', 'Nama nasabah', 'Identitas', 'Jenis asli',
            'Nominal', 'Kode reversal', 'Alasan reversal',
        ]];
        foreach ($transaksiDibatalkan as $item) {
            $cancelledRows[] = [
                $item->created_at->copy()->timezone('Asia/Jakarta')->format('Y-m-d H:i:s'),
                $item->kode_transaksi,
                $item->rekening->no_rekening ?? '-',
                $item->rekening->nasabah->nama ?? '-',
                $item->rekening->nasabah->nis ?? '-',
                $item->jenis === 'setoran' ? 'Setor Tunai' : 'Tarik Tunai',
                $this->xlsxNumber((string) $item->jumlah),
                $item->reversedBy->kode_transaksi ?? '-',
                $item->reversedBy->keterangan ?? '-',
            ];
        }

        $temporaryFile = tempnam(storage_path('app'), 'bankmini-laporan-');

        if ($temporaryFile === false) {
            throw new RuntimeException('Berkas laporan sementara tidak dapat dibuat.');
        }

        $archive = new ZipArchive;
        $opened = $archive->open($temporaryFile, ZipArchive::OVERWRITE);

        if ($opened !== true) {
            @unlink($temporaryFile);
            throw new RuntimeException('Berkas Excel tidak dapat disiapkan.');
        }

        $archive->addFromString('[Content_Types].xml', $this->xlsxContentTypes());
        $archive->addFromString('_rels/.rels', $this->xlsxRootRelationships());
        $archive->addFromString('xl/workbook.xml', $this->xlsxWorkbook());
        $archive->addFromString('xl/_rels/workbook.xml.rels', $this->xlsxWorkbookRelationships());
        $archive->addFromString('xl/worksheets/sheet1.xml', $this->xlsxWorksheet($rows));
        $archive->addFromString('xl/worksheets/sheet2.xml', $this->xlsxWorksheet($cancelledRows));
        $archive->close();

        $filename = 'laporan-bank-mini-'.$filters['tanggalMulai'].'-'.$filters['tanggalSelesai'].'.xlsx';

        return response()->download($temporaryFile, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    public function exportPdf(Request $request)
    {
        $filters = $this->validatedFilters($request);
        $transaksi = $this->queryTransaksi($filters)->latest()->get();
        $transaksiDibatalkan = $this->queryTransaksiDibatalkan($filters);
        $totals = $this->calculateTotals($transaksi);
        $contentStreams = $this->buildPdfPages($transaksi, $filters, $totals, $transaksiDibatalkan);
        $pdf = $this->assemblePdf($contentStreams);
        $filename = 'laporan-bank-mini-'.$filters['tanggalMulai'].'-'.$filters['tanggalSelesai'].'.pdf';

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Content-Length' => (string) strlen($pdf),
        ]);
    }

    /**
     * @return array{tanggalMulai: string, tanggalSelesai: string, jenis: string}
     */
    private function validatedFilters(Request $request): array
    {
        $validated = $request->validate([
            'tanggal_mulai' => ['nullable', 'date_format:Y-m-d'],
            'tanggal_selesai' => ['nullable', 'date_format:Y-m-d'],
            'jenis' => ['nullable', 'in:semua,setoran,penarikan'],
        ]);

        $hariIniJakarta = now('Asia/Jakarta')->toDateString();
        $tanggalMulai = Auth::user()?->isPetugas()
            ? $hariIniJakarta
            : ($validated['tanggal_mulai'] ?? now('Asia/Jakarta')->startOfMonth()->toDateString());
        $tanggalSelesai = Auth::user()?->isPetugas()
            ? $hariIniJakarta
            : ($validated['tanggal_selesai'] ?? $hariIniJakarta);

        if ($tanggalMulai > $tanggalSelesai) {
            throw ValidationException::withMessages([
                'tanggal_selesai' => 'Tanggal selesai harus sama dengan atau setelah tanggal mulai.',
            ]);
        }

        return [
            'tanggalMulai' => $tanggalMulai,
            'tanggalSelesai' => $tanggalSelesai,
            'jenis' => $validated['jenis'] ?? 'semua',
        ];
    }

    /**
     * @param  array{tanggalMulai: string, tanggalSelesai: string, jenis: string}  $filters
     * @return Builder<Transaksi>
     */
    private function queryTransaksi(array $filters): Builder
    {
        $query = Transaksi::query()
            ->with(['rekening.nasabah', 'user'])
            ->where('status', 'sah')
            ->when($filters['jenis'] !== 'semua', function (Builder $query) use ($filters): void {
                $query->where('jenis', $filters['jenis']);
            });

        if (Auth::user()?->isPetugas()) {
            $query->where('user_id', Auth::id());
        }

        $startUtc = CarbonImmutable::parse($filters['tanggalMulai'], 'Asia/Jakarta')->startOfDay()->utc();
        $endUtc = CarbonImmutable::parse($filters['tanggalSelesai'], 'Asia/Jakarta')->endOfDay()->utc();

        return $query->whereBetween('created_at', [$startUtc, $endUtc]);
    }

    /**
     * @param  array{tanggalMulai: string, tanggalSelesai: string, jenis: string}  $filters
     * @return Collection<int, Transaksi>
     */
    private function queryTransaksiDibatalkan(array $filters): Collection
    {
        if (Auth::user()?->isPetugas()) {
            return collect();
        }

        $startUtc = CarbonImmutable::parse($filters['tanggalMulai'], 'Asia/Jakarta')->startOfDay()->utc();
        $endUtc = CarbonImmutable::parse($filters['tanggalSelesai'], 'Asia/Jakarta')->endOfDay()->utc();

        return Transaksi::query()->with(['rekening.nasabah', 'user', 'reversedBy'])
            ->where('status', 'dibatalkan')
            ->when($filters['jenis'] !== 'semua', fn (Builder $query): Builder => $query->where('jenis', $filters['jenis']))
            ->whereBetween('created_at', [$startUtc, $endUtc])
            ->latest()->get();
    }

    /**
     * @param  Collection<int, Transaksi>  $transaksi
     * @return array{totalSetoran: string, totalPenarikan: string, saldoBersih: string, totalTransaksi: int}
     */
    private function calculateTotals(Collection $transaksi): array
    {
        $totalSetoran = $transaksi
            ->where('jenis', 'setoran')
            ->sum(fn (Transaksi $item): int => $this->toMinorUnits((string) $item->jumlah));
        $totalPenarikan = $transaksi
            ->where('jenis', 'penarikan')
            ->sum(fn (Transaksi $item): int => $this->toMinorUnits((string) $item->jumlah));

        return [
            'totalSetoran' => $this->fromMinorUnits($totalSetoran),
            'totalPenarikan' => $this->fromMinorUnits($totalPenarikan),
            'saldoBersih' => $this->fromMinorUnits($totalSetoran - $totalPenarikan),
            'totalTransaksi' => $transaksi->count(),
        ];
    }

    private function toMinorUnits(string $amount): int
    {
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '0');

        return ((int) $whole * 100) + (int) str_pad(substr($fraction, 0, 2), 2, '0');
    }

    private function fromMinorUnits(int $amount): string
    {
        $sign = $amount < 0 ? '-' : '';
        $absoluteAmount = abs($amount);

        return $sign.intdiv($absoluteAmount, 100).'.'
            .str_pad((string) ($absoluteAmount % 100), 2, '0', STR_PAD_LEFT);
    }

    /** @return array{type: string, value: string} */
    private function xlsxNumber(string $value): array
    {
        return ['type' => 'number', 'value' => $value];
    }

    /** @param array<int, array<int, mixed>> $rows */
    private function xlsxWorksheet(array $rows): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        $xml .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';

        foreach ($rows as $rowIndex => $values) {
            $number = $rowIndex + 1;
            $xml .= '<row r="'.$number.'">';

            foreach ($values as $columnIndex => $value) {
                $cell = $this->excelColumnName($columnIndex + 1).$number;

                if (is_array($value) && ($value['type'] ?? null) === 'number' && is_numeric($value['value'] ?? null)) {
                    $xml .= '<c r="'.$cell.'" t="n"><v>'.htmlspecialchars($value['value'], ENT_XML1 | ENT_QUOTES, 'UTF-8').'</v></c>';
                } else {
                    $plainText = is_array($value) ? (string) ($value['value'] ?? '') : (string) $value;
                    $plainText = preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $plainText) ?? '';
                    $text = htmlspecialchars($plainText, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                    $xml .= '<c r="'.$cell.'" t="inlineStr"><is><t xml:space="preserve">'.$text.'</t></is></c>';
                }
            }

            $xml .= '</row>';
        }

        return $xml.'</sheetData></worksheet>';
    }

    private function excelColumnName(int $column): string
    {
        $name = '';

        while ($column > 0) {
            $remainder = ($column - 1) % 26;
            $name = chr(65 + $remainder).$name;
            $column = intdiv($column - 1, 26);
        }

        return $name;
    }

    private function xlsxContentTypes(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet2.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'</Types>';
    }

    private function xlsxRootRelationships(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
    }

    private function xlsxWorkbook(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets><sheet name="Transaksi" sheetId="1" r:id="rId1"/><sheet name="Dibatalkan" sheetId="2" r:id="rId2"/></sheets></workbook>';
    }

    private function xlsxWorkbookRelationships(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet2.xml"/>'
            .'</Relationships>';
    }

    /**
     * @param  Collection<int, Transaksi>  $transaksi
     * @param  array{tanggalMulai: string, tanggalSelesai: string, jenis: string}  $filters
     * @param  array{totalSetoran: string, totalPenarikan: string, saldoBersih: string, totalTransaksi: int}  $totals
     * @param  Collection<int, Transaksi>  $transaksiDibatalkan
     * @return array<int, string>
     */
    private function buildPdfPages(Collection $transaksi, array $filters, array $totals, Collection $transaksiDibatalkan): array
    {
        $pages = [];
        $stream = '';
        $y = 0;
        $pageNumber = 0;
        $startPage = function () use (&$stream, &$y, &$pageNumber, &$pages, $filters, $totals): void {
            if ($stream !== '') {
                $pages[] = $stream;
            }

            $pageNumber++;
            $stream = '';
            $this->pdfText($stream, 32, 562, 16, 'BANK MINI - LAPORAN TRANSAKSI');
            $this->pdfText($stream, 32, 546, 8, 'Periode '.$filters['tanggalMulai'].' s.d. '.$filters['tanggalSelesai'].' | Jenis: '.$filters['jenis']);
            $this->pdfText($stream, 32, 533, 8, 'Setor Rp '.$totals['totalSetoran'].' | Tarik Rp '.$totals['totalPenarikan'].' | Selisih Rp '.$totals['saldoBersih'].' | Jumlah '.$totals['totalTransaksi']);
            $this->pdfText($stream, 740, 562, 7, 'Halaman '.$pageNumber);
            $stream .= '0.88 0.92 0.97 rg 30 505 782 15 re f ';
            $columns = [
                [32, 'No', 4], [58, 'Waktu', 18], [128, 'Kode', 22], [235, 'Rekening', 14],
                [302, 'Nasabah', 20], [404, 'Identitas', 14], [475, 'Jenis', 11], [535, 'Nominal', 16],
                [600, 'Saldo Awal', 17], [673, 'Saldo Akhir', 17], [750, 'Petugas', 12],
            ];
            foreach ($columns as [$x, $label, $limit]) {
                $this->pdfText($stream, $x, 509, 6.3, $label);
            }
            $stream .= '0 0 0 RG 0.5 w 30 505 m 812 505 l S ';
            $y = 490;
        };

        $startPage();

        foreach ($transaksi as $index => $item) {
            if ($y < 52) {
                $startPage();
            }

            $values = [
                (string) ($index + 1),
                $item->created_at->copy()->timezone('Asia/Jakarta')->format('d/m H:i'),
                $item->kode_transaksi,
                $item->rekening->no_rekening ?? '-',
                $item->rekening->nasabah->nama ?? '-',
                $item->rekening->nasabah->nis ?? '-',
                $item->jenis === 'setoran' ? 'Setor' : 'Tarik',
                number_format((float) $item->jumlah, 0, ',', '.'),
                $item->saldo_sebelum === null ? '-' : number_format((float) $item->saldo_sebelum, 0, ',', '.'),
                $item->saldo_sesudah === null ? '-' : number_format((float) $item->saldo_sesudah, 0, ',', '.'),
                $item->user->name ?? '-',
            ];
            $columns = [
                [32, 4], [58, 18], [128, 22], [235, 14], [302, 20], [404, 14],
                [475, 11], [535, 16], [600, 17], [673, 17], [750, 12],
            ];

            foreach ($values as $columnIndex => $value) {
                [$x, $limit] = $columns[$columnIndex];
                $this->pdfText($stream, $x, $y, 6.2, $this->fitPdfText((string) $value, $limit));
            }

            $stream .= '0.75 0.75 0.75 RG 0.25 w 30 '.($y - 4).' m 812 '.($y - 4).' l S ';
            $y -= 18;
        }

        if ($transaksiDibatalkan->isNotEmpty()) {
            if ($y < 72) {
                $startPage();
            }

            $this->pdfText($stream, 32, $y - 4, 9, 'Transaksi dibatalkan dan kode reversal:');
            $y -= 18;

            foreach ($transaksiDibatalkan as $item) {
                if ($y < 52) {
                    $startPage();
                    $this->pdfText($stream, 32, 490, 9, 'Lanjutan transaksi dibatalkan:');
                    $y = 472;
                }

                $tanggal = $item->created_at->copy()->timezone('Asia/Jakarta')->format('d/m/Y H:i');
                $kodeReversal = $item->reversedBy->kode_transaksi ?? '-';
                $reason = $item->reversedBy->keterangan ?? '-';
                $text = $tanggal.' | '.$item->kode_transaksi.' -> '.$kodeReversal.' | '.($item->rekening->nasabah->nama ?? '-').' | '.$reason;
                $this->pdfText($stream, 32, $y, 6.5, $this->fitPdfText($text, 160));
                $y -= 13;
            }
        }

        if ($y < 83) {
            $startPage();
        }

        $this->pdfText($stream, 515, $y - 5, 8, 'Petugas Bank');
        $this->pdfText($stream, 700, $y - 5, 8, 'Guru Pembimbing');
        $this->pdfText($stream, 500, $y - 45, 8, '( __________________ )');
        $this->pdfText($stream, 685, $y - 45, 8, '( __________________ )');
        $pages[] = $stream;

        return $pages;
    }

    private function pdfText(string &$stream, int|float $x, int|float $y, int|float $size, string $text): void
    {
        $text = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text) ?: '';
        $text = str_replace(['\\', '(', ')', "\r", "\n"], ['\\\\', '\\(', '\\)', '', ' '], $text);
        $stream .= 'BT /F1 '.$size.' Tf 1 0 0 1 '.$x.' '.$y.' Tm ('.$text.') Tj ET ';
    }

    private function fitPdfText(string $value, int $limit): string
    {
        $value = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value) ?: '';

        return strlen($value) > $limit ? substr($value, 0, max(1, $limit - 1)).'~' : $value;
    }

    /** @param array<int, string> $contentStreams */
    private function assemblePdf(array $contentStreams): string
    {
        $objects = [];
        $pageReferences = [];
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>';

        foreach ($contentStreams as $index => $stream) {
            $pageId = 4 + ($index * 2);
            $contentId = $pageId + 1;
            $pageReferences[] = $pageId.' 0 R';
            $objects[$pageId] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 842 595] /Resources << /Font << /F1 3 0 R >> >> /Contents '.$contentId.' 0 R >>';
            $objects[$contentId] = '<< /Length '.strlen($stream)." >>\nstream\n".$stream."\nendstream";
        }

        $objects[2] = '<< /Type /Pages /Kids ['.implode(' ', $pageReferences).'] /Count '.count($contentStreams).' >>';
        ksort($objects);
        $pdf = "%PDF-1.4\n% Bank Mini\n";
        $offsets = [0];

        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= $id." 0 obj\n".$body."\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $lastObject = max(array_keys($objects));
        $pdf .= "xref\n0 ".($lastObject + 1)."\n0000000000 65535 f \n";

        for ($id = 1; $id <= $lastObject; $id++) {
            $pdf .= sprintf('%010d 00000 n ', $offsets[$id] ?? 0)."\n";
        }

        return $pdf."trailer\n<< /Size ".($lastObject + 1)." /Root 1 0 R >>\nstartxref\n".$xrefOffset."\n%%EOF";
    }
}
