<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Tambah role corlap serta kolom verifikasi kendala Corlap -> eskalasi ke TSEL. */
return new class extends Migration
{
    public function up(): void
    {
        $mysql = in_array(DB::getDriverName(), ['mysql', 'mariadb'], true);
        if ($mysql) {
            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('admin','hd','teknisi','edp','tsel','tif','service_area','oc3','corlap') NOT NULL DEFAULT 'hd'");
        }

        Schema::table('monitorings', function (Blueprint $t) {
            if (! Schema::hasColumn('monitorings', 'corlap_status')) {
                $t->string('corlap_status', 20)->nullable();
            }
            if (! Schema::hasColumn('monitorings', 'corlap_catatan')) {
                $t->text('corlap_catatan')->nullable();
            }
            if (! Schema::hasColumn('monitorings', 'corlap_oleh')) {
                $t->unsignedBigInteger('corlap_oleh')->nullable();
            }
            if (! Schema::hasColumn('monitorings', 'corlap_pada')) {
                $t->timestamp('corlap_pada')->nullable();
            }
            if (! Schema::hasColumn('monitorings', 'diteruskan_ke_tsel')) {
                $t->boolean('diteruskan_ke_tsel')->default(false);
            }
        });

        Schema::table('monitorings', function (Blueprint $t) {
            $t->index('corlap_status');
            $t->index('diteruskan_ke_tsel');
        });

        DB::table('monitorings')
            ->where('status', 'KENDALA')
            ->whereNull('corlap_status')
            ->update(['corlap_status' => 'menunggu']);
    }

    public function down(): void
    {
        Schema::table('monitorings', function (Blueprint $t) {
            $drop = [];
            foreach (['corlap_status', 'corlap_catatan', 'corlap_oleh', 'corlap_pada', 'diteruskan_ke_tsel'] as $kol) {
                if (Schema::hasColumn('monitorings', $kol)) {
                    $drop[] = $kol;
                }
            }
            if ($drop) {
                if (in_array('corlap_status', $drop, true)) {
                    $t->dropIndex(['corlap_status']);
                }
                if (in_array('diteruskan_ke_tsel', $drop, true)) {
                    $t->dropIndex(['diteruskan_ke_tsel']);
                }
                $t->dropColumn($drop);
            }
        });

        $mysql = in_array(DB::getDriverName(), ['mysql', 'mariadb'], true);
        if ($mysql) {
            DB::table('users')->where('role', 'corlap')->update(['role' => 'hd']);
            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('admin','hd','teknisi','edp','tsel','tif','service_area','oc3') NOT NULL DEFAULT 'hd'");
        }
    }
};
