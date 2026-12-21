<?php

namespace App\Http\Controllers;

use App\Models\Monitoring;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Dashboard Harian: papan status teknisi + log aktivitas langsung.
 * Halaman memanggil data() berulang (polling) supaya tampil seperti realtime.
 */
class DashboardHarianController extends Controller
{
    public function index()
    {
        return view('dashboard_harian');
    }

    public function data(Request $request)
    {
        $user = Auth::user();

        // Order terbaru yang sudah punya teknisi dan tanggal status
        $orders = Monitoring::untukUser($user)
            ->whereNotNull('statusdate')
            ->whereNotNull('chief_name')
            ->orderByDesc('statusdate')
            ->limit(500)
            ->get(['id', 'wonum', 'sto', 'odp_name', 'chief_code', 'chief_name', 'status', 'statusdate']);

        $daftar = User::where('role', 'teknisi')->with('sto');
        if ($user->isTeknisi()) {
            $user->sto_id ? $daftar->where('sto_id', $user->sto_id) : $daftar->where('id', $user->id);
        }
        $daftar = $daftar->orderBy('nama')->get();

        $kolom = ['IDLE' => [], 'STARTWORK' => [], 'CONTWORK' => [], 'COMPWORK' => []];

        foreach ($daftar as $t) {
            $kode = strtolower(trim((string) $t->kode_teknisi));
            $nama = strtolower(trim((string) $t->nama));

            $terakhir = $orders->first(function ($o) use ($kode, $nama) {
                if ($kode !== '' && strtolower(trim((string) $o->chief_code)) === $kode) {
                    return true;
                }
                return strtolower(trim((string) $o->chief_name)) === $nama;
            });

            $status = 'IDLE';
            if ($terakhir) {
                if (in_array($terakhir->status, ['STARTWORK', 'CONTWORK'], true)) {
                    $status = $terakhir->status;
                } elseif ($terakhir->status === 'COMPWORK' && $terakhir->statusdate->isToday()) {
                    $status = 'COMPWORK';
                }
            }

            $kolom[$status][] = [
                'id'     => $t->id,
                'nama'   => $t->nama,
                'sto'    => $t->sto?->kode_sto,
                'wonum'  => $terakhir?->wonum,
                'status' => $status,
                'ts'     => $terakhir?->statusdate?->timestamp,
            ];
        }

        $log = $orders->take(20)->map(fn ($o) => [
            'key'    => $o->id . '-' . $o->status . '-' . $o->statusdate->timestamp,
            'nama'   => $o->chief_name,
            'status' => $o->status,
            'wonum'  => $o->wonum,
            'sto'    => $o->sto,
            'odp'    => $o->odp_name,
            'ts'     => $o->statusdate->timestamp,
        ])->values();

        // Rekap pickup & responsivitas HD hari ini (disembunyikan untuk teknisi/oc3).
        $hdRekap = [];
        $hdRingkas = ['top_hd' => null, 'top_pickup' => 0, 'total_pickup' => 0, 'rata_pickup_detik' => null];

        if (! $user->isTeknisi() && ! $user->isOc3()) {
            $pickupHariIni = Monitoring::query()
                ->whereNotNull('diambil_oleh')
                ->whereDate('diambil_pada', today())
                ->selectRaw('diambil_oleh, COUNT(*) as total_pickup, AVG(respon_pickup_detik) as avg_pickup')
                ->groupBy('diambil_oleh')
                ->get()
                ->keyBy('diambil_oleh');

            $kirimHariIni = Monitoring::query()
                ->whereNotNull('diambil_oleh')
                ->whereDate('dikirim_pada', today())
                ->selectRaw('diambil_oleh, COUNT(*) as total_kirim, AVG(respon_kirim_detik) as avg_kirim')
                ->groupBy('diambil_oleh')
                ->get()
                ->keyBy('diambil_oleh');

            $userIds = $pickupHariIni->keys()->merge($kirimHariIni->keys())->unique()->values();
            $hdUsers = User::where('role', 'hd')
                ->when($userIds->isNotEmpty(), fn ($q) => $q->orWhereIn('id', $userIds))
                ->orderBy('nama')
                ->get(['id', 'nama', 'role']);

            $hdRekap = $hdUsers->map(function ($hd) use ($pickupHariIni, $kirimHariIni) {
                $p = $pickupHariIni->get($hd->id);
                $k = $kirimHariIni->get($hd->id);

                return [
                    'id'                => $hd->id,
                    'nama'              => $hd->nama,
                    'pickup_hari_ini'   => (int) ($p->total_pickup ?? 0),
                    'kirim_hari_ini'    => (int) ($k->total_kirim ?? 0),
                    'rata_pickup_detik' => $p && $p->avg_pickup !== null ? (int) round((float) $p->avg_pickup) : null,
                    'rata_kirim_detik'  => $k && $k->avg_kirim !== null ? (int) round((float) $k->avg_kirim) : null,
                ];
            })->sort(function ($a, $b) {
                if ($a['pickup_hari_ini'] !== $b['pickup_hari_ini']) {
                    return $b['pickup_hari_ini'] <=> $a['pickup_hari_ini'];
                }
                $ra = $a['rata_pickup_detik'] ?? PHP_INT_MAX;
                $rb = $b['rata_pickup_detik'] ?? PHP_INT_MAX;
                if ($ra !== $rb) {
                    return $ra <=> $rb;
                }

                return strcmp($a['nama'], $b['nama']);
            })->values()->all();

            $rataSemua = Monitoring::query()
                ->whereNotNull('diambil_oleh')
                ->whereDate('diambil_pada', today())
                ->whereNotNull('respon_pickup_detik')
                ->avg('respon_pickup_detik');

            $top = $hdRekap[0] ?? null;
            $hdRingkas = [
                'top_hd'            => ($top && $top['pickup_hari_ini'] > 0) ? $top['nama'] : null,
                'top_pickup'        => $top['pickup_hari_ini'] ?? 0,
                'total_pickup'      => array_sum(array_column($hdRekap, 'pickup_hari_ini')),
                'rata_pickup_detik' => $rataSemua !== null ? (int) round((float) $rataSemua) : null,
            ];
        }

        return response()->json([
            'now'        => now()->timestamp,
            'kolom'      => $kolom,
            'log'        => $log,
            'hd_rekap'   => $hdRekap,
            'hd_ringkas' => $hdRingkas,
            'ringkas'    => [
                'teknisi' => $daftar->count(),
                'bekerja' => count($kolom['STARTWORK']) + count($kolom['CONTWORK']),
                'idle'    => count($kolom['IDLE']),
                'selesai' => Monitoring::untukUser($user)->where('status', 'COMPWORK')
                                ->whereDate('statusdate', today())->count(),
            ],
        ]);
    }
}