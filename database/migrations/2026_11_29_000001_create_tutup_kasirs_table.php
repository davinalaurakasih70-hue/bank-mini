<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tutup_kasirs', function (Blueprint $table): void {
            $table->id();
            $table->string('sesi', 80)->unique();
            $table->foreignId('penanggung_jawab_jadwal_id')->constrained('jadwal_pikets')->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->decimal('saldo_awal_kas', 15, 2);
            $table->decimal('total_setor', 15, 2)->default(0);
            $table->decimal('total_tarik', 15, 2)->default(0);
            $table->decimal('kas_seharusnya', 16, 2);
            $table->decimal('uang_fisik', 16, 2);
            $table->decimal('selisih', 16, 2);
            $table->text('catatan')->nullable();
            $table->string('status', 30)->default('menunggu');
            $table->text('catatan_admin')->nullable();
            $table->foreignId('ditinjau_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('dikirim_pada')->nullable();
            $table->timestamp('ditinjau_pada')->nullable();
            $table->unsignedInteger('revisi')->default(0);
            $table->timestamps();

            $table->index(['status', 'dikirim_pada'], 'tutup_kasirs_status_submitted_index');
            $table->index(['user_id', 'created_at'], 'tutup_kasirs_user_created_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tutup_kasirs');
    }
};
