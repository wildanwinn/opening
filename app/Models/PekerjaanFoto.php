<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PekerjaanFoto extends Model
{
    protected $fillable = ['monitoring_id', 'user_id', 'jenis', 'slot', 'path'];

    /** Evident pekerjaan: slot => label, urut sesuai format laporan pembimbing. */
    public const SLOT = [
        'odp_terbuka' => 'ODP TERBUKA', 'odp_tertutup' => 'ODP TERTUTUP', 'qr_odp' => 'QR ODP',
        'rumah_pelanggan' => 'RUMAH PELANGGAN', 's_clamp' => 'S-CLAMP', 'otp' => 'OTP', 'valins' => 'VALINS',
        'hasil_ukur' => 'HASIL UKUR JARINGAN', 'lokasi_ont' => 'LOKASI ONT', 'sn_ont' => 'SN ONT',
    ];

    /** true = tugas baru bisa diselesaikan kalau 10 evident lengkap; false = boleh bertahap/kurang. */
    public const WAJIB_LENGKAP = true;
}
