@extends('layouts.app')
@section('judul', 'Verifikasi Kendala (Corlap)')

@push('skrip')
<style>
    .tabel-data { width: 100%; border-collapse: collapse; }
    .tabel-data th { text-align: left; font-size: .72rem; text-transform: uppercase; letter-spacing: .5px; color: var(--teks-mute); font-weight: 600; padding: .8rem 1rem; border-bottom: 1px solid var(--border); }
    .tabel-data td { padding: .8rem 1rem; border-bottom: 1px solid var(--border-soft); font-size: .88rem; color: var(--teks) !important; }
    .tabel-data tr:hover td { background: var(--bg-hover) !important; }
    .form-control { background-color: var(--bg-card) !important; border-color: var(--border) !important; color: var(--teks) !important; }
    .tab-corlap a { padding: .45rem 1rem; border-radius: 20px; font-size: .85rem; text-decoration: none; color: var(--teks-mute); border: 1px solid var(--border); }
    .tab-corlap a.aktif { background: var(--primary); color: #fff; border-color: var(--primary); }
</style>
@endpush

@section('konten')
<div class="container-fluid px-0">
    <div class="p-4 rounded-4 shadow-sm" style="background: var(--bg-card); border: 1px solid var(--border);">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-3">
            <h5 class="mb-0 fw-bold" style="color: var(--teks);">Verifikasi Kendala (Corlap)</h5>
            <div class="tab-corlap d-flex flex-wrap gap-2">
                <a href="{{ route('corlap.index') }}" class="{{ $tab === 'menunggu' ? 'aktif' : '' }}">Menunggu ({{ $jumlahMenunggu }})</a>
                <a href="{{ route('corlap.index', ['tab' => 'tsel']) }}" class="{{ $tab === 'tsel' ? 'aktif' : '' }}">Diteruskan ke TSEL ({{ $jumlahTsel }})</a>
                <a href="{{ route('corlap.index', ['tab' => 'ditolak']) }}" class="{{ $tab === 'ditolak' ? 'aktif' : '' }}">Ditolak ({{ $jumlahDitolak }})</a>
            </div>
        </div>

        <form method="GET" class="row g-2 mb-3">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <div class="col-12 col-md-5"><input type="text" name="cari" value="{{ request('cari') }}" class="form-control form-control-sm" placeholder="Cari WONUM / pelanggan / ODP / jenis kendala"></div>
            <div class="col-auto"><button class="btn btn-danger btn-sm px-3"><i class="bi bi-search"></i> Cari</button></div>
        </form>

        <div class="table-responsive">
            <table class="tabel-data">
                <thead><tr>
                    <th>WONUM</th><th>STO</th><th>ODP</th><th>Jenis Kendala</th><th>Pelanggan</th><th>HD</th><th>Waktu</th><th></th>
                </tr></thead>
                <tbody>
                @forelse($rows as $r)
                    <tr>
                        <td style="font-family:monospace;">{{ $r->wonum }}</td>
                        <td>{{ $r->sto ?? '-' }}</td>
                        <td>{{ $r->odp_name ?? '-' }}</td>
                        <td>
                            @if($r->kendala_jenis)
                                <span class="badge text-bg-warning">{{ $r->kendala_jenis }}</span>
                            @elseif($r->corlap_status === 'ditolak')
                                <span class="badge text-bg-secondary">Ditolak Corlap</span>
                            @else
                                -
                            @endif
                        </td>
                        <td>{{ $r->customer_name ?? '-' }}</td>
                        <td>{{ $r->pengambil?->nama ?? '-' }}</td>
                        <td>{{ ($tab === 'menunggu' ? $r->statusdate : $r->corlap_pada)?->timezone('Asia/Jakarta')->format('d/m H:i') ?? '-' }}</td>
                        <td class="text-end">
                            <a href="{{ route('corlap.show', $r) }}" class="btn {{ $tab === 'menunggu' ? 'btn-danger' : 'btn-outline-secondary' }} btn-sm">
                                {{ $tab === 'menunggu' ? 'Verifikasi' : 'Detail' }}
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center py-4" style="color: var(--teks-mute);">
                        {{ $tab === 'menunggu' ? 'Tidak ada kendala yang menunggu verifikasi.' : ($tab === 'tsel' ? 'Belum ada kendala yang diteruskan ke TSEL.' : 'Belum ada kendala yang ditolak.') }}
                    </td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $rows->links() }}</div>
    </div>
</div>
@endsection
