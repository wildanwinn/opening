<?php

namespace App\Http\Controllers;

use App\Models\LaporanTeknisi;
use App\Models\Material;
use App\Models\Monitoring;
use App\Models\PekerjaanFoto;
use App\Models\User;
use App\Services\Foto\PenyimpananFoto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Tampilan mobile teknisi. Alur: Mulai -> Lokasi -> Pre (material, 10 evident, laporan) -> Validasi -> Selesai.
 * Tiap tahap memperbarui status & statusdate order, jadi Dashboard Harian ikut bergerak.
 */
class TugasController extends Controller
{
    public function __construct(private PenyimpananFoto $penyimpanan)
    {
    }

    private function ambil(int|string $id): Monitoring
    {
        return Monitoring::ditugaskanKe(Auth::user())->with('odp')->findOrFail($id);
    }

    private function catat(Monitoring $m, string $status, string $tahap): void
    {
        $m->update(['status' => $status, 'tahap' => $tahap, 'statusdate' => now()]);
    }

    /** Arahkan ke halaman yang sesuai dengan tahap order. */
    private function keTahap(Monitoring $m)
    {
        return match ($m->tahap_alur) {
            'lokasi'   => redirect()->route('tugas.lokasi', $m),
            'pre'      => redirect()->route('tugas.pre', $m),
            'validasi' => redirect()->route('tugas.validasi', $m),
            'selesai'  => redirect()->route('tugas.index'),
            default    => redirect()->route('tugas.index')->with('error', 'Tekan "Mulai" dulu pada tugas ini.'),
        };
    }

    /** Ambil daftar tugas yang sudah di-Send ke teknisi + ringkasan statistik. */
    private function ambilDataTugas(User $user, string $q = ''): array
    {
        $tugas = Monitoring::ditugaskanKe($user)
            ->where(fn ($w) => $w->whereNull('tahap')->orWhere('tahap', '!=', 'selesai'))
            ->where(fn ($w) => $w->whereNull('status')->orWhereNotIn('status', Monitoring::STATUS_TUTUP))
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x
                ->where('odp_name', 'like', "%$q%")->orWhere('wonum', 'like', "%$q%")
                ->orWhere('customer_name', 'like', "%$q%")))
            ->orderByRaw("CASE tahap WHEN 'pre' THEN 0 WHEN 'jalan' THEN 0 WHEN 'lokasi' THEN 1 WHEN 'validasi' THEN 2 ELSE 3 END")
            ->orderByDesc('datecreated')
            ->limit(30)
            ->get();

        $aktif = $tugas->first(fn ($t) => in_array($t->tahap, Monitoring::TAHAP_BERJALAN, true));

        $dasar = Monitoring::ditugaskanKe($user);
        $stat  = [
            'belum'   => (clone $dasar)->whereNull('tahap')->where(fn ($w) => $w->whereNull('status')->orWhereNotIn('status', Monitoring::STATUS_TUTUP))->count(),
            'jalan'   => (clone $dasar)->whereIn('tahap', Monitoring::TAHAP_BERJALAN)->count(),
            'selesai' => (clone $dasar)->whereIn('status', ['COMPWORK', 'COMPLETE'])->whereDate('statusdate', today())->count(),
        ];

        return compact('tugas', 'aktif', 'stat');
    }

    private function ringkasTugas(Monitoring $t): array
    {
        $ruteLanjut = match ($t->tahap_alur) {
            'lokasi'   => route('tugas.lokasi', $t),
            'pre'      => route('tugas.pre', $t),
            'validasi' => route('tugas.validasi', $t),
            default    => route('tugas.lokasi', $t),
        };

        return [
            'id'               => $t->id,
            'wonum'            => $t->wonum,
            'sto'              => $t->sto,
            'odp_name'         => $t->odp_name,
            'customer_name'    => $t->customer_name,
            'customer_singkat' => $t->customer_name ? Str::limit($t->customer_name, 18) : null,
            'tahap'            => $t->tahap,
            'tahap_alur'       => $t->tahap_alur,
            'catatan_validasi' => $t->catatan_validasi,
            'url_lokasi'       => route('tugas.lokasi', $t),
            'url_mulai'        => route('tugas.mulai', $t),
            'url_lanjut'       => $ruteLanjut,
        ];
    }

    public function index(Request $request)
    {
        $q    = trim((string) $request->query('q'));
        $data = $this->ambilDataTugas(Auth::user(), $q);

        return view('tugas.index', $data + [
            'q'         => $q,
            'tugasJson' => $data['tugas']->map(fn (Monitoring $t) => $this->ringkasTugas($t))->values(),
        ]);
    }

    /** Polling ringan agar tugas baru yang di-Send HD langsung muncul tanpa refresh manual. */
    public function data(Request $request)
    {
        $q    = trim((string) $request->query('q'));
        $data = $this->ambilDataTugas(Auth::user(), $q);

        return response()->json([
            'now'   => now()->timestamp,
            'stat'  => $data['stat'],
            'aktif' => $data['aktif'] ? $this->ringkasTugas($data['aktif']) : null,
            'tugas' => $data['tugas']->map(fn (Monitoring $t) => $this->ringkasTugas($t))->values(),
        ])->header('Cache-Control', 'no-store');
    }

    public function mulai(Monitoring $monitoring)
    {
        $m = $this->ambil($monitoring->id);
        if ($m->tahap === null) {
            $m->update([
                'status'     => 'STARTWORK',
                'tahap'      => 'lokasi',
                'statusdate' => now(),
                'mulai_pada' => $m->mulai_pada ?? now(),
            ]);
        }

        return $this->keTahap($m);
    }

    /** Peta ODP. Bisa dibuka kapan saja; tombol "sudah tiba" hanya muncul di tahap Lokasi. */
    public function lokasi(Monitoring $monitoring)
    {
        $m = $this->ambil($monitoring->id);

        return view('tugas.lokasi', ['m' => $m, 'odp' => $m->odp]);
    }

    public function tiba(Monitoring $monitoring)
    {
        $m = $this->ambil($monitoring->id);
        if ($m->tahap === 'lokasi') {
            $this->catat($m, 'CONTWORK', 'pre');
        }

        return $this->keTahap($m);
    }

    public function pre(Monitoring $monitoring)
    {
        $m = $this->ambil($monitoring->id);
        if ($m->tahap_alur !== 'pre') {
            return $this->keTahap($m);
        }

        $materials = Material::orderBy('id')->get();
        $qty       = $m->pekerjaanMaterials()->pluck('qty', 'material_id');
        $eviden    = $m->fotos()->where('jenis', 'eviden')->get()->keyBy('slot');
        $laporan   = LaporanTeknisi::untuk($m, Auth::user());

        return view('tugas.pre', compact('m', 'materials', 'qty', 'eviden', 'laporan'));
    }

    /** aksi=simpan: simpan sementara. aksi=kirim: ajukan ke Validasi (evident harus lengkap). */
    public function simpanPre(Request $request, Monitoring $monitoring)
    {
        $m = $this->ambil($monitoring->id);
        if ($m->tahap_alur !== 'pre') {
            return $this->keTahap($m);
        }

        $request->validate([
            'aksi'      => 'nullable|in:simpan,kirim',
            'qty'       => 'nullable|array',
            'qty.*'     => 'nullable|integer|min:0|max:100000',
            'catatan'   => 'nullable|string|max:1000',
            'laporan'   => 'nullable|array',
            'laporan.*' => 'nullable|string|max:150',
            'laporan.jenis_order' => ['nullable', Rule::in(LaporanTeknisi::JENIS_ORDER)],
        ]);

        foreach ((array) $request->input('qty', []) as $materialId => $jumlah) {
            $jumlah = (int) $jumlah;
            if (! Material::whereKey($materialId)->exists()) {
                continue;
            }
            if ($jumlah > 0) {
                $m->pekerjaanMaterials()->updateOrCreate(['material_id' => $materialId], ['qty' => $jumlah]);
            } else {
                $m->pekerjaanMaterials()->where('material_id', $materialId)->delete();
            }
        }

        if ($request->has('laporan')) {
            $isi = array_intersect_key((array) $request->input('laporan'), LaporanTeknisi::KOLOM);
            $isi = array_map(fn ($v) => filled($v) ? trim($v) : null, $isi);
            LaporanTeknisi::updateOrCreate(['monitoring_id' => $m->id], $isi);
        }

        if ($request->has('catatan')) {
            $m->catatan_teknisi = $request->input('catatan');
            $m->save();
        }

        if ($request->input('aksi') !== 'kirim') {
            return redirect()->route('tugas.pre', $m)->with('sukses', 'Tersimpan. Lanjutkan kapan saja.');
        }

        $kurang = array_diff_key(PekerjaanFoto::SLOT, array_flip($m->fotos()->where('jenis', 'eviden')->pluck('slot')->all()));
        if (PekerjaanFoto::WAJIB_LENGKAP && $kurang) {
            return redirect()->route('tugas.pre', $m)->with('error', 'Evident pekerjaan belum lengkap, kurang: ' . implode(', ', $kurang) . '.');
        }

        $m->update(['kendala_jenis' => null, 'kendala_catatan' => null, 'kendala_dinyatakan_pada' => null]);
        $this->catat($m, 'CONTWORK', 'validasi');

        return redirect()->route('tugas.validasi', $m)->with('sukses', 'Laporan tersimpan. Sekarang nyatakan ada atau tidak ada kendala.');
    }

    /** Layar tunggu setelah laporan dikirim. */
    public function validasi(Monitoring $monitoring)
    {
        $m = $this->ambil($monitoring->id);
        if ($m->tahap !== 'validasi') {
            return $this->keTahap($m);
        }

        return view('tugas.validasi', [
            'm'       => $m,
            'eviden'  => $m->fotos()->where('jenis', 'eviden')->get()->keyBy('slot'),
            'laporan' => LaporanTeknisi::untuk($m, Auth::user()),
        ]);
    }

    /** Teknisi menjawab: tidak ada kendala, atau ada kendala (jenis + catatan). Setelah itu baru masuk antrean HD. */
    public function nyatakanKendala(Request $request, Monitoring $monitoring)
    {
        $m = $this->ambil($monitoring->id);
        if ($m->tahap !== 'validasi' || $m->sudahMenyatakanKendala()) {
            return $this->keTahap($m);
        }

        $data = $request->validate([
            'ada_kendala'     => 'required|in:ya,tidak',
            'kendala_jenis'   => ['exclude_unless:ada_kendala,ya', 'required', Rule::in(Monitoring::KENDALA)],
            'kendala_catatan' => ['exclude_unless:ada_kendala,ya', 'required', 'string', 'max:1000'],
        ], [
            'ada_kendala.required'     => 'Pilih ada atau tidak ada kendala.',
            'kendala_jenis.required'   => 'Pilih jenis kendala.',
            'kendala_catatan.required' => 'Tulis keterangan kendala.',
        ]);

        $ada = $data['ada_kendala'] === 'ya';
        $m->update([
            'kendala_jenis'           => $ada ? $data['kendala_jenis'] : null,
            'kendala_catatan'         => $ada ? $data['kendala_catatan'] : null,
            'kendala_dinyatakan_pada' => now(),
            'statusdate'              => now(),
        ]);

        return redirect()->route('tugas.validasi', $m)->with('sukses', $ada ? 'Kendala terkirim ke HD.' : 'Terkirim ke HD untuk divalidasi.');
    }

    /** Unggah satu foto evident ke satu slot. Satu request = satu foto; unggah ulang menggantikan yang lama. */
    public function unggahFoto(Request $request, Monitoring $monitoring, string $slot)
    {
        $m = $this->ambil($monitoring->id);
        abort_unless(array_key_exists($slot, PekerjaanFoto::SLOT), 404);

        if ($m->tahap_alur !== 'pre') {
            return response()->json(['message' => 'Foto tidak bisa diubah pada tahap ini.'], 409);
        }

        $request->validate([
            'foto' => 'required|image|mimes:jpg,jpeg,png,webp|max:' . config('foto.maks_kb'),
        ], [
            'foto.required' => 'Foto belum terkirim.',
            'foto.image'    => 'File evident harus berupa gambar (jpg/png).',
            'foto.mimes'    => 'File evident harus berupa gambar (jpg/png).',
            'foto.max'      => 'Ukuran foto terlalu besar.',
        ]);

        $file = $request->file('foto');
        $path = "pekerjaan/{$m->id}/{$slot}-" . Str::random(20) . '.' . ($file->extension() ?: 'jpg');

        try {
            $this->penyimpanan->simpan($path, $file->get(), $file->getMimeType());
        } catch (\RuntimeException $e) {
            report($e);

            return response()->json(['message' => 'Foto gagal disimpan. Coba lagi atau hubungi admin.'], 503);
        }

        // Simpan yang baru dulu, baru buang yang lama: kalau gagal di tengah, foto lama tetap ada.
        $lama = $m->fotos()->where('jenis', 'eviden')->where('slot', $slot)->get();
        $foto = $m->fotos()->create(['user_id' => Auth::id(), 'jenis' => 'eviden', 'slot' => $slot, 'path' => $path]);
        foreach ($lama as $f) {
            $f->delete();
            $this->penyimpanan->hapus($f->path);
        }

        return response()->json([
            'url'    => route('foto.tampil', $foto),
            'jumlah' => $m->fotos()->where('jenis', 'eviden')->distinct()->count('slot'),
        ]);
    }

    /** Tampilkan foto (disimpan privat, jadi lewat route ber-login). */
    public function foto(PekerjaanFoto $foto)
    {
        $user = Auth::user();
        if ($user->isTeknisi()) {
            Monitoring::ditugaskanKe($user)->findOrFail($foto->monitoring_id);
        } else {
            $order = Monitoring::findOrFail($foto->monitoring_id);
            abort_unless($order->bisaDivalidasi($user) || $order->bisaDiverifikasiCorlap($user), 403);
        }

        $berkas = $this->penyimpanan->ambil($foto->path);
        if ($berkas === null && config('foto.dir_sementara')) {
            // Penyimpanan sementara: tampilkan keterangan, bukan gambar rusak.
            $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="400" height="300"><rect width="400" height="300" fill="#eee"/>'
                . '<text x="200" y="155" font-family="sans-serif" font-size="18" text-anchor="middle" fill="#666">Foto sementara tidak tersedia</text></svg>';

            return response($svg, 200, ['Content-Type' => 'image/svg+xml', 'Cache-Control' => 'no-store']);
        }
        abort_if($berkas === null, 404);

        return response($berkas['isi'], 200, [
            'Content-Type'  => $berkas['mime'],
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }
}
