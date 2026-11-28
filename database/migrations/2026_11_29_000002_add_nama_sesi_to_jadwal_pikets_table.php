<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jadwal_pikets', function (Blueprint $table): void {
            $table->string('nama_sesi', 100)->nullable()->after('sesi');
        });

        DB::table('jadwal_pikets')->whereNull('nama_sesi')->update([
            'nama_sesi' => DB::raw('sesi'),
        ]);

        Schema::table('jadwal_pikets', function (Blueprint $table): void {
            $table->string('nama_sesi', 100)->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('jadwal_pikets', function (Blueprint $table): void {
            $table->dropColumn('nama_sesi');
        });
    }
};
