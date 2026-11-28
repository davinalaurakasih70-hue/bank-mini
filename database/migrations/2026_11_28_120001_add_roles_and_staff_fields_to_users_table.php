<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('email')->nullable()->change();
            $table->string('username')->nullable()->unique()->after('email');
            $table->string('nis')->nullable()->unique()->after('username');
            $table->string('kelas', 30)->nullable()->after('nis');
            $table->string('role', 20)->default('petugas')->after('kelas');
            $table->boolean('is_active')->default(true)->after('role');
            $table->boolean('must_change_password')->default(false)->after('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique('users_username_unique');
            $table->dropUnique('users_nis_unique');
            $table->dropColumn([
                'username',
                'nis',
                'kelas',
                'role',
                'is_active',
                'must_change_password',
            ]);
            $table->string('email')->nullable(false)->change();
        });
    }
};
