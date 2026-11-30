<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Validasi laporan teknisi oleh HD: siapa, kapan, dan catatan kalau ditolak. Hanya menambah kolom kosong. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('monitorings', function (Blueprint $t) {
            $t->text('catatan_validasi')->nullable();
            $t->unsignedBigInteger('divalidasi_oleh')->nullable();
            $t->timestamp('divalidasi_pada')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('monitorings', function (Blueprint $t) {
            $t->dropColumn(['catatan_validasi', 'divalidasi_oleh', 'divalidasi_pada']);
        });
    }
};
