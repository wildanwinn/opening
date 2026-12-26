@extends('layouts.app')
@section('judul', 'Detail Teknisi')

@section('konten')
<div class="container-fluid px-0">

    <div class="d-flex align-items-center gap-3 mb-4">
        <a href="{{ route('teknisi.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i> Kembali</a>
        <h5 class="mb-0 fw-bold">Detail Teknisi</h5>
    </div>

    <div class="panel-utama p-4 mb-4">
        <div class="d-flex align-items-center gap-3">
            <div style="width:60px; height:60px; border-radius:50%; background:var(--primary-soft); color:var(--primary); border:1px solid color-mix(in srgb, var(--primary) 24%, transparent); display:flex; align-items:center; justify-content:center; font-weight:800; font-size:1.4rem;">
                {{ strtoupper(substr($teknisi->nama, 0, 1)) }}
            </div>
            <div>
                <h5 class="mb-1" style="color: var(--teks);">{{ strtoupper($teknisi->nama) }}</h5>
                <div style="color: var(--teks-mute); font-size:.88rem;">
                    NIK: {{ $teknisi->nik }}
                    @if($teknisi->kode_teknisi) · Kode: {{ $teknisi->kode_teknisi }} @endif
                    @if($teknisi->sto) · {{ $teknisi->sto->kode_sto }} ({{ $teknisi->sto->wilayah }}) @endif
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="stat-card">
                <div class="angka" style="color: var(--teks);">{{ $stats['total'] }}</div>
                <div class="label">Total Order</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="stat-card">
                <div class="angka" style="color: var(--ok);">{{ $stats['comply'] }}</div>
                <div class="label">Selesai</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="stat-card">
                <div class="angka" style="color: var(--bad);">{{ $stats['ov'] }}</div>
                <div class="label">Gagal</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="stat-card">
                <div class="angka" style="color: var(--amber);">{{ $stats['progress'] }}</div>
                <div class="label">Progress</div>
            </div>
        </div>
    </div>

    <div class="panel-utama p-4">
        <h6 class="mb-3 fw-bold" style="color: var(--teks);">Riwayat Order</h6>
        <div class="table-responsive">
            <table class="tabel-data">
                <thead>
                    <tr>
                        <th>WONUM</th>
                        <th>STO</th>
                        <th>Pelanggan</th>
                        <th>Status</th>
                        <th>Tanggal</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($orders as $o)
                    <tr>
                        <td class="kode-mono">{{ $o->wonum }}</td>
                        <td>{{ $o->sto ?? '-' }}</td>
                        <td>{{ $o->customer_name ?? '-' }}</td>
                        <td>{{ $o->status ?? '-' }}</td>
                        <td style="color: var(--teks-mute);">{{ $o->datecreated?->format('d/m/Y H:i') ?? '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center py-4" style="color: var(--teks-mute);">Belum ada order.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $orders->links() }}</div>
    </div>
</div>
@endsection