<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('antrians', function (Blueprint $table) {
            $table->id();
            $table->foreignId('poli_id')->constrained()->cascadeOnDelete();
            $table->foreignId('dokter_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete(); // pasien
            $table->date('tanggal');
            $table->unsignedInteger('nomor'); // urut per poli per hari, mulai 1
            $table->string('status', 20)->default('menunggu'); // menunggu, dipanggil, dilayani, selesai, dibatalkan
            $table->timestamp('dipanggil_at')->nullable();
            $table->string('catatan', 255)->nullable();
            $table->timestamps();

            $table->index(['poli_id', 'tanggal', 'nomor']);
            $table->index(['user_id', 'poli_id', 'tanggal', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('antrians');
    }
};
