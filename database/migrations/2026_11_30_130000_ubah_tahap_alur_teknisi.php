<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Alur baru: Mulai → Lokasi → Pre → Validasi → Selesai. Tugas yang sedang berjalan dipetakan ke tahap yang setara. */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('monitorings')->where('tahap', 'pre')->update(['tahap' => 'lokasi']);  // baru Mulai, belum sampai lokasi
        DB::table('monitorings')->where('tahap', 'jalan')->update(['tahap' => 'pre']);   // sudah di jalan, Pre (evident) belum diisi
    }

    public function down(): void
    {
        DB::table('monitorings')->where('tahap', 'pre')->update(['tahap' => 'jalan']);
        DB::table('monitorings')->where('tahap', 'lokasi')->update(['tahap' => 'pre']);
    }
};
