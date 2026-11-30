<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LaporanTeknisi extends Model
{
    protected $table = 'laporan_teknisi';
    protected $guarded = ['id'];

    /** kolom => label, urut sesuai format laporan. */
    public const KOLOM = [
        'id_valins' => 'ID VALINS', 'jenis_order' => 'ORDER', 'sc_wonum' => 'SC / WONUM', 'odp' => 'ODP',
        'port' => 'PORT', 'sisa' => 'SISA', 'sn_ont_lama' => 'SN ONT LAMA', 'sn_ont_baru' => 'SN ONT BARU',
        'stb_id' => 'STB ID', 'ip_cam' => 'IP CAM', 'wifi_ext' => 'WIFI EXT', 'dc' => 'DC', 'soc' => 'SOC',
        'precon' => 'PRECON', 'mitra' => 'MITRA', 'teknisi' => 'TEKNISI', 'crew_nik' => 'CREW / NIK',
        'bc' => 'BC', 'sclam' => 'SCLAM', 'breket' => 'BREKET', 'otp' => 'OTP', 'prekso' => 'PREKSO',
        't7' => 'T7', 'ass_tiang' => 'ASS TIANG',
    ];

    public const JENIS_ORDER = ['PSB', 'MO', 'PDA'];

    /** Isian awal otomatis dari order dan teknisi; teknisi bebas mengubah atau menghapusnya. */
    public static function bawaan(Monitoring $m, User $teknisi): array
    {
        $sc = filled($m->scorderno) ? $m->scorderno . ' / ' . $m->wonum : $m->wonum;

        return [
            'jenis_order' => $m->bolehTanpaOdp() && str_starts_with(mb_strtolower((string) $m->scorderno), 'mok') ? 'MO' : 'PSB',
            'sc_wonum'    => $sc,
            'odp'         => $m->odp_name,
            'teknisi'     => $teknisi->nama,
            'crew_nik'    => filled($teknisi->kode_teknisi) ? $teknisi->kode_teknisi : $teknisi->nik,
        ];
    }

    /** Nilai untuk form: yang sudah tersimpan, kalau belum ada pakai isian otomatis. */
    public static function untuk(Monitoring $m, User $teknisi): array
    {
        $simpan = $m->laporan?->only(array_keys(self::KOLOM));

        return $simpan ?: array_merge(array_fill_keys(array_keys(self::KOLOM), null), self::bawaan($m, $teknisi));
    }
}
