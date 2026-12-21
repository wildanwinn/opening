@extends('layouts.app')
@section('judul', 'Loker Helpdesk')

@push('skrip')
<style>
    .tabel-data { width: 100%; border-collapse: collapse; }
    .tabel-data th { text-align: left; font-size: .72rem; text-transform: uppercase; letter-spacing: .5px; color: var(--teks-mute); font-weight: 600; padding: .8rem 1rem; border-bottom: 1px solid var(--border); }
    .tabel-data td { padding: .8rem 1rem; border-bottom: 1px solid var(--border-soft); font-size: .88rem; color: var(--teks) !important; }
    .tabel-data tr:hover td { background: var(--bg-hover) !important; }
    .form-control { background-color: var(--bg-card) !important; border-color: var(--border) !important; color: var(--teks) !important; }
    .tab-loker a { padding: .45rem 1rem; border-radius: 20px; font-size: .85rem; text-decoration: none; color: var(--teks-mute); border: 1px solid var(--border); }
    .tab-loker a.aktif { background: var(--primary); color: #fff; border-color: var(--primary); }
</style>
@endpush

@section('konten')
<div class="container-fluid px-0">
    <div class="p-4 rounded-4 shadow-sm" style="background: var(--bg-card); border: 1px solid var(--border);">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-3">
            <h5 class="mb-0 fw-bold" style="color: var(--teks);">Loker Helpdesk</h5>
            <div class="tab-loker d-flex gap-2">
                <a href="{{ route('loker.index') }}" class="{{ $tab === 'loker' ? 'aktif' : '' }}">Loker ({{ $jumlahLoker }})</a>
                <a href="{{ route('loker.index', ['tab' => 'saya']) }}" class="{{ $tab === 'saya' ? 'aktif' : '' }}">Tugas Saya ({{ $jumlahSaya }})</a>
            </div>
        </div>

        @if(session('sukses'))<div class="alert alert-success py-2">{{ session('sukses') }}</div>@endif
        @if(session('error'))<div class="alert alert-danger py-2">{{ session('error') }}</div>@endif

        <form method="GET" class="row g-2 mb-3">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <div class="col-12 col-md-5"><input type="text" name="cari" value="{{ request('cari') }}" class="form-control form-control-sm" placeholder="Cari WONUM / SC / pelanggan / ODP"></div>
            <div class="col-auto"><button class="btn btn-danger btn-sm px-3"><i class="bi bi-search"></i> Cari</button></div>
        </form>

        <div class="table-responsive">
            <table class="tabel-data">
                <thead><tr>
                    <th>WONUM</th><th>SC</th><th>STO</th><th>ODP</th><th>Pelanggan</th><th>Status</th>
                    @if($tab === 'saya')<th>Teknisi</th><th>Diambil</th>@else<th></th>@endif<th></th>
                </tr></thead>
                <tbody>
                @forelse($rows as $r)
                    <tr>
                        <td style="font-family:monospace;">{{ $r->wonum }}</td>
                        <td>{{ $r->scorderno ?? '-' }}</td>
                        <td>{{ $r->sto ?? '-' }}</td>
                        <td>{{ $r->odp_name ?? '-' }}</td>
                        <td>{{ $r->customer_name ?? '-' }}</td>
                        <td>{{ $r->bima->status ?? $r->status ?? '-' }}</td>
                        @if($tab === 'saya')
                            <td>{{ $r->chief_name ? strtoupper($r->chief_name) : '-' }}</td>
                            <td>
                                {{ $r->diambil_pada?->timezone('Asia/Jakarta')->format('d/m H:i') }}
                                @if($r->respon_pickup_detik !== null)
                                    <div style="font-size:.74rem; color: var(--teks-mute);">Respon: {{ \App\Models\Monitoring::formatDetik($r->respon_pickup_detik) }}</div>
                                @endif
                            </td>
                        @else
                            <td></td>
                        @endif
                        <td class="text-end" style="white-space: nowrap;">
                            @if($tab === 'loker')
                                <form method="POST" action="{{ route('loker.ambil', $r) }}">@csrf
                                    <button class="btn btn-danger btn-sm"><i class="bi bi-hand-index"></i> Ambil</button>
                                </form>
                            @else
                                <button type="button" class="btn btn-danger btn-sm"
                                        @disabled($r->tahap !== null || ! $r->bisaDikirim())
                                        title="{{ ! $r->bisaDikirim() ? 'Belum ada ODP, tidak bisa dikirim' : ($r->tahap !== null ? 'Sudah dikerjakan teknisi' : ($r->chief_name ? 'Kirim ulang ke teknisi lain' : 'Kirim tugas ke teknisi')) }}"
                                        data-send-url="{{ route('monitoring.assign', $r) }}"
                                        data-send-wo="{{ $r->wonum }}" data-send-sto="{{ $r->sto }}"
                                        data-send-nama="{{ $r->chief_name }}">
                                    <i class="bi bi-send"></i> Send
                                </button>
                                <a href="{{ route('monitoring.index', ['cari' => $r->wonum]) }}" class="btn btn-outline-secondary btn-sm" title="Buka di Data Monitoring">Detail</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="{{ $tab === 'saya' ? 9 : 8 }}" class="text-center py-4" style="color: var(--teks-mute);">{{ $tab === 'saya' ? 'Belum ada tugas yang kamu ambil.' : 'Loker kosong.' }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $rows->links() }}</div>
    </div>
</div>
@if($tab === 'saya')
    @include('partials.modal-send', ['daftarTeknisi' => $daftarTeknisi])
@endif
@endsection
