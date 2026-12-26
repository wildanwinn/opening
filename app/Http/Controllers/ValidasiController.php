<?php

namespace App\Http\Controllers;

use App\Models\LaporanTeknisi;
use App\Models\Monitoring;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

/**
 * Validasi laporan teknisi.
 * - Tab "saya": order siap validasi milik HD ini (Admin melihat semua).
 * - Tab "belum_hd": order siap validasi yang belum punya HD (diambil_oleh NULL, mis. dikirim Admin / dari Excel).
 *   HD bisa klik "Ambil & Periksa" untuk menguncinya secara atomik ke dirinya.
 * - Tab "menunggu_kendala": order sudah dikirim dari Pre tapi teknisi belum menjawab "Ada kendala?".
 */
class ValidasiController extends Controller
{
    private function hitungAntrean($user): array
    {
        $dasar = Monitoring::query()->where('tahap', 'validasi');

        $siapSaya = (clone $dasar)
            ->whereNotNull('kendala_dinyatakan_pada')
            ->when(! $user->isAdmin(), fn ($q) => $q->where('diambil_oleh', $user->id))
            ->count();

        $belumHd = (clone $dasar)
            ->whereNotNull('kendala_dinyatakan_pada')
            ->whereNull('diambil_oleh')
            ->count();

        $menungguKendala = (clone $dasar)
            ->whereNull('kendala_dinyatakan_pada')
            ->when(! $user->isAdmin(), fn ($q) => $q->where(fn ($w) => $w
                ->where('diambil_oleh', $user->id)
                ->orWhereNull('diambil_oleh')))
            ->count();

        return [
            'saya'             => $siapSaya,
            'belum_hd'         => $belumHd,
            'menunggu_kendala' => $menungguKendala,
            'total_antrean'    => $user->isAdmin() ? $siapSaya : ($siapSaya + $belumHd),
        ];
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        $tab  = in_array($request->input('tab'), ['saya', 'belum_hd', 'menunggu_kendala'], true)
            ? $request->input('tab')
            : 'saya';

        $q = Monitoring::query()->with('pengambil')->where('tahap', 'validasi');

        if ($tab === 'belum_hd') {
            $q->whereNotNull('kendala_dinyatakan_pada')->whereNull('diambil_oleh');
        } elseif ($tab === 'menunggu_kendala') {
            $q->whereNull('kendala_dinyatakan_pada')
              ->when(! $user->isAdmin(), fn ($w) => $w->where(fn ($x) => $x
                  ->where('diambil_oleh', $user->id)
                  ->orWhereNull('diambil_oleh')));
        } else {
            $q->whereNotNull('kendala_dinyatakan_pada')
              ->when(! $user->isAdmin(), fn ($w) => $w->where('diambil_oleh', $user->id));
        }

        if (filled($cari = trim((string) $request->input('cari')))) {
            $q->where(fn ($w) => $w->where('wonum', 'like', "%{$cari}%")
                ->orWhere('scorderno', 'like', "%{$cari}%")
                ->orWhere('customer_name', 'like', "%{$cari}%")
                ->orWhere('odp_name', 'like', "%{$cari}%")
                ->orWhere('chief_name', 'like', "%{$cari}%"));
        }

        $rows = $q->orderByRaw('COALESCE(kendala_dinyatakan_pada, statusdate) ASC')
            ->orderBy('id')
            ->paginate(25)
            ->withQueryString();

        $hitung = $this->hitungAntrean($user);

        return view('validasi.index', compact('rows', 'tab', 'hitung'));
    }

    /** Endpoint ringan untuk polling jumlah antrean validasi. */
    public function data()
    {
        return response()
            ->json($this->hitungAntrean(Auth::user()))
            ->header('Cache-Control', 'no-store');
    }

    /** HD mengambil order siap validasi yang belum punya pengambil (atomik, terkunci ke HD itu). */
    public function ambil(Monitoring $monitoring)
    {
        $user = Auth::user();
        if ($user->isAdmin()) {
            return redirect()->route('validasi.show', $monitoring);
        }

        $sekarang    = now();
        $patokan     = $monitoring->waktuOrderMasuk();
        $responDetik = $patokan ? max(0, (int) round($patokan->diffInSeconds($sekarang, false))) : null;

        $berhasil = Monitoring::whereKey($monitoring->getKey())
            ->where('tahap', 'validasi')
            ->whereNotNull('kendala_dinyatakan_pada')
            ->whereNull('diambil_oleh')
            ->update([
                'diambil_oleh'        => $user->id,
                'diambil_pada'        => $sekarang,
                'respon_pickup_detik' => $monitoring->respon_pickup_detik ?? $responDetik,
            ]);

        if (! $berhasil) {
            return redirect()->route('validasi.index', ['tab' => 'belum_hd'])
                ->with('error', "Order {$monitoring->wonum} sudah diambil HD lain atau statusnya sudah berubah.");
        }

        return redirect()->route('validasi.show', $monitoring)
            ->with('sukses', "Order {$monitoring->wonum} diambil untuk validasi Anda.");
    }

    public function show(Monitoring $monitoring)
    {
        $this->pastikanBerhak($monitoring);
        if ($monitoring->tahap !== 'validasi' || ! $monitoring->sudahMenyatakanKendala()) {
            return redirect()->route('validasi.index')->with('error', "Order {$monitoring->wonum} tidak sedang menunggu validasi.");
        }

        return view('validasi.show', [
            'm'        => $monitoring,
            'laporan'  => $monitoring->laporan,
            'material' => $monitoring->pekerjaanMaterials()->with('material')->get(),
            'eviden'   => $monitoring->fotos()->where('jenis', 'eviden')->get()->keyBy('slot'),
        ]);
    }

    public function setujui(Monitoring $monitoring)
    {
        // Ada kendala: BATAL menutup order; kendala lain dicatat sebagai KENDALA lalu menunggu verifikasi Corlap.
        $status = match ($monitoring->kendala_jenis) {
            null    => 'COMPWORK',
            'BATAL' => 'CANCLWORK',
            default => 'KENDALA',
        };

        $perubahan = [
            'tahap'            => 'selesai',
            'status'           => $status,
            'catatan_validasi' => null,
        ];

        if ($status === 'KENDALA') {
            $perubahan += [
                'corlap_status'      => 'menunggu',
                'corlap_catatan'     => null,
                'corlap_oleh'        => null,
                'corlap_pada'        => null,
                'diteruskan_ke_tsel' => false,
            ];
        }

        $pesan = match ($status) {
            'COMPWORK'  => "Order {$monitoring->wonum} disetujui dan selesai.",
            'CANCLWORK' => "Order {$monitoring->wonum} dicatat sebagai {$monitoring->kendala_jenis}.",
            default     => "Order {$monitoring->wonum} dicatat sebagai {$monitoring->kendala_jenis} dan dikirim ke Corlap untuk verifikasi.",
        };

        return $this->putuskan($monitoring, $perubahan, $pesan);
    }

    public function tolak(Request $request, Monitoring $monitoring)
    {
        $data = $request->validate(
            ['catatan_validasi' => 'required|string|max:1000'],
            ['catatan_validasi.required' => 'Tulis alasan penolakan supaya teknisi tahu yang harus diperbaiki.'],
        );

        return $this->putuskan($monitoring, [
            'tahap' => 'pre', 'status' => 'CONTWORK', 'catatan_validasi' => $data['catatan_validasi'],
            'kendala_jenis' => null, 'kendala_catatan' => null, 'kendala_dinyatakan_pada' => null,
            'corlap_status' => null, 'corlap_catatan' => null, 'corlap_oleh' => null, 'corlap_pada' => null,
            'diteruskan_ke_tsel' => false,
        ], "Order {$monitoring->wonum} dikembalikan ke teknisi.");
    }

    /** Atomik: hanya order yang masih menunggu validasi yang bisa diputuskan, jadi tidak bisa dobel. */
    private function putuskan(Monitoring $monitoring, array $perubahan, string $pesan)
    {
        $this->pastikanBerhak($monitoring);

        if (! Schema::hasColumn('monitorings', 'divalidasi_oleh')) {
            return back()->with('error', 'Keputusan belum bisa disimpan: migrasi database untuk Validasi belum dijalankan.');
        }

        $berhasil = Monitoring::whereKey($monitoring->getKey())->where('tahap', 'validasi')->whereNotNull('kendala_dinyatakan_pada')->update($perubahan + [
            'statusdate' => now(), 'divalidasi_oleh' => Auth::id(), 'divalidasi_pada' => now(),
        ]);

        return redirect()->route('validasi.index')->with(
            $berhasil ? 'sukses' : 'error',
            $berhasil ? $pesan : "Order {$monitoring->wonum} sudah diputuskan sebelumnya.",
        );
    }

    private function pastikanBerhak(Monitoring $monitoring): void
    {
        abort_unless($monitoring->bisaDivalidasi(Auth::user()), 403, 'Order ini bukan tanggung jawab Anda.');
    }
}
