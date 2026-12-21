<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penilaian', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mahasiswa_id')->unique()->constrained('mahasiswa')->cascadeOnDelete();
            $table->decimal('jabatan_struktur', 4, 2)->default(0);
            $table->decimal('keterlibatan_program_kerja', 4, 2)->default(0);
            $table->decimal('penilaian_kinerja', 4, 2)->default(0);
            $table->decimal('keikutsertaan_lomba', 4, 2)->default(0);
            $table->decimal('keaktifan_organisasi', 4, 2)->default(0);
            $table->decimal('ipk', 3, 2)->default(0);
            $table->decimal('persentase_kehadiran', 5, 4)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penilaian');
    }
};
