@extends('layouts.app')
@section('judul', 'Validasi')

@push('skrip')
<style>
    .tabel-data { width: 100%; border-collapse: collapse; }
    .tabel-data th { text-align: left; font-size: .72rem; text-transform: uppercase; letter-spacing: .5px; color: var(--teks-mute); font-weight: 600; padding: .8rem 1rem; border-bottom: 1px solid var(--border); }
    .tabel-data td { padding: .8rem 1rem; border-bottom: 1px solid var(--border-soft); font-size: .88rem; color: var(--teks) !important; vertical-align: middle; }
    .tabel-data tr:hover td { background: var(--bg-hover) !important; }
    .form-control { background-color: var(--bg-card) !important; border-color: var(--border) !important; color: var(--teks) !important; }
    .tab-validasi a { padding: .45rem 1rem; border-radius: 20px; font-size: .84rem; font-weight: 600; text-decoration: none; color: var(--teks-mute); border: 1px solid var(--border); display: inline-flex; align-items: center; gap: .4rem; }
    .tab-validasi a.aktif { background: var(--primary); color: #fff; border-color: var(--primary); }
    .tab-validasi a:hover:not(.aktif) { color: var(--teks); border-color: var(--primary); }
    .notif-val[hidden] { display: none; }
</style>
@endpush

@section('konten')
@php
    $isAdmin = auth()->user()->isAdmin();
@endphp
<div class="container-fluid px-0">
    <div class="p-4 rounded-4 shadow-sm" style="background: var(--bg-card); border: 1px solid var(--border);">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-3">
            <h5 class="mb-0 fw-bold" style="color: var(--teks);">Antrean Validasi</h5>
            <div class="tab-validasi d-flex flex-wrap gap-2">
                <a href="{{ route('validasi.index', ['tab' => 'saya']) }}" class="{{ $tab === 'saya' ? 'aktif' : '' }}">
                    Siap Divalidasi (<span id="cntSaya">{{ $hitung['saya'] }}</span>)
                </a>
                <a href="{{ route('validasi.index', ['tab' => 'belum_hd']) }}" class="{{ $tab === 'belum_hd' ? 'aktif' : '' }}">
                    Belum Ada HD (<span id="cntBelumHd">{{ $hitung['belum_hd'] }}</span>)
                </a>
                <a href="{{ route('validasi.index', ['tab' => 'menunggu_kendala']) }}" class="{{ $tab === 'menunggu_kendala' ? 'aktif' : '' }}">
                    Menunggu Teknisi (<span id="cntMenunggu">{{ $hitung['menunggu_kendala'] }}</span>)
                </a>
            </div>
        </div>

        <div id="notifValidasi" class="alert alert-info py-2 d-flex flex-wrap justify-content-between align-items-center gap-2 notif-val" role="status" aria-live="polite" hidden>
            <span id="notifValidasiTeks">Ada laporan validasi baru masuk.</span>
            <a href="{{ route('validasi.index', ['tab' => $tab, 'cari' => request('cari')]) }}" class="btn btn-sm btn-primary">Muat ulang</a>
        </div>

        @if(! $isAdmin && $tab === 'saya' && $hitung['belum_hd'] > 0)
            <div class="alert alert-warning py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span>Ada <strong>{{ $hitung['belum_hd'] }}</strong> laporan teknisi menunggu validasi yang belum punya HD (dikirim Admin atau dari data awal).</span>
                <a href="{{ route('validasi.index', ['tab' => 'belum_hd']) }}" class="btn btn-sm btn-dark">Lihat &amp; Ambil</a>
            </div>
        @endif

        @if($tab === 'menunggu_kendala')
            <div class="alert alert-secondary py-2 small">
                Order di tab ini sudah dikirim teknisi dari tahap Pre, tetapi teknisi belum menjawab pertanyaan <strong>Ada kendala?</strong> sehingga belum bisa divalidasi.
            </div>
        @endif

        <form method="GET" class="row g-2 mb-3">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <div class="col-12 col-md-5">
                <input type="text" name="cari" value="{{ request('cari') }}" class="form-control form-control-sm" placeholder="Cari WONUM / SC / pelanggan / ODP / teknisi">
            </div>
            <div class="col-auto">
                <button class="btn btn-danger btn-sm px-3"><i class="bi bi-search"></i> Cari</button>
                @if(request()->filled('cari'))
                    <a href="{{ route('validasi.index', ['tab' => $tab]) }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                @endif
            </div>
        </form>

        <div class="table-responsive">
            <table class="tabel-data">
                <thead>
                    <tr>
                        <th>WONUM</th>
                        <th>STO</th>
                        <th>ODP</th>
                        <th>Pelanggan</th>
                        <th>Teknisi</th>
                        <th>HD</th>
                        <th>Dikirim</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($rows as $r)
                    <tr>
                        <td style="font-family:monospace;">{{ $r->wonum }}</td>
                        <td>{{ $r->sto ?? '-' }}</td>
                        <td>
                            {{ $r->odp_name ?? '-' }}
                            @if($r->kendala_jenis)
                                <span class="badge text-bg-warning ms-1">{{ $r->kendala_jenis }}</span>
                            @elseif($tab === 'menunggu_kendala')
                                <span class="badge text-bg-secondary ms-1">Belum jawab kendala</span>
                            @endif
                        </td>
                        <td>{{ $r->customer_name ?? '-' }}</td>
                        <td>{{ $r->chief_name ? strtoupper($r->chief_name) : '-' }}</td>
                        <td>{{ $r->pengambil?->nama ?? 'Belum ada' }}</td>
                        <td>{{ ($r->kendala_dinyatakan_pada ?? $r->statusdate)?->timezone('Asia/Jakarta')->format('d/m H:i') ?? '-' }}</td>
                        <td class="text-end" style="white-space: nowrap;">
                            @if($tab === 'belum_hd' && ! $isAdmin)
                                <form method="POST" action="{{ route('validasi.ambil', $r) }}" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-danger btn-sm">Ambil &amp; Periksa</button>
                                </form>
                            @elseif($tab === 'menunggu_kendala')
                                <span class="small" style="color: var(--teks-mute);">Menunggu teknisi</span>
                            @else
                                <a href="{{ route('validasi.show', $r) }}" class="btn btn-danger btn-sm">Periksa</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center py-4" style="color: var(--teks-mute);">
                            @if($tab === 'belum_hd')
                                Tidak ada laporan validasi yang belum punya HD.
                            @elseif($tab === 'menunggu_kendala')
                                Tidak ada order yang sedang menunggu pernyataan kendala teknisi.
                            @else
                                Tidak ada laporan yang menunggu validasi Anda.
                            @endif
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $rows->links() }}</div>
    </div>
