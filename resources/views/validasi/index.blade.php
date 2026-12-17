@extends('layouts.app')
@section('judul', 'Validasi')

@push('skrip')
<style>
    .tabel-data { width: 100%; border-collapse: collapse; }
    .tabel-data th { text-align: left; font-size: .72rem; text-transform: uppercase; letter-spacing: .5px; color: var(--teks-mute); font-weight: 600; padding: .8rem 1rem; border-bottom: 1px solid var(--border); }
    .tabel-data td { padding: .8rem 1rem; border-bottom: 1px solid var(--border-soft); font-size: .88rem; color: var(--teks) !important; }
    .tabel-data tr:hover td { background: var(--bg-hover) !important; }
</style>
@endpush

@section('konten')
<div class="container-fluid px-0">
    <div class="p-4 rounded-4 shadow-sm" style="background: var(--bg-card); border: 1px solid var(--border);">
        <h5 class="mb-3 fw-bold" style="color: var(--teks);">Menunggu Validasi ({{ $rows->total() }})</h5>
        <div class="table-responsive">
            <table class="tabel-data">
                <thead><tr><th>WONUM</th><th>STO</th><th>ODP</th><th>Pelanggan</th><th>Teknisi</th><th>Dikirim</th><th></th></tr></thead>
                <tbody>
                @forelse($rows as $r)
                    <tr>
                        <td style="font-family:monospace;">{{ $r->wonum }}</td>
                        <td>{{ $r->sto ?? '-' }}</td>
                        <td>{{ $r->odp_name ?? '-' }}@if($r->kendala_jenis) <span class="badge text-bg-warning">{{ $r->kendala_jenis }}</span>@endif</td>
                        <td>{{ $r->customer_name ?? '-' }}</td>
                        <td>{{ $r->chief_name ?? '-' }}</td>
                        <td>{{ $r->statusdate?->timezone('Asia/Jakarta')->format('d/m H:i') }}</td>
                        <td class="text-end"><a href="{{ route('validasi.show', $r) }}" class="btn btn-danger btn-sm">Periksa</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center py-4" style="color: var(--teks-mute);">Tidak ada laporan yang menunggu validasi.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $rows->links() }}</div>
    </div>
</div>
@endsection
