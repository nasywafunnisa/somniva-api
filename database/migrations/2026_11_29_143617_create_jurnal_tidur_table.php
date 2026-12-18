<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jurnal_tidur', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->date('tanggal');
            $table->time('jam_tidur');
            $table->time('jam_bangun');
            $table->string('suasana', 20);
            $table->unsignedTinyInteger('stres');
            $table->unsignedTinyInteger('kafein')->default(0);
            $table->time('kafein_terakhir')->nullable();
            $table->boolean('aktif')->default(false);
            $table->unsignedSmallInteger('gadget_menit')->default(0);
            $table->timestamps();

            // Satu pengguna hanya punya satu catatan per tanggal.
            $table->unique(['user_id', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jurnal_tidur');
    }
};
