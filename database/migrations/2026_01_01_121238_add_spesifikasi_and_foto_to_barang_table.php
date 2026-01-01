<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('barang', function (Blueprint $table) {
            $table->text('spesifikasi')->nullable()->after('merek');
            $table->string('foto')->nullable()->after('spesifikasi');
            $table->boolean('is_from_pusat')->default(false)->after('foto');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('barang', function (Blueprint $table) {
            $table->dropColumn(['spesifikasi', 'foto', 'is_from_pusat']);
        });
    }
};
