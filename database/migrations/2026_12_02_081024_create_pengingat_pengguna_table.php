<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Satu baris pengaturan pengingat per pengguna. */
    public function up(): void
    {
        Schema::create('pengingat_pengguna', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->unsignedSmallInteger('tidur_menit');   // menit sejak 00:00
            $table->unsignedSmallInteger('bangun_menit');
            $table->boolean('wind_down_aktif')->default(true);
            $table->boolean('tidur_aktif')->default(true);
            $table->boolean('alarm_aktif')->default(true);
            $table->json('hari');                           // 7 nilai true/false, Senin-Minggu
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengingat_pengguna');
    }
};
