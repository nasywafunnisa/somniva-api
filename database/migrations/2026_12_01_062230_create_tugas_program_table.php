<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tugas_program', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_id')->constrained('program')->cascadeOnDelete();
            $table->unsignedTinyInteger('hari');
            $table->string('teks', 200);
            $table->timestamps();
            $table->unique(['program_id', 'hari']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tugas_program');
    }
};
