<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $hasDuplicateAccounts = DB::table('rekenings')
            ->select('nasabah_id')
            ->groupBy('nasabah_id')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($hasDuplicateAccounts) {
            throw new RuntimeException(
                'Migrasi dibatalkan: terdapat nasabah dengan lebih dari satu rekening. Periksa data rekening sebelum mengaktifkan aturan satu rekening per nasabah.'
            );
        }

        Schema::table('nasabahs', function (Blueprint $table): void {
            $table->string('kategori', 20)->default('siswa')->after('nis');
            $table->string('kelas', 30)->nullable()->change();
            $table->softDeletes();
        });

        Schema::table('rekenings', function (Blueprint $table): void {
            $table->unique('nasabah_id', 'rekenings_nasabah_id_unique');
        });

        Schema::table('transaksis', function (Blueprint $table): void {
            $table->decimal('saldo_sebelum', 15, 2)->nullable()->after('jumlah');
            $table->decimal('saldo_sesudah', 15, 2)->nullable()->after('saldo_sebelum');
        });
    }

    public function down(): void
    {
        $hasNasabahDataThatCannotBeRecovered = DB::table('nasabahs')
            ->where(function (Builder $query): void {
                $query->where('kategori', '<>', 'siswa')
                    ->orWhereNull('kelas')
                    ->orWhereNotNull('deleted_at');
            })
            ->exists();

        $hasTransactionSnapshots = DB::table('transaksis')
            ->whereNotNull('saldo_sebelum')
            ->orWhereNotNull('saldo_sesudah')
            ->exists();

        if ($hasNasabahDataThatCannotBeRecovered || $hasTransactionSnapshots) {
            throw new RuntimeException(
                'Rollback dibatalkan karena terdapat kategori guru, nasabah nonaktif, kelas kosong, atau snapshot transaksi yang akan hilang.'
            );
        }

        Schema::table('transaksis', function (Blueprint $table): void {
            $table->dropColumn(['saldo_sebelum', 'saldo_sesudah']);
        });

        Schema::table('rekenings', function (Blueprint $table): void {
            $table->dropUnique('rekenings_nasabah_id_unique');
        });

        Schema::table('nasabahs', function (Blueprint $table): void {
            $table->dropSoftDeletes();
            $table->dropColumn('kategori');
            $table->string('kelas', 30)->nullable(false)->change();
        });
    }
};
