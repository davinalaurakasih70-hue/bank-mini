<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DatabaseBackupController extends Controller
{
    public function download(Request $request): BinaryFileResponse
    {
        abort_unless(config('database.default') === 'mysql', 503, 'Backup tersedia untuk koneksi MySQL.');
        abort_unless(function_exists('proc_open'), 503, 'Fitur backup memerlukan proc_open yang aktif pada PHP.');

        $connection = config('database.connections.mysql');
        $database = (string) ($connection['database'] ?? '');
        abort_if($database === '', 503, 'Nama database tidak ditemukan pada konfigurasi.');

        $directory = storage_path('app/private/backups');

        if (! File::isDirectory($directory)) {
            File::makeDirectory($directory, 0700, true);
        }

        $credentialsPath = tempnam($directory, '.bankmini-client-');
        $backupPath = $directory.DIRECTORY_SEPARATOR.'bank-mini-'.now('Asia/Jakarta')->format('Ymd-His').'-'.bin2hex(random_bytes(4)).'.sql';

        if ($credentialsPath === false) {
            throw new RuntimeException('Berkas kredensial sementara tidak dapat dibuat.');
        }

        try {
            $credentials = "[client]\n";
            $credentials .= 'user="'.$this->escapeOption((string) ($connection['username'] ?? '')).'"'."\n";
            $credentials .= 'password="'.$this->escapeOption((string) ($connection['password'] ?? '')).'"'."\n";
            $credentials .= 'host="'.$this->escapeOption((string) ($connection['host'] ?? '127.0.0.1')).'"'."\n";
            $credentials .= 'port="'.$this->escapeOption((string) ($connection['port'] ?? '3306')).'"'."\n";
            $credentials .= "default-character-set=utf8mb4\n";

            if (file_put_contents($credentialsPath, $credentials, LOCK_EX) === false) {
                throw new RuntimeException('Berkas kredensial sementara tidak dapat ditulis.');
            }
            @chmod($credentialsPath, 0600);

            $binary = (string) ($connection['dump_binary'] ?? 'mysqldump');
            $command = [
                $binary,
                '--defaults-extra-file='.$credentialsPath,
                '--single-transaction',
                '--quick',
                '--routines',
                '--triggers',
                '--events',
                '--hex-blob',
                '--add-drop-table',
                '--default-character-set=utf8mb4',
                '--result-file='.$backupPath,
                '--databases',
                $database,
            ];
            $pipes = [];
            $process = proc_open($command, [
                0 => ['pipe', 'r'],
                1 => ['pipe', 'w'],
                2 => ['pipe', 'w'],
            ], $pipes, base_path(), null);

            if (! is_resource($process)) {
                throw new RuntimeException('Program backup MySQL tidak dapat dijalankan.');
            }

            fclose($pipes[0]);
            $output = stream_get_contents($pipes[1]);
            $errorOutput = stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            $exitCode = proc_close($process);

            if ($exitCode !== 0 || ! is_file($backupPath) || filesize($backupPath) < 1) {
                throw new RuntimeException('Backup gagal dibuat. Periksa binary mysqldump dan hak akses server. '.trim((string) $errorOutput).' '.trim((string) $output));
            }
        } catch (\Throwable $exception) {
            if (is_file($backupPath)) {
                @unlink($backupPath);
            }

            ActivityLog::record($request->user(), 'backup_database_gagal', $request, after: [
                'database' => $database,
                'pesan' => 'Backup gagal dibuat.',
            ]);
            report($exception);
            abort(503, 'Backup database gagal dibuat. Periksa konfigurasi backup MySQL.');
        } finally {
            if (is_file($credentialsPath)) {
                @unlink($credentialsPath);
            }
        }

        ActivityLog::record($request->user(), 'backup_database_berhasil', $request, after: [
            'database' => $database,
            'ukuran_berkas' => filesize($backupPath),
        ]);

        return response()->download($backupPath, basename($backupPath), [
            'Content-Type' => 'application/sql; charset=UTF-8',
        ])->deleteFileAfterSend(true);
    }

    private function escapeOption(string $value): string
    {
        return str_replace(['\\', '"', "\r", "\n"], ['\\\\', '\\"', '', ''], $value);
    }
}
