<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengaturan', function (Blueprint $table) {
            $table->id();
            $table->string('kunci', 50)->unique();
            $table->boolean('nilai');
            $table->timestamps();
        });

        Schema::create('catatan_pengaturan', function (Blueprint $table) {
            $table->id();
            $table->string('teks', 120);
            $table->string('admin', 100);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('catatan_pengaturan');
        Schema::dropIfExists('pengaturan');
    }
};
