<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('simpan_riwayat')->default(true);
            $table->boolean('analisis_korelasi')->default(true);
            $table->boolean('rekomendasi_pribadi')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'simpan_riwayat',
                'analisis_korelasi',
                'rekomendasi_pribadi',
            ]);
        });
    }
};
