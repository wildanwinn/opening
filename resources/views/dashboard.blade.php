@extends('layouts.app')
@section('judul', 'Dashboard')

@push('skrip')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<style>
    .panel-gelap { height: 100%; }
    .panel-gelap .kepala {
        padding: 1rem 1.25rem; font-weight: 700; font-size: .92rem; color: var(--teks);
        display: flex; justify-content: space-between; align-items: center;
    }
    .panel-gelap .kepala .sub { font-size: .75rem; color: var(--teks-mute); font-weight: 500; }
    .kartu-gelap[role="button"] { cursor: pointer; }
</style>
@endpush

@section('konten')
<div class="dashboard-page">

@php
    $wib = now('Asia/Jakarta');
    $sapa = $wib->hour < 11 ? 'Selamat pagi' : ($wib->hour < 15 ? 'Selamat siang' : ($wib->hour < 18 ? 'Selamat sore' : 'Selamat malam'));
    $periodeAktif = request('periode', 'semua');
    $daftarPeriode = ['semua' => 'Semua data', 'hariini' => 'Hari ini', '7hari' => '7 hari', '30hari' => '30 hari', 'bulanini' => 'Bulan ini'];
    $namaDepan = \Illuminate\Support\Str::title(\Illuminate\Support\Str::words(auth()->user()->nama, 1, ''));
@endphp
<div class="banner-sapa">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
        <div class="d-flex align-items-center gap-3">
            <div class="flex-shrink-0 d-none d-sm-block" style="margin-bottom:-.4rem;">@include('partials.maskot-kucing', ['ukuran' => 76, 'kelas' => 'pelan'])</div>
            <div>
            <h2 class="sapa">{{ $sapa }}, {{ $namaDepan }}</h2>
            <p class="ringkas">Ringkasan operasional &mdash; {{ strtolower($daftarPeriode[$periodeAktif] ?? 'semua data') }}{{ ($periodeAktif === '7hari' || $periodeAktif === '30hari') ? ' terakhir' : '' }}.</p>
            </div>
        </div>
        <div class="chip-tanggal">
            <i class="bi bi-calendar3"></i>
            {{ $wib->locale('id')->translatedFormat('l, d F Y') }}
            <span>&middot;</span> {{ $wib->format('H:i') }} WIB
        </div>
    </div>
    <div class="chip-periode">
        @foreach($daftarPeriode as $kode => $label)
            <a href="{{ route('dashboard', ['periode' => $kode]) }}" class="{{ $periodeAktif === $kode ? 'aktif' : '' }}">{{ $label }}</a>
        @endforeach
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3">
        <div class="kartu-gelap" role="button" tabindex="0" onclick="showModal('modalTeknisi')" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();showModal('modalTeknisi')}">
            <div class="kpi-ikon warna-netral"><i class="bi bi-people-fill"></i></div>
            <div class="angka">{{ $totalTeknisi }}</div>
            <div class="label">Total Teknisi</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="kartu-gelap" role="button" tabindex="0" onclick="showModal('modalTeknisiHariIni')" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();showModal('modalTeknisiHariIni')}">
            <div class="kpi-ikon warna-baik"><i class="bi bi-check-circle-fill"></i></div>
            <div class="angka">{{ $teknisiHariIni }}</div>
            <div class="label">Teknisi Hari Ini</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="kartu-gelap" role="button" tabindex="0" onclick="showModal('modalTeknisiTerorder')" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();showModal('modalTeknisiTerorder')}">
            <div class="kpi-ikon warna-info"><i class="bi bi-clipboard-check-fill"></i></div>
            <div class="angka">{{ $teknisiTerorder }}</div>
            <div class="label">Teknisi Terorder</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="kartu-gelap" role="button" tabindex="0" onclick="showModal('modalTeknisiIdle')" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();showModal('modalTeknisiIdle')}">
            <div class="kpi-ikon warna-amber"><i class="bi bi-clock-fill"></i></div>
            <div class="angka">{{ $teknisiIdle }}</div>
            <div class="label">Teknisi Idle</div>
        </div>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-6 col-lg-4">
        <div class="kartu-gelap kartu-utama" role="button" tabindex="0" onclick="showModal('modalTotalOrder')" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();showModal('modalTotalOrder')}">
            <div class="kpi-ikon warna-netral"><i class="bi bi-file-earmark-text-fill"></i></div>
            <div class="angka">{{ $totalOrder }}</div>
            <div class="label">Total Order</div>
        </div>
    </div>
    <div class="col-6 col-lg-4">
        <div class="kartu-gelap kartu-utama" role="button" tabindex="0" onclick="showModal('modalOV')" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();showModal('modalOV')}">
            <div class="kpi-ikon warna-merah"><i class="bi bi-x-circle-fill"></i></div>
            <div class="angka">{{ $ov }}</div>
            <div class="label">OV</div>
            <div class="sub-angka">{{ $totalOrder ? round($ov / $totalOrder * 100) : 0 }}% dari total order</div>
        </div>
    </div>
    <div class="col-12 col-lg-4">
        <div class="kartu-gelap kartu-utama" role="button" tabindex="0" onclick="showModal('modalComply')" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();showModal('modalComply')}">
            <div class="kpi-ikon warna-baik"><i class="bi bi-check-circle-fill"></i></div>
            <div class="angka">{{ $comply }}</div>
            <div class="label">Comply</div>
            <div class="sub-angka">{{ $totalOrder ? round($comply / $totalOrder * 100) : 0 }}% dari total order</div>
        </div>
    </div>
