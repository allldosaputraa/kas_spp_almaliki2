<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kas_operasional', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kategori_kas_id')
                  ->constrained('kategori_kas')
                  ->restrictOnDelete();
            $table->foreignId('pembayaran_spp_id')
                  ->nullable()
                  ->constrained('pembayaran_spp')
                  ->restrictOnDelete();
            $table->foreignId('user_id')
                  ->constrained('users')
                  ->restrictOnDelete();

            $table->string('kode_transaksi', 50)->unique();
            $table->date('tanggal_transaksi')->index();
            $table->enum('jenis', ['masuk', 'keluar'])->index();
            $table->unsignedBigInteger('nominal');
            $table->text('uraian');
            $table->string('bukti_nota_path', 255)->nullable(); // Wajib saat kas keluar

            // Mekanisme Audit No Hard Delete (Void & Jurnal Pembalik)
            $table->boolean('is_void')->default(false);
            $table->text('void_reason')->nullable();
            $table->foreignId('voided_by')
                  ->nullable()
                  ->constrained('users')
                  ->nullOnDelete();
            $table->timestamp('voided_at')->nullable();
            $table->foreignId('reversal_of_id')
                  ->nullable()
                  ->constrained('kas_operasional')
                  ->restrictOnDelete();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kas_operasional');
    }
};