</div>
<script>
(function () {
    var url = @json(route('validasi.data'));
    var awal = @json($hitung);
    var notif = document.getElementById('notifValidasi');
    var notifTeks = document.getElementById('notifValidasiTeks');
    var sedang = false, stop = false;

    function cek() {
        if (stop || sedang || document.hidden) return;
        sedang = true;
        fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin', cache: 'no-store' })
            .then(function (r) {
                if (r.status === 401 || r.status === 403 || r.status === 419) { stop = true; return null; }
                return r.ok ? r.json() : null;
            })
            .then(function (d) {
                if (!d) return;
                document.getElementById('cntSaya').textContent = d.saya;
                document.getElementById('cntBelumHd').textContent = d.belum_hd;
                document.getElementById('cntMenunggu').textContent = d.menunggu_kendala;
                if (d.saya > awal.saya || d.belum_hd > awal.belum_hd || d.menunggu_kendala > awal.menunggu_kendala) {
                    notifTeks.textContent = 'Ada pembaruan antrean validasi (Siap: ' + d.saya + ', Belum Ada HD: ' + d.belum_hd + ').';
                    notif.hidden = false;
                }
            })
            .catch(function () {})
            .finally(function () { sedang = false; });
    }
    setInterval(cek, 10000);
})();
</script>
@endsection