</div>

@php
    $dasar = max($totalOrder, 1);
    $alur = [
        ['modalUnassigned', 'Unassigned', 'bi-person-dash-fill',  $unassigned, 'netral'],
        ['modalAssigned',   'Assigned',   'bi-person-check-fill', $assigned,   'info'],
        ['modalProgress',   'Progress',   'bi-arrow-repeat',      $progress,   'amber'],
        ['modalDone',       'Done',       'bi-check2-circle',     $done,       'baik'],
    ];
@endphp
<div class="panel-gelap mb-4" style="height:auto;">
    <div class="kepala">Alur Penugasan <span class="sub">dari {{ $totalOrder }} order</span></div>
    <div class="p-3">
        <div class="row g-3">
            @foreach($alur as [$modal, $nama, $ikon, $jumlah, $tone])
                <div class="col-6 col-lg-3">
                    <div class="item-alur tone-{{ $tone }}" onclick="showModal('{{ $modal }}')">
                        <div class="d-flex justify-content-between align-items-baseline">
                            <span class="nama"><i class="bi {{ $ikon }}"></i>{{ $nama }}</span>
                            <span class="angka-kecil">{{ $jumlah }}</span>
                        </div>
                        <div class="bar"><span style="width: {{ round($jumlah / $dasar * 100) }}%"></span></div>
                        <small>{{ round($jumlah / $dasar * 100) }}% dari total</small>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="panel-gelap">
            <div class="kepala">TTR Performance <span class="sub">{{ $ttrLabel ?? '30 hari terakhir' }}</span></div>
            <div class="p-3">
                @if($ttrHarian->isEmpty())
                    <div class="text-center py-5" style="color: var(--teks-mute);">
                        Tidak ada order dalam 30 hari terakhir.
                    </div>
                @else
                    <canvas id="grafikTtr" height="230"></canvas>
                @endif
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="panel-gelap">
            <div class="kepala">Rekap per Service Area <span class="sub">{{ $rekapWilayah->count() }} wilayah</span></div>
            <div class="table-responsive">
                <table class="tabel-gelap">
                    <thead>
                        <tr>
                            <th>Service Area</th><th>OV</th><th>Comply</th><th>Unass.</th>
                            <th>Assigned</th><th>Progress</th><th>Done</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($rekapWilayah as $i => $w)
                            <tr style="cursor:pointer;" onclick="toggleWilayah({{ $i }})">
                                <td>
                                    <strong style="color: var(--teks);">{{ $w['wilayah'] }}</strong>
                                    <span style="color: var(--teks-mute); font-size:.78rem;">({{ $w['jumlahSto'] }} STO)</span>
                                </td>
                                <td class="warna-merah">{{ $w['ov'] }}</td>
                                <td class="warna-baik">{{ $w['comply'] }}</td>
                                <td>{{ $w['unassigned'] }}</td>
                                <td>{{ $w['assigned'] }}</td>
                                <td class="warna-amber">{{ $w['progress'] }}</td>
                                <td class="warna-baik">{{ $w['done'] }}</td>
                            </tr>
                            @foreach($w['sto'] as $s)
                                <tr class="baris-sto" data-grup="{{ $i }}" style="display:none;">
                                    <td style="padding-left:2rem;">{{ $s->kode_sto }} — {{ $s->nama_sto }}</td>
                                    <td>{{ $s->ov_count }}</td>
                                    <td>{{ $s->comply_count }}</td>
                                    <td>{{ $s->unassigned_count }}</td>
                                    <td>{{ $s->assigned_count }}</td>
                                    <td>{{ $s->progress_count }}</td>
                                    <td>{{ $s->done_count }}</td>
                                </tr>
                            @endforeach
                        @empty
                            <tr><td colspan="7" class="text-center py-4" style="color: var(--teks-mute);">Belum ada data.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
