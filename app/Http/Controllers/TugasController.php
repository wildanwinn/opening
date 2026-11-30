<?php

namespace App\Http\Controllers;

use App\Models\Material;
use App\Models\Monitoring;
use App\Models\PekerjaanFoto;
use App\Services\Foto\PenyimpananFoto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Tampilan mobile teknisi. Alur: Mulai -> Pre (material + foto) -> Jalan -> Selesai.
 * Tiap tahap memperbarui status & statusdate order, jadi Dashboard Harian ikut bergerak.
 */
class TugasController extends Controller
{
    /** Minimal foto bukti material pada tahap Pre. */
    public const MIN_FOTO_PRE = 2;

    public function __construct(private PenyimpananFoto $penyimpanan)
    {
    }

    private function ambil(int|string $id): Monitoring
    {
        return Monitoring::untukUser(Auth::user())->with('odp')->findOrFail($id);
    }

    private function catat(Monitoring $m, string $status, string $tahap): void
    {
        $m->update(['status' => $status, 'tahap' => $tahap, 'statusdate' => now()]);
    }

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));

        $tugas = Monitoring::untukUser(Auth::user())
            ->where(fn ($w) => $w->whereNull('tahap')->orWhere('tahap', '!=', 'selesai'))
            ->where(fn ($w) => $w->whereNull('status')->orWhere('status', '!=', 'COMPWORK'))
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x
                ->where('odp_name', 'like', "%$q%")->orWhere('wonum', 'like', "%$q%")
                ->orWhere('customer_name', 'like', "%$q%")))
            ->orderByRaw("CASE tahap WHEN 'jalan' THEN 0 WHEN 'pre' THEN 1 ELSE 2 END")
            ->orderByDesc('datecreated')
            ->limit(30)
            ->get();

        $aktif = $tugas->first(fn ($t) => in_array($t->tahap, ['pre', 'jalan'], true));

        $dasar = Monitoring::untukUser(Auth::user());
        $stat  = [
            'belum'   => (clone $dasar)->whereNull('tahap')->where(fn ($w) => $w->whereNull('status')->orWhere('status', '!=', 'COMPWORK'))->count(),
            'jalan'   => (clone $dasar)->whereIn('tahap', ['pre', 'jalan'])->count(),
            'selesai' => (clone $dasar)->where('status', 'COMPWORK')->whereDate('statusdate', today())->count(),
        ];

        return view('tugas.index', compact('tugas', 'aktif', 'q', 'stat'));
    }

    public function mulai(Monitoring $monitoring)
    {
        $m = $this->ambil($monitoring->id);
        if ($m->tahap === null) {
            $this->catat($m, 'STARTWORK', 'pre');
        }

        return redirect()->route('tugas.pre', $m);
    }

    public function pre(Monitoring $monitoring)
    {
        $m = $this->ambil($monitoring->id);
        if ($m->tahap === null) {
            return redirect()->route('tugas.index')->with('error', 'Tekan "Mulai" dulu pada tugas ini.');
        }

        $materials = Material::orderBy('id')->get();
        $qty       = $m->pekerjaanMaterials()->pluck('qty', 'material_id');
        $fotos     = $m->fotos()->where('jenis', 'material')->get();

        return view('tugas.pre', compact('m', 'materials', 'qty', 'fotos') + ['minFoto' => self::MIN_FOTO_PRE]);
    }

    public function simpanPre(Request $request, Monitoring $monitoring)
    {
        $m = $this->ambil($monitoring->id);

        $request->validate([
            'qty'      => 'nullable|array',
            'qty.*'    => 'nullable|integer|min:0|max:100000',
            'eviden'   => 'nullable|array',
            'eviden.*' => 'nullable|image|max:8192',
        ], [
            'eviden.*.image' => 'File evident harus berupa gambar (jpg/png).',
            'eviden.*.max'   => 'Ukuran tiap foto maksimal 8 MB.',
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

        foreach ((array) $request->file('foto', []) as $file) {
            $path = "pekerjaan/{$m->id}/material-" . Str::random(20) . '.' . ($file->extension() ?: 'jpg');
            try {
                $this->penyimpanan->simpan($path, $file->get(), $file->getMimeType());
            } catch (\RuntimeException $e) {
                report($e);

                return back()->withInput()->with('error', 'Foto gagal disimpan. Coba lagi atau hubungi admin.');
            }
            $m->fotos()->create(['user_id' => Auth::id(), 'jenis' => 'material', 'path' => $path]);
        }

        if ($m->fotos()->where('jenis', 'material')->count() < self::MIN_FOTO_PRE) {
            return back()->withInput()->with('error', 'Upload minimal ' . self::MIN_FOTO_PRE . ' foto evident pekerjaan dulu.');
        }

        $this->catat($m, 'CONTWORK', 'jalan');

        return redirect()->route('tugas.lokasi', $m)->with('sukses', 'Material tersimpan. Selamat jalan!');
    }

    public function lokasi(Monitoring $monitoring)
    {
        $m = $this->ambil($monitoring->id);

        return view('tugas.lokasi', ['m' => $m, 'odp' => $m->odp]);
    }

    public function selesai(Monitoring $monitoring)
    {
        $m = $this->ambil($monitoring->id);
        if ($m->tahap !== 'jalan') {
            return redirect()->route($m->tahap === 'pre' ? 'tugas.pre' : 'tugas.index', $m->tahap === 'pre' ? [$m] : [])
                ->with('error', 'Selesaikan tahap sebelumnya dulu.');
        }

        $ringkas = $m->pekerjaanMaterials()->with('material')->get();
        $eviden  = $m->fotos()->where('jenis', 'eviden')->get()->keyBy('slot');

        $laporan = \App\Models\LaporanTeknisi::untuk($m, Auth::user());

        return view('tugas.selesai', compact('m', 'ringkas', 'eviden', 'laporan'));
    }

    public function simpanSelesai(Request $request, Monitoring $monitoring)
    {
        $m = $this->ambil($monitoring->id);

        $request->validate([
            'catatan'  => 'nullable|string|max:1000',
            'laporan'  => 'nullable|array',
            'laporan.*' => 'nullable|string|max:150',
            'laporan.jenis_order' => ['nullable', \Illuminate\Validation\Rule::in(\App\Models\LaporanTeknisi::JENIS_ORDER)],
        ]);

        if ($request->has('laporan')) {
            $isi = array_intersect_key((array) $request->input('laporan'), \App\Models\LaporanTeknisi::KOLOM);
            $isi = array_map(fn ($v) => filled($v) ? trim($v) : null, $isi);
            \App\Models\LaporanTeknisi::updateOrCreate(['monitoring_id' => $m->id], $isi);
        }

        $m->catatan_teknisi = $request->input('catatan');
        $m->save(); // laporan dan catatan tetap tersimpan walau evident belum lengkap

        $kurang = array_diff_key(PekerjaanFoto::SLOT, array_flip($m->fotos()->where('jenis', 'eviden')->pluck('slot')->all()));
        if (PekerjaanFoto::WAJIB_LENGKAP && $kurang) {
            return back()->withInput()->with('error', 'Evident pekerjaan belum lengkap, kurang: ' . implode(', ', $kurang) . '.');
        }

        $this->catat($m, 'COMPWORK', 'selesai');

        return redirect()->route('tugas.index')->with('sukses', "Tugas {$m->wonum} selesai. Kerja bagus!");
    }

    /** Unggah satu foto evident ke satu slot. Satu request = satu foto; unggah ulang menggantikan yang lama. */
    public function unggahFoto(Request $request, Monitoring $monitoring, string $slot)
    {
        $m = $this->ambil($monitoring->id);
        abort_unless(array_key_exists($slot, PekerjaanFoto::SLOT), 404);

        if ($m->tahap !== 'jalan') {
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
        Monitoring::untukUser(Auth::user())->findOrFail($foto->monitoring_id);

        $berkas = $this->penyimpanan->ambil($foto->path);
        abort_if($berkas === null, 404);

        return response($berkas['isi'], 200, [
            'Content-Type'  => $berkas['mime'],
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }
}
