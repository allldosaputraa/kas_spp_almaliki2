<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pembayaran_spp', function (Blueprint $table) {
            $table->id();
            $table->foreignId('santri_id')
                  ->constrained('santri')
                  ->restrictOnDelete();
            $table->string('kode_kuitansi', 50)->unique();
            $table->unsignedTinyInteger('bulan'); // 1 - 12
            $table->unsignedSmallInteger('tahun'); // Contoh: 2026
            $table->unsignedBigInteger('nominal');

            // Status pembayaran & anti-pengingat ganda
            $table->enum('status', ['belum_lunas', 'menunggu_verifikasi', 'lunas', 'ditolak'])
                  ->default('belum_lunas')
                  ->index();
            $table->enum('metode_bayar', ['tunai', 'transfer', 'qris'])->nullable();
            $table->timestamp('last_reminder_at')->nullable();

            // Keamanan Magic Link & Anti-Manipulasi Kuitansi / Bukti Bayar
            $table->string('magic_token', 64)->unique();
            $table->string('qr_hash', 64)->nullable()->unique();
            $table->string('bukti_bayar_path', 255)->nullable();
            $table->string('file_hash', 64)->nullable()->unique();
            $table->string('upload_ip', 45)->nullable();
            $table->timestamp('uploaded_at')->nullable();
            $table->text('catatan_verifikasi')->nullable();

            // Verifikasi Maker-Checker
            $table->foreignId('verified_by')
                  ->nullable()
                  ->constrained('users')
                  ->nullOnDelete();
            $table->timestamp('tanggal_bayar')->nullable();

            // Mekanisme Audit No Hard Delete (Void/Reversal)
            $table->boolean('is_void')->default(false);
            $table->text('void_reason')->nullable();
            $table->foreignId('voided_by')
                  ->nullable()
                  ->constrained('users')
                  ->nullOnDelete();
            $table->timestamp('voided_at')->nullable();

            $table->timestamps();

            // Mencegah tagihan ganda untuk santri, bulan, dan tahun yang sama
            $table->unique(['santri_id', 'bulan', 'tahun'], 'unik_tagihan_santri_periode');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembayaran_spp');
    }
};