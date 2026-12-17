<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Pernyataan kendala teknisi pada tahap Validasi. Order yang sudah menunggu validasi dianggap sudah menyatakan (tanpa kendala). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('monitorings', function (Blueprint $t) {
            $t->string('kendala_jenis', 60)->nullable();
            $t->text('kendala_catatan')->nullable();
            $t->timestamp('kendala_dinyatakan_pada')->nullable();
        });

        DB::table('monitorings')->where('tahap', 'validasi')->update(['kendala_dinyatakan_pada' => DB::raw('COALESCE(statusdate, CURRENT_TIMESTAMP)')]);
    }

    public function down(): void
    {
        Schema::table('monitorings', function (Blueprint $t) {
            $t->dropColumn(['kendala_jenis', 'kendala_catatan', 'kendala_dinyatakan_pada']);
        });
    }
};
