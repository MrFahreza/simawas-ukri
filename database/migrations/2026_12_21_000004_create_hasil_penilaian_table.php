<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hasil_penilaian', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mahasiswa_id')->unique()->constrained('mahasiswa')->cascadeOnDelete();
            $table->decimal('c1_normalized', 4, 3)->nullable();
            $table->decimal('c2_normalized', 4, 3)->nullable();
            $table->decimal('c3_normalized', 4, 3)->nullable();
            $table->decimal('skor_akhir_saw', 6, 4);
            $table->decimal('skor_akhir_standar', 6, 4);
            $table->string('status', 30);
            $table->unsignedInteger('ranking_saw');
            $table->unsignedInteger('ranking_standar');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hasil_penilaian');
    }
};
