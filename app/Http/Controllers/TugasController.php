<?php

namespace App\Http\Controllers;

use App\Models\LaporanTeknisi;
use App\Models\Material;
use App\Models\Monitoring;
use App\Models\PekerjaanFoto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

/**
 * Tampilan mobile teknisi. Alur: Mulai -> Lokasi -> Pre (material, laporan, 10 evident) -> Validasi -> Selesai.
 * Tiap tahap memperbarui status & statusdate order, jadi Dashboard Harian ikut bergerak.
 */
class TugasController extends Controller
{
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
            ->orderByRaw("CASE tahap WHEN 'tutup' THEN 0 WHEN 'validasi' THEN 1 WHEN 'pre' THEN 2 WHEN 'lokasi' THEN 3 ELSE 4 END")
            ->orderByDesc('datecreated')
            ->limit(30)
            ->get();

        $aktif = $tugas->first(fn ($t) => $t->urutanTahap() >= 1);

        $dasar = Monitoring::untukUser(Auth::user());
        $stat  = [
            'belum'   => (clone $dasar)->whereNull('tahap')->where(fn ($w) => $w->whereNull('status')->orWhere('status', '!=', 'COMPWORK'))->count(),
            'jalan'   => (clone $dasar)->whereIn('tahap', ['lokasi', 'pre', 'validasi', 'tutup'])->count(),
            'selesai' => (clone $dasar)->where('status', 'COMPWORK')->whereDate('statusdate', today())->count(),
        ];

