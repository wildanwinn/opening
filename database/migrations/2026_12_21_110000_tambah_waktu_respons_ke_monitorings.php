<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Pencatatan waktu respons HD: order masuk -> pickup (Loker) -> Send -> teknisi mulai. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('monitorings', function (Blueprint $t) {
            if (! Schema::hasColumn('monitorings', 'order_masuk_pada')) {
                $t->timestamp('order_masuk_pada')->nullable();
            }
            if (! Schema::hasColumn('monitorings', 'dikirim_pada')) {
                $t->timestamp('dikirim_pada')->nullable();
            }
            if (! Schema::hasColumn('monitorings', 'mulai_pada')) {
                $t->timestamp('mulai_pada')->nullable();
            }
            if (! Schema::hasColumn('monitorings', 'respon_pickup_detik')) {
                $t->unsignedInteger('respon_pickup_detik')->nullable();
            }
            if (! Schema::hasColumn('monitorings', 'respon_kirim_detik')) {
                $t->unsignedInteger('respon_kirim_detik')->nullable();
            }
        });

        Schema::table('monitorings', function (Blueprint $t) {
            $t->index('diambil_pada');
            $t->index('dikirim_pada');
        });
    }

    public function down(): void
    {
        Schema::table('monitorings', function (Blueprint $t) {
            $t->dropIndex(['diambil_pada']);
            $t->dropIndex(['dikirim_pada']);
            $t->dropColumn([
                'order_masuk_pada',
                'dikirim_pada',
                'mulai_pada',
                'respon_pickup_detik',
                'respon_kirim_detik',
            ]);
        });
    }
};
