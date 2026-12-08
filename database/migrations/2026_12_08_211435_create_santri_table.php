<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('santri', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tahun_ajaran_id')
                  ->constrained('tahun_ajaran')
                  ->restrictOnDelete();
            $table->string('nis', 30)->unique();
            $table->string('nama_santri', 120);
            $table->string('kamar_asrama', 50);
            $table->string('nama_wali', 120);
            $table->string('no_wa_wali', 20)->index();
            $table->enum('status_santri', ['aktif', 'boyong', 'lulus'])->default('aktif');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('santri');
    }
};