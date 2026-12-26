<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Monitoring extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'order_masuk_pada'   => 'datetime',
        'diambil_pada'       => 'datetime',
        'dikirim_pada'       => 'datetime',
        'mulai_pada'         => 'datetime',
        'divalidasi_pada'         => 'datetime',
        'kendala_dinyatakan_pada' => 'datetime',
        'corlap_pada'             => 'datetime',
        'diteruskan_ke_tsel' => 'boolean',
        'datecreated'        => 'datetime',
        'tgl_manja'          => 'datetime',
        'statusdate'         => 'datetime',
    ];

    public function stoRelasi()
    {
        return $this->belongsTo(Sto::class, 'sto', 'kode_sto');
    }

    /** Relasi lewat kunci nama: monitorings.odp_name = odps.nama_odp. */
    /** Kode order tanpa ODP yang tetap boleh dikirim ke teknisi: MOK, dan 1- (versi lama belum punya ODP). */
    public function bolehTanpaOdp(): bool
    {
        $kode = mb_strtolower(trim((string) $this->scorderno));

        return str_starts_with($kode, 'mok') || str_starts_with($kode, '1-');
    }

    /** Aturan Send: order wajib punya ODP, kecuali MOK dan 1- (lihat bolehTanpaOdp). */
    public function bisaDikirim(): bool
    {
        return filled($this->odp_name) || $this->bolehTanpaOdp();
    }

    public function odp()
    {
        return $this->belongsTo(Odp::class, 'odp_name', 'nama_odp');
    }

    /** Data BIMA untuk WO ini (kunci: wonum = workorder). */
    public function bima()
    {
        return $this->hasOne(BimaOrder::class, 'workorder', 'wonum');
    }

    /** Ada isinya = order TSEL; tidak ada = non-TSEL. */
    public function tsel()
    {
        return $this->hasOne(TselOrder::class, 'workorder', 'wonum');
    }

    public function kpro()
    {
        return $this->hasOne(KproOrder::class, 'wonum', 'wonum');
    }

    /** Status yang ditampilkan di Data Monitoring: dari BIMA, kalau WO belum ada di BIMA pakai status sendiri. */
    public function getStatusTampilAttribute(): ?string
    {
        return $this->bima?->status ?? $this->status;
    }

    public function uploadBatch()
    {
        return $this->belongsTo(UploadBatch::class);
    }

    public function pekerjaanMaterials()
    {
        return $this->hasMany(PekerjaanMaterial::class);
    }

    public function fotos()
    {
        return $this->hasMany(PekerjaanFoto::class);
    }

    public function logs()
    {
        return $this->hasMany(OrderEditLog::class);
    }

    /**
     * Batasi data sesuai user.
     * - Selain teknisi: boleh semua.
     * - Teknisi dengan STO: hanya order di STO-nya.
     * - Teknisi tanpa STO: hanya order yang di-assign ke dia sendiri
     *   (sebelumnya teknisi tanpa STO bisa melihat semua data).
     */
    /** Status BIMA yang berarti order sudah selesai/batal: tidak masuk Loker. */
    public const STATUS_TUTUP = ['COMPWORK', 'COMPLETE', 'CANCLWORK', 'INSTCOMP'];

    /** Langkah alur teknisi, urut: tahap => label. Tahap kosong = belum mulai. */
    public const ALUR = ['mulai' => 'Mulai', 'lokasi' => 'Lokasi', 'pre' => 'Pre', 'validasi' => 'Validasi', 'selesai' => 'Selesai'];

    /** Jenis kendala yang bisa dinyatakan teknisi (daftar dari TA HD PKL). BATAL menutup order, yang lain bisa dilanjutkan. */
    public const KENDALA = [
        'Kendala Pelanggan', 'Kendala Teknis', 'Kendala Jalur / Tarikan', 'Salah tagging',
        'Kendala Izin BA OK', 'Kendala Izin BA NOK', 'ODP FULL', 'ODP RUSAK', 'BATAL', 'CUACA',
    ];

    /** Tahap yang sedang berjalan (sudah dimulai, belum selesai). 'jalan' = data alur lama. */
    public const TAHAP_BERJALAN = ['lokasi', 'pre', 'jalan', 'validasi'];

    /** Tahap menurut alur sekarang: 'jalan' dari alur lama diperlakukan sebagai 'pre'. */
    public function getTahapAlurAttribute(): ?string
    {
        return $this->tahap === 'jalan' ? 'pre' : $this->tahap;
    }

    /** Patokan waktu order masuk untuk menghitung responsivitas HD. */
    public function waktuOrderMasuk(): ?\Carbon\CarbonInterface
    {
        return $this->order_masuk_pada ?? $this->datecreated ?? $this->created_at;
    }

    /** Format durasi detik agar mudah dibaca (mis. "45 dtk", "2 mnt 10 dtk", "1 j 5 mnt"). */
    public static function formatDetik(?int $detik): string
    {
        if ($detik === null) {
            return '-';
        }
        $detik = max(0, $detik);
        if ($detik < 60) {
            return $detik . ' dtk';
        }
        $menit = intdiv($detik, 60);
        if ($menit < 60) {
            $sisa = $detik % 60;

            return $sisa > 0 ? "{$menit} mnt {$sisa} dtk" : "{$menit} mnt";
        }
        $jam = intdiv($menit, 60);
        $sisaMenit = $menit % 60;

        return $sisaMenit > 0 ? "{$jam} j {$sisaMenit} mnt" : "{$jam} j";
    }

    /** Order ini berstatus kendala (untuk filter OC3 dan akses verifikasi Corlap). */
    public function adalahKendala(): bool
    {
        return $this->status === 'KENDALA' || filled($this->kendala_jenis) || filled($this->corlap_status);
    }

    /** Yang boleh memverifikasi kendala dan melihat fotonya: admin atau corlap pada order kendala. */
    public function bisaDiverifikasiCorlap(User $user): bool
    {
        return ($user->isAdmin() || $user->isCorlap()) && $this->adalahKendala();
    }

    public function corlapVerifikator()
    {
        return $this->belongsTo(User::class, 'corlap_oleh');
    }

    /** Yang boleh memeriksa laporan dan melihat fotonya: admin, atau HD yang mengambil order ini. */
    public function bisaDivalidasi(User $user): bool
    {
        return $user->isAdmin() || ($user->isHd() && (int) $this->diambil_oleh === (int) $user->id);
    }

    /** Teknisi sudah menjawab "ada/tidak ada kendala" pada tahap Validasi. */
    public function sudahMenyatakanKendala(): bool
    {
        return $this->kendala_dinyatakan_pada !== null;
    }

    public function laporan()
    {
        return $this->hasOne(LaporanTeknisi::class);
    }

    public function pengambil()
    {
        return $this->belongsTo(User::class, 'diambil_oleh');
    }

    /** Order yang sudah di-Send / ditugaskan ke teknisi ini (berlaku walau teknisi punya STO). */
    public function scopeDitugaskanKe($query, User $user)
    {
        return $query->where(function ($q) use ($user) {
            if (! blank($user->kode_teknisi)) {
                $q->where('chief_code', $user->kode_teknisi);
            } else {
                $q->where('chief_code', $user->nik)
                  ->orWhere(fn ($x) => $x->whereNull('chief_code')->where('chief_name', $user->nama));
            }
        });
    }

    /** Tugas yang sedang berjalan milik user (diprioritaskan: pre/jalan -> lokasi -> validasi). */
    public static function tugasAktifUntuk(User $user): ?self
    {
        $query = $user->isTeknisi() ? self::ditugaskanKe($user) : self::untukUser($user);

        return $query
            ->whereIn('tahap', self::TAHAP_BERJALAN)
            ->where(fn ($w) => $w->whereNull('status')->orWhereNotIn('status', ['COMPWORK', 'COMPLETE', 'CANCLWORK']))
            ->orderByRaw("CASE tahap WHEN 'pre' THEN 0 WHEN 'jalan' THEN 0 WHEN 'lokasi' THEN 1 WHEN 'validasi' THEN 2 ELSE 3 END")
            ->orderByDesc('statusdate')
            ->orderByDesc('datecreated')
            ->first();
    }

    /** Order yang masih berjalan (status BIMA; kalau belum ada di BIMA pakai statusnya sendiri). */
    public function scopeAktif($query)
    {
        return $query->where(function ($q) {
            $q->whereHas('bima', fn ($b) => $b->where(fn ($x) => $x->whereNull('status')->orWhereNotIn('status', self::STATUS_TUTUP)))
              ->orWhere(fn ($x) => $x->whereDoesntHave('bima')->where(fn ($y) => $y->whereNull('status')->orWhereNotIn('status', self::STATUS_TUTUP)));
        });
    }

    public function scopeUntukUser($query, $user)
    {
        if ($user->role === 'oc3') {
            return $query->where(function ($q) {
                $q->where('monitorings.status', 'KENDALA')
                  ->orWhereNotNull('monitorings.kendala_jenis')
                  ->orWhereHas('bima', fn ($b) => $b->where('status', 'KENDALA'));
            });
        }

        if ($user->role === 'tsel') {
            return $query->where(function ($q) {
                $q->whereNull('monitorings.diambil_oleh')
                  ->orWhere('monitorings.diteruskan_ke_tsel', true);
            });
        }

        if (! $user->isTeknisi()) {
            return $query;
        }

        if ($user->sto) {
            return $query->where('sto', $user->sto->kode_sto);
        }

        return $query->where(function ($q) use ($user) {
            if (! blank($user->kode_teknisi)) {
                $q->where('chief_code', $user->kode_teknisi);
            } else {
                $q->where('chief_name', $user->nama);
            }
        });
    }
}
