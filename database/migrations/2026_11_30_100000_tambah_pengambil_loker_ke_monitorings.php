<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Loker Helpdesk: order yang diambil HD terkunci ke HD itu (diambil_oleh) dan waktunya dicatat (diambil_pada). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('monitorings', function (Blueprint $t) {
            $t->unsignedBigInteger('diambil_oleh')->nullable()->index();
            $t->timestamp('diambil_pada')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('monitorings', function (Blueprint $t) {
            $t->dropIndex(['diambil_oleh']);
            $t->dropColumn(['diambil_oleh', 'diambil_pada']);
        });
    }
};
