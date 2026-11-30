<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Evident pekerjaan: tiap foto menempati satu slot urutan (ODP terbuka, ODP tertutup, dst.). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pekerjaan_fotos', function (Blueprint $t) {
            $t->string('slot', 30)->nullable();
            $t->index(['monitoring_id', 'slot']);
        });
    }

    public function down(): void
    {
        Schema::table('pekerjaan_fotos', function (Blueprint $t) {
            $t->dropIndex(['monitoring_id', 'slot']);
            $t->dropColumn('slot');
        });
    }
};
