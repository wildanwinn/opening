<?php

namespace App\Http\Controllers;

use App\Models\LaporanTeknisi;
use App\Models\Monitoring;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

/**
 * Validasi laporan teknisi. HD memeriksa order yang diambilnya sendiri dari Loker; admin boleh semua.
 * Setuju = order Selesai (COMPWORK). Tolak = kembali ke Pre teknisi dengan catatan.
 */
class ValidasiController extends Controller
{
    public function index()
    {
        $rows = Monitoring::query()
            ->where('tahap', 'validasi')->whereNotNull('kendala_dinyatakan_pada')
            ->when(! Auth::user()->isAdmin(), fn ($q) => $q->where('diambil_oleh', Auth::id()))
            ->orderBy('statusdate')->orderBy('id')   // yang paling lama menunggu di atas
            ->paginate(25);

        return view('validasi.index', compact('rows'));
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
