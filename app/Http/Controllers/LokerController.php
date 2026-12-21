<?php

namespace App\Http\Controllers;

use App\Models\Monitoring;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Loker Helpdesk: HD mengambil order yang masih berjalan. Setelah diambil, order terkunci ke HD itu
 * (tidak bisa diambil HD lain dan tidak terlihat oleh TSEL). Tab "Tugas Saya" = order yang diambil HD ini.
 */
class LokerController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->input('tab') === 'saya' ? 'saya' : 'loker';

        $q = Monitoring::query()->with(['odp', 'bima'])->aktif();
        $tab === 'saya' ? $q->where('diambil_oleh', Auth::id()) : $q->whereNull('diambil_oleh');

        if (filled($cari = trim((string) $request->input('cari')))) {
            $q->where(fn ($w) => $w->where('wonum', 'like', "%{$cari}%")
                ->orWhere('customer_name', 'like', "%{$cari}%")
                ->orWhere('odp_name', 'like', "%{$cari}%")
                ->orWhere('scorderno', 'like', "%{$cari}%"));
        }

        $rows = $q->orderByDesc('datecreated')->orderByDesc('id')->paginate(25)->withQueryString();

        $jumlahLoker = Monitoring::aktif()->whereNull('diambil_oleh')->count();
        $jumlahSaya = Monitoring::aktif()->where('diambil_oleh', Auth::id())->count();
        $daftarTeknisi = $tab === 'saya'
            ? User::where('role', 'teknisi')->with('sto')->orderBy('nama')->get()
            : collect();

        return view('loker.index', compact('rows', 'tab', 'jumlahLoker', 'jumlahSaya', 'daftarTeknisi'));
    }

    /** Ambil order: atomik, sekaligus mencatat waktu respons dari order masuk ke pickup. */
    public function ambil(Monitoring $monitoring)
    {
        $sekarang = now();
        $patokan = $monitoring->waktuOrderMasuk();
        $responDetik = $patokan ? max(0, (int) round($patokan->diffInSeconds($sekarang, false))) : null;

        $berhasil = Monitoring::whereKey($monitoring->getKey())->whereNull('diambil_oleh')
            ->update([
                'diambil_oleh'        => Auth::id(),
                'diambil_pada'        => $sekarang,
                'respon_pickup_detik' => $responDetik,
            ]);

        if (! $berhasil) {
            return back()->with('error', "Order {$monitoring->wonum} sudah diambil HD lain.");
        }

        $infoRespon = $responDetik !== null ? ' (respon: ' . Monitoring::formatDetik($responDetik) . ')' : '';

        return back()->with('sukses', "Order {$monitoring->wonum} diambil{$infoRespon}. Kirim ke teknisi lewat tab Tugas Saya.");
    }
}
