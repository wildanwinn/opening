<?php

namespace App\Http\Controllers;

use App\Models\Monitoring;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

/**
 * Verifikasi kendala oleh Corlap.
 * Order berstatus KENDALA (yang sudah disetujui HD) diperiksa Corlap:
 * - Valid kendala -> diteruskan ke TSEL (diteruskan_ke_tsel = true).
 * - Bukan kendala -> dikembalikan ke tahap Pre teknisi dengan catatan.
 */
class CorlapController extends Controller
{
    public function index(Request $request)
    {
        $tab = in_array($request->input('tab'), ['menunggu', 'tsel', 'ditolak'], true)
            ? $request->input('tab')
            : 'menunggu';

        $q = Monitoring::query()->with(['pengambil', 'corlapVerifikator']);

        if ($tab === 'tsel') {
            $q->where('diteruskan_ke_tsel', true)->orderByDesc('corlap_pada');
        } elseif ($tab === 'ditolak') {
            $q->where('corlap_status', 'ditolak')->orderByDesc('corlap_pada');
        } else {
            $q->where('status', 'KENDALA')
              ->where(fn ($w) => $w->whereNull('corlap_status')->orWhere('corlap_status', 'menunggu'))
              ->orderBy('statusdate')->orderBy('id');
        }

        if (filled($cari = trim((string) $request->input('cari')))) {
            $q->where(fn ($w) => $w->where('wonum', 'like', "%{$cari}%")
                ->orWhere('customer_name', 'like', "%{$cari}%")
                ->orWhere('odp_name', 'like', "%{$cari}%")
                ->orWhere('kendala_jenis', 'like', "%{$cari}%"));
        }

        $rows = $q->paginate(25)->withQueryString();

        $jumlahMenunggu = Monitoring::where('status', 'KENDALA')
            ->where(fn ($w) => $w->whereNull('corlap_status')->orWhere('corlap_status', 'menunggu'))
            ->count();
        $jumlahTsel = Monitoring::where('diteruskan_ke_tsel', true)->count();
        $jumlahDitolak = Monitoring::where('corlap_status', 'ditolak')->count();

        return view('corlap.index', compact('rows', 'tab', 'jumlahMenunggu', 'jumlahTsel', 'jumlahDitolak'));
    }

    public function show(Monitoring $monitoring)
    {
        abort_unless($monitoring->bisaDiverifikasiCorlap(Auth::user()), 403, 'Order ini bukan order kendala.');

        $monitoring->load(['pengambil', 'corlapVerifikator', 'laporan']);

        return view('corlap.show', [
            'm'        => $monitoring,
            'laporan'  => $monitoring->laporan,
            'material' => $monitoring->pekerjaanMaterials()->with('material')->get(),
            'eviden'   => $monitoring->fotos()->where('jenis', 'eviden')->get()->keyBy('slot'),
        ]);
    }

    /** Corlap menyatakan kendala valid -> teruskan ke TSEL. */
    public function verifikasi(Request $request, Monitoring $monitoring)
    {
        $data = $request->validate([
            'corlap_catatan' => 'nullable|string|max:1000',
        ]);

        return $this->putuskan($monitoring, [
            'corlap_status'      => 'terverifikasi',
            'corlap_catatan'     => filled($data['corlap_catatan'] ?? null) ? trim($data['corlap_catatan']) : null,
            'diteruskan_ke_tsel' => true,
        ], "Kendala order {$monitoring->wonum} terverifikasi dan diteruskan ke TSEL.");
    }

    /** Corlap menyatakan bukan kendala -> kembalikan ke tahap Pre teknisi. */
    public function tolak(Request $request, Monitoring $monitoring)
    {
        $data = $request->validate(
            ['corlap_catatan' => 'required|string|max:1000'],
            ['corlap_catatan.required' => 'Tulis alasan penolakan kendala supaya teknisi tahu tindak lanjutnya.'],
        );

        return $this->putuskan($monitoring, [
            'corlap_status'           => 'ditolak',
            'corlap_catatan'          => trim($data['corlap_catatan']),
            'diteruskan_ke_tsel'      => false,
            'tahap'                   => 'pre',
            'status'                  => 'CONTWORK',
            'catatan_validasi'        => 'Corlap: ' . trim($data['corlap_catatan']),
            'kendala_jenis'           => null,
            'kendala_catatan'         => null,
            'kendala_dinyatakan_pada' => null,
        ], "Kendala order {$monitoring->wonum} ditolak dan dikembalikan ke teknisi.");
    }

    /** Atomik: hanya order kendala yang menunggu verifikasi yang bisa diputuskan. */
    private function putuskan(Monitoring $monitoring, array $perubahan, string $pesan)
    {
        abort_unless($monitoring->bisaDiverifikasiCorlap(Auth::user()), 403, 'Order ini bukan order kendala.');

        if (! Schema::hasColumn('monitorings', 'corlap_status')) {
            return back()->with('error', 'Keputusan belum bisa disimpan: migrasi database untuk Corlap belum dijalankan.');
        }

        $berhasil = Monitoring::whereKey($monitoring->getKey())
            ->where('status', 'KENDALA')
            ->where(fn ($w) => $w->whereNull('corlap_status')->orWhere('corlap_status', 'menunggu'))
            ->update($perubahan + [
                'corlap_oleh' => Auth::id(),
                'corlap_pada' => now(),
                'statusdate'  => now(),
            ]);

        return redirect()->route('corlap.index')->with(
            $berhasil ? 'sukses' : 'error',
            $berhasil ? $pesan : "Order {$monitoring->wonum} sudah diverifikasi sebelumnya.",
        );
    }
}
