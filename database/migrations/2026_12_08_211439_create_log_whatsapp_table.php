<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('log_whatsapp', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pembayaran_spp_id')
                  ->nullable()
                  ->constrained('pembayaran_spp')
                  ->nullOnDelete();
            $table->enum('arah_pesan', ['outbound', 'inbound'])->index();
            $table->string('nomor_wa', 20)->index();
            $table->string('tipe_pesan', 50); // tagihan, pengingat, kuitansi, cek_spp, ringkasan_pengasuh
            $table->text('isi_pesan');
            $table->enum('status_kirim', ['pending', 'terkirim', 'gagal', 'diterima'])->default('pending');
            $table->text('response_gateway')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('log_whatsapp');
    }
};