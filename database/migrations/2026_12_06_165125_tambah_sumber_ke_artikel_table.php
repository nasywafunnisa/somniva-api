<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('artikel', function (Blueprint $table) {
            $table->string('sumber_nama', 100)->nullable()->after('isi');
            $table->string('sumber_url', 500)->nullable()->unique()->after('sumber_nama');
        });
    }

    public function down(): void
    {
        Schema::table('artikel', function (Blueprint $table) {
            $table->dropUnique(['sumber_url']);
            $table->dropColumn(['sumber_nama', 'sumber_url']);
        });
    }
};
