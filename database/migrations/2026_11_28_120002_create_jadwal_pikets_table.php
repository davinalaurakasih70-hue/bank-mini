<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jadwal_pikets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('sesi', 80);
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('peran', 30)->default('pendamping');
            $table->string('status', 20)->default('aktif');
            $table->string('penanggung_jawab_sesi', 80)->nullable()->unique();
            $table->timestamps();

            $table->unique(['user_id', 'sesi'], 'jadwal_pikets_user_sesi_unique');
            $table->index(['user_id', 'status', 'starts_at', 'ends_at'], 'jadwal_pikets_active_lookup');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jadwal_pikets');
    }
};
