<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transaksis', function (Blueprint $table): void {
            $table->string('status', 20)->default('sah')->after('jenis');
            $table->foreignId('jadwal_piket_id')->nullable()->after('user_id')
                ->constrained('jadwal_pikets')->restrictOnDelete();
            $table->unsignedBigInteger('reversal_of_id')->nullable()->unique()->after('saldo_sesudah');
            $table->unsignedBigInteger('reversed_by_id')->nullable()->unique()->after('reversal_of_id');
            $table->foreign('reversal_of_id', 'transaksis_reversal_of_foreign')
                ->references('id')->on('transaksis')->restrictOnDelete();
            $table->foreign('reversed_by_id', 'transaksis_reversed_by_foreign')
                ->references('id')->on('transaksis')->restrictOnDelete();
            $table->index(['status', 'created_at'], 'transaksis_status_created_index');
        });
    }

    public function down(): void
    {
        Schema::table('transaksis', function (Blueprint $table): void {
            $table->dropForeign('transaksis_reversal_of_foreign');
            $table->dropForeign('transaksis_reversed_by_foreign');
            $table->dropForeign('transaksis_jadwal_piket_id_foreign');
            $table->dropUnique('transaksis_reversal_of_id_unique');
            $table->dropUnique('transaksis_reversed_by_id_unique');
            $table->dropIndex('transaksis_status_created_index');
            $table->dropColumn([
                'status',
                'jadwal_piket_id',
                'reversal_of_id',
                'reversed_by_id',
            ]);
        });
    }
};