</div>

{{-- ================= MODAL ================= --}}
<div class="modal fade" id="modalTeknisi" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Total Teknisi ({{ $totalTeknisi }})</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <table class="tabel-gelap">
                    <thead><tr><th>Nama</th><th>NIK</th><th>Kode</th><th>STO</th><th>Status</th></tr></thead>
                    <tbody>
                        @foreach($modalData['teknisi'] as $t)
                            <tr>
                                <td><strong>{{ strtoupper($t->nama) }}</strong></td>
                                <td>{{ $t->nik }}</td>
                                <td>{{ $t->kode_teknisi ?? '-' }}</td>
                                <td>{{ $t->sto->kode_sto ?? '-' }}</td>
                                <td><span class="badge-status {{ $t->sedang_aktif ? 'badge-COMPWORK' : 'badge-CANCLWORK' }}">{{ $t->sedang_aktif ? 'Aktif' : 'Idle' }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalTeknisiHariIni" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Teknisi Aktif Hari Ini ({{ $teknisiHariIni }})</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <table class="tabel-gelap">
                    <thead><tr><th>Nama</th><th>NIK</th><th>Kode</th><th>STO</th></tr></thead>
                    <tbody>
                        @forelse($modalData['teknisi']->where('sedang_aktif', true) as $t)
                            <tr><td><strong>{{ strtoupper($t->nama) }}</strong></td><td>{{ $t->nik }}</td><td>{{ $t->kode_teknisi ?? '-' }}</td><td>{{ $t->sto->kode_sto ?? '-' }}</td></tr>
                        @empty
                            <tr><td colspan="4" class="text-center py-4" style="color: var(--teks-mute);">Belum ada teknisi aktif hari ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalTeknisiTerorder" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Teknisi dengan Order Aktif ({{ $teknisiTerorder }})</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <table class="tabel-gelap">
                    <thead><tr><th>Nama</th><th>NIK</th><th>Kode</th><th>STO</th></tr></thead>
                    <tbody>
                        @forelse($modalData['teknisi']->where('sedang_aktif', true) as $t)
                            <tr><td><strong>{{ strtoupper($t->nama) }}</strong></td><td>{{ $t->nik }}</td><td>{{ $t->kode_teknisi ?? '-' }}</td><td>{{ $t->sto->kode_sto ?? '-' }}</td></tr>
                        @empty
                            <tr><td colspan="4" class="text-center py-4" style="color: var(--teks-mute);">Belum ada order.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalTeknisiIdle" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Teknisi Idle ({{ $teknisiIdle }})</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <table class="tabel-gelap">
                    <thead><tr><th>Nama</th><th>NIK</th><th>Kode</th><th>STO</th></tr></thead>
                    <tbody>
                        @forelse($modalData['teknisi']->where('sedang_aktif', false) as $t)
                            <tr><td><strong>{{ strtoupper($t->nama) }}</strong></td><td>{{ $t->nik }}</td><td>{{ $t->kode_teknisi ?? '-' }}</td><td>{{ $t->sto->kode_sto ?? '-' }}</td></tr>
                        @empty
                            <tr><td colspan="4" class="text-center py-4" style="color: var(--teks-mute);">Semua teknisi aktif! 🎉</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalTotalOrder" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Total Order ({{ $totalOrder }})</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <table class="tabel-gelap">
                    <thead><tr><th>WONUM</th><th>STO</th><th>Pelanggan</th><th>Teknisi</th><th>Status</th><th>Tgl</th></tr></thead>
                    <tbody>
                        @forelse($modalData['order'] as $o)
                            <tr>
                                <td class="kode-mono">{{ $o->wonum }}</td>
                                <td>{{ $o->sto ?? '-' }}</td>
                                <td>{{ $o->customer_name ?? '-' }}</td>
                                <td>{{ $o->chief_name ?? '-' }}</td>
                                <td><span class="badge-status badge-{{ $o->status ?? 'CANCLWORK' }}">{{ $o->status ?? '-' }}</span></td>
                                <td style="font-size:.75rem; color: var(--teks-mute);">{{ $o->datecreated?->format('d/m/y H:i') ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center py-4" style="color: var(--teks-mute);">Belum ada order.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalOV" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">OV / Order Bermasalah ({{ $ov }})</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <table class="tabel-gelap">
                    <thead><tr><th>WONUM</th><th>STO</th><th>Pelanggan</th><th>Teknisi</th><th>Error</th><th>Status</th></tr></thead>
                    <tbody>
                        @forelse($modalData['ov'] as $o)
                            <tr>
                                <td class="kode-mono">{{ $o->wonum }}</td>
                                <td>{{ $o->sto ?? '-' }}</td>
                                <td>{{ $o->customer_name ?? '-' }}</td>
                                <td>{{ $o->chief_name ?? '-' }}</td>
                                <td style="font-size:.78rem; color: var(--teks-mute);">{{ $o->errorcode_akhir ?? '-' }}</td>
                                <td><span class="badge-status badge-{{ $o->status ?? 'CANCLWORK' }}">{{ $o->status ?? '-' }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center py-4" style="color: var(--teks-mute);">Tidak ada order bermasalah.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalComply" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Comply / Order Selesai ({{ $comply }})</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <table class="tabel-gelap">
                    <thead><tr><th>WONUM</th><th>STO</th><th>Pelanggan</th><th>Teknisi</th><th>Durasi TTI</th><th>Tgl</th></tr></thead>
                    <tbody>
                        @forelse($modalData['comply'] as $o)
                            <tr>
                                <td class="kode-mono">{{ $o->wonum }}</td>
                                <td>{{ $o->sto ?? '-' }}</td>
                                <td>{{ $o->customer_name ?? '-' }}</td>
                                <td>{{ $o->chief_name ?? '-' }}</td>
                                <td>{{ $o->durasi_tti ?? '-' }} jam</td>
                                <td style="font-size:.75rem; color: var(--teks-mute);">{{ $o->datecreated?->format('d/m/y H:i') ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center py-4" style="color: var(--teks-mute);">Belum ada order selesai.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalUnassigned" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Unassigned / Belum Ada Teknisi ({{ $unassigned }})</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <table class="tabel-gelap">
                    <thead><tr><th>WONUM</th><th>STO</th><th>Pelanggan</th><th>Alamat</th><th>Tgl Masuk</th></tr></thead>
                    <tbody>
                        @forelse($modalData['unassigned'] as $o)
                            <tr>
                                <td class="kode-mono">{{ $o->wonum }}</td>
                                <td>{{ $o->sto ?? '-' }}</td>
                                <td>{{ $o->customer_name ?? '-' }}</td>
                                <td style="font-size:.78rem;">{{ \Str::limit($o->customer_address, 50) }}</td>
                                <td style="font-size:.75rem; color: var(--teks-mute);">{{ $o->datecreated?->format('d/m/y H:i') ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center py-4" style="color: var(--teks-mute);">Semua order sudah di-assign! 🎉</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalAssigned" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Assigned / Sudah Di-Assign ({{ $assigned }})</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <table class="tabel-gelap">
                    <thead><tr><th>WONUM</th><th>STO</th><th>Pelanggan</th><th>Teknisi</th><th>Kode</th><th>Tgl</th></tr></thead>
                    <tbody>
                        @forelse($modalData['assigned'] as $o)
                            <tr>
                                <td class="kode-mono">{{ $o->wonum }}</td>
                                <td>{{ $o->sto ?? '-' }}</td>
                                <td>{{ $o->customer_name ?? '-' }}</td>
                                <td>{{ $o->chief_name ?? '-' }}</td>
                                <td>{{ $o->chief_code ?? '-' }}</td>
                                <td style="font-size:.75rem; color: var(--teks-mute);">{{ $o->datecreated?->format('d/m/y H:i') ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center py-4" style="color: var(--teks-mute);">Belum ada order.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalProgress" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Progress / Sedang Dikerjakan ({{ $progress }})</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <table class="tabel-gelap">
                    <thead><tr><th>WONUM</th><th>STO</th><th>Pelanggan</th><th>Teknisi</th><th>Tgl</th></tr></thead>
                    <tbody>
                        @forelse($modalData['progress'] as $o)
                            <tr>
                                <td class="kode-mono">{{ $o->wonum }}</td>
                                <td>{{ $o->sto ?? '-' }}</td>
                                <td>{{ $o->customer_name ?? '-' }}</td>
                                <td>{{ $o->chief_name ?? '-' }}</td>
                                <td style="font-size:.75rem; color: var(--teks-mute);">{{ $o->datecreated?->format('d/m/y H:i') ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center py-4" style="color: var(--teks-mute);">Belum ada order progress.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalDone" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Done / Selesai ({{ $done }})</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <table class="tabel-gelap">
                    <thead><tr><th>WONUM</th><th>STO</th><th>Pelanggan</th><th>Teknisi</th><th>Durasi TTI</th><th>Tgl</th></tr></thead>
                    <tbody>
                        @forelse($modalData['done'] as $o)
                            <tr>
                                <td class="kode-mono">{{ $o->wonum }}</td>
                                <td>{{ $o->sto ?? '-' }}</td>
                                <td>{{ $o->customer_name ?? '-' }}</td>
                                <td>{{ $o->chief_name ?? '-' }}</td>
                                <td>{{ $o->durasi_tti ?? '-' }} jam</td>
                                <td style="font-size:.75rem; color: var(--teks-mute);">{{ $o->datecreated?->format('d/m/y H:i') ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center py-4" style="color: var(--teks-mute);">Belum ada order selesai.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
    function showModal(id) {
        const el = document.getElementById(id);
        if (el) new bootstrap.Modal(el).show();
    }

    function toggleWilayah(i) {
        document.querySelectorAll(`.baris-sto[data-grup="${i}"]`).forEach(b => {
            b.style.display = b.style.display === 'none' ? 'table-row' : 'none';
        });
    }

    @if($ttrHarian->isNotEmpty())
    const css = getComputedStyle(document.documentElement);
    const warnaGrid = css.getPropertyValue('--border').trim();
    const warnaTeks = css.getPropertyValue('--teks-mute').trim();
    const warnaOk = css.getPropertyValue('--ok').trim() || '#166B45';
    const warnaBad = css.getPropertyValue('--bad').trim() || '#C81E30';

    Chart.defaults.font.family = "'Plus Jakarta Sans', 'Segoe UI', system-ui, sans-serif";
    new Chart(document.getElementById('grafikTtr'), {
        type: 'bar',
        data: {
            labels: {!! json_encode($ttrHarian->pluck('tanggal')->map(fn($t) => \Carbon\Carbon::parse($t)->format('d/m'))) !!},
            datasets: [
                { label: 'Comply', data: {!! json_encode($ttrHarian->pluck('comply')) !!}, backgroundColor: warnaOk, borderRadius: 6, borderSkipped: false },
                { label: 'Overtime', data: {!! json_encode($ttrHarian->pluck('overtime')) !!}, backgroundColor: warnaBad, borderRadius: 6, borderSkipped: false },
            ]
        },
        options: {
            responsive: true,
            scales: {
                y: { beginAtZero: true, ticks: { precision: 0, color: warnaTeks }, grid: { color: warnaGrid } },
                x: { ticks: { color: warnaTeks }, grid: { color: warnaGrid } }
            },
            plugins: { legend: { position: 'bottom', labels: { color: warnaTeks } } }
        }
    });
    @endif
</script>
@endsection