        return view('tugas.index', compact('tugas', 'aktif', 'q', 'stat'));
    }

    /** Pastikan tugas sudah dimulai & belum selesai, dan sudah mencapai tahap $minimal; kalau tidak, arahkan ke halaman terakhir. */
    private function jaga(Monitoring $m, int $minimal)
    {
        if ($m->tahap === null) {
            return redirect()->route('tugas.index')->with('error', 'Tekan "Mulai" dulu pada tugas ini.');
        }
        if ($m->tahap === 'selesai') {
            return redirect()->route('tugas.index')->with('error', "Tugas {$m->wonum} sudah selesai.");
        }
        if ($m->urutanTahap() < $minimal) {
            return redirect()->route($m->rutePekerjaan(), $m)->with('error', 'Selesaikan tahap sebelumnya dulu.');
        }

        return null;
    }

    public function mulai(Monitoring $monitoring)
    {
        $m = $this->ambil($monitoring->id);
        if ($m->tahap === null) {
            $this->catat($m, 'STARTWORK', 'lokasi');
        }

        return redirect()->route($m->fresh()->rutePekerjaan(), $m);
    }

    public function lokasi(Monitoring $monitoring)
    {
        $m = $this->ambil($monitoring->id);

        return view('tugas.lokasi', ['m' => $m, 'odp' => $m->odp]);
    }

    /** Teknisi sudah tiba di lokasi ODP → lanjut ke Pre. */
    public function tiba(Monitoring $monitoring)
    {
        $m = $this->ambil($monitoring->id);
        if ($redir = $this->jaga($m, 1)) {
            return $redir;
        }
        if ($m->tahap === 'lokasi') {
            $this->catat($m, 'CONTWORK', 'pre');
        }

        return redirect()->route('tugas.pre', $m);
    }

    public function pre(Monitoring $monitoring)
    {
        $m = $this->ambil($monitoring->id);
        if ($redir = $this->jaga($m, 2)) {
            return $redir;
        }

        return view('tugas.pre', [
            'm'         => $m,
            'materials' => Material::orderBy('id')->get(),
            'qty'       => $m->pekerjaanMaterials()->pluck('qty', 'material_id'),
            'eviden'    => $m->fotos()->where('jenis', 'eviden')->get()->keyBy('slot'),
            'laporan'   => LaporanTeknisi::untuk($m, Auth::user()),
        ]);
    }

    /** Simpan material, isian laporan, dan evident. Selalu tersimpan; lanjut ke Validasi hanya kalau evident lengkap. */
    public function simpanPre(Request $request, Monitoring $monitoring)
    {
        $m = $this->ambil($monitoring->id);
        if ($redir = $this->jaga($m, 2)) {
            return $redir;
        }

        $request->validate([
            'qty'       => 'nullable|array',
            'qty.*'     => 'nullable|integer|min:0|max:100000',
            'laporan'   => 'nullable|array',
            'laporan.*' => 'nullable|string|max:150',
            'laporan.jenis_order' => ['nullable', \Illuminate\Validation\Rule::in(LaporanTeknisi::JENIS_ORDER)],
            'eviden'    => 'nullable|array',
            'eviden.*'  => 'nullable|image|max:8192',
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

        if ($request->has('laporan')) {
            $isi = array_intersect_key((array) $request->input('laporan'), LaporanTeknisi::KOLOM);
            $isi = array_map(fn ($v) => filled($v) ? trim($v) : null, $isi);
            LaporanTeknisi::updateOrCreate(['monitoring_id' => $m->id], $isi);
        }

        // Evident: satu foto per slot; unggah ulang menggantikan foto lama di slot itu.
        foreach ((array) $request->file('eviden', []) as $slot => $file) {
            if (! $file || ! array_key_exists($slot, PekerjaanFoto::SLOT)) {
                continue;
            }
            foreach ($m->fotos()->where('jenis', 'eviden')->where('slot', $slot)->get() as $lama) {
                Storage::delete($lama->path);
                $lama->delete();
            }
            $m->fotos()->create([
                'user_id' => Auth::id(),
                'jenis'   => 'eviden',
                'slot'    => $slot,
                'path'    => $file->store("pekerjaan/{$m->id}"),
            ]);
        }

        $kurang = $this->evidenKurang($m);
        if (PekerjaanFoto::WAJIB_LENGKAP && $kurang) {
            return back()->withInput()->with('error', 'Evident pekerjaan belum lengkap (data lain sudah tersimpan), kurang: ' . implode(', ', $kurang) . '.');
        }

        $m->update(['tahap' => 'validasi', 'statusdate' => now()]); // ubah data lagi = validasi ulang

        return redirect()->route('tugas.validasi', $m)->with('sukses', 'Data tersimpan. Periksa lagi sebelum menyelesaikan.');
    }

    /** @return array<string,string> slot => label yang belum ada fotonya */
    private function evidenKurang(Monitoring $m): array
    {
        return array_diff_key(PekerjaanFoto::SLOT, array_flip($m->fotos()->where('jenis', 'eviden')->pluck('slot')->all()));
    }

    /** Validasi: ringkasan seluruh isian sebelum tugas ditutup. */
    public function validasi(Monitoring $monitoring)
    {
        $m = $this->ambil($monitoring->id);
        if ($redir = $this->jaga($m, 3)) {
            return $redir;
        }

        return view('tugas.validasi', [
            'm'       => $m,
            'ringkas' => $m->pekerjaanMaterials()->with('material')->get(),
            'eviden'  => $m->fotos()->where('jenis', 'eviden')->get()->keyBy('slot'),
            'laporan' => LaporanTeknisi::untuk($m, Auth::user()),
            'kurang'  => $this->evidenKurang($m),
        ]);
    }

    public function konfirmasiValidasi(Monitoring $monitoring)
    {
        $m = $this->ambil($monitoring->id);
        if ($redir = $this->jaga($m, 3)) {
            return $redir;
        }
        if (PekerjaanFoto::WAJIB_LENGKAP && $this->evidenKurang($m)) {
            return redirect()->route('tugas.pre', $m)->with('error', 'Evident pekerjaan belum lengkap.');
        }
        if ($m->tahap === 'validasi') {
            $m->update(['tahap' => 'tutup', 'statusdate' => now()]);
        }

        return redirect()->route('tugas.selesai', $m);
    }

    public function selesai(Monitoring $monitoring)
    {
        $m = $this->ambil($monitoring->id);
        if ($redir = $this->jaga($m, 4)) {
            return $redir;
        }

        return view('tugas.selesai', compact('m'));
    }

    public function simpanSelesai(Request $request, Monitoring $monitoring)
    {
        $m = $this->ambil($monitoring->id);
        if ($redir = $this->jaga($m, 4)) {
            return $redir;
        }

        $request->validate(['catatan' => 'nullable|string|max:1000']);

        $m->catatan_teknisi = $request->input('catatan');
        $this->catat($m, 'COMPWORK', 'selesai');

        return redirect()->route('tugas.index')->with('sukses', "Tugas {$m->wonum} selesai. Kerja bagus!");
    }

    /** Tampilkan foto (disimpan privat, jadi lewat route ber-login). */
    public function foto(PekerjaanFoto $foto)
    {
        Monitoring::untukUser(Auth::user())->findOrFail($foto->monitoring_id);

        abort_unless(Storage::exists($foto->path), 404);

        return Storage::response($foto->path);
    }
}
