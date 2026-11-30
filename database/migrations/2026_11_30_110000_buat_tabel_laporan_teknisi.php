<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Isian laporan pekerjaan teknisi (format laporan: ID VALINS, ORDER, SC/WONUM, ODP, PORT, SN ONT, dst.). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('laporan_teknisi', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('monitoring_id')->unique();
            foreach (\App\Models\LaporanTeknisi::KOLOM as $kolom => $label) {
                $t->string($kolom, 150)->nullable();
            }
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('laporan_teknisi');
    }
};
