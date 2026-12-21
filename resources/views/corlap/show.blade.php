@extends('layouts.app')
@section('judul', 'Verifikasi Kendala')

@push('skrip')
<style>
    .kotak { background: var(--bg-card); border: 1px solid var(--border); }
    .baris-lap { display: flex; justify-content: space-between; gap: 1rem; padding: .45rem 0; border-bottom: 1px solid var(--border-soft); font-size: .88rem; }
    .baris-lap span { color: var(--teks-mute); }
    .baris-lap b { text-align: right; word-break: break-word; }
    .foto-ev { width: 100%; aspect-ratio: 4 / 3; object-fit: cover; border-radius: 12px; border: 1px solid var(--border); }
    .foto-kosong { display: flex; align-items: center; justify-content: center; aspect-ratio: 4 / 3; border-radius: 12px; border: 2px dashed var(--border); color: var(--teks-mute); font-size: .8rem; }
</style>
@endpush

@section('konten')
@php
    $menunggu = $m->status === 'KENDALA' && ($m->corlap_status === null || $m->corlap_status === 'menunggu');
@endphp
<div class="container-fluid px-0" style="color: var(--teks);">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h5 class="mb-0 fw-bold">Verifikasi Kendala <span style="font-family: monospace;">{{ $m->wonum }}</span></h5>
            <div style="color: var(--teks-mute); font-size: .85rem;">{{ $m->customer_name ?? '-' }} · ODP {{ $m->odp_name ?? '-' }} · Teknisi {{ $m->chief_name ?? '-' }} · HD {{ $m->pengambil?->nama ?? '-' }}</div>
        </div>
        <a href="{{ route('corlap.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i> Kembali</a>
    </div>

    @if($errors->any()) <div class="alert alert-danger">{{ $errors->first() }}</div> @endif

    @if($m->kendala_jenis)
        <div class="alert alert-warning">
            <b>Kendala: {{ $m->kendala_jenis }}</b>
            <div style="white-space: pre-line;">{{ $m->kendala_catatan }}</div>
        </div>
    @endif

    @if($m->diteruskan_ke_tsel)
        <div class="alert alert-info">
            <b>Sudah diteruskan ke TSEL</b> oleh {{ $m->corlapVerifikator?->nama ?? 'Corlap' }}
            ({{ $m->corlap_pada?->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}).
            @if($m->corlap_catatan)<div style="white-space: pre-line;">{{ $m->corlap_catatan }}</div>@endif
        </div>
    @elseif($m->corlap_status === 'ditolak')
        <div class="alert alert-secondary">
            <b>Ditolak oleh {{ $m->corlapVerifikator?->nama ?? 'Corlap' }}</b>
            ({{ $m->corlap_pada?->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}).
            @if($m->corlap_catatan)<div style="white-space: pre-line;">{{ $m->corlap_catatan }}</div>@endif
        </div>
    @endif

    <div class="kotak p-4 rounded-4 shadow-sm mb-3">
        <h6 class="fw-bold mb-3">Evident pekerjaan ({{ $eviden->count() }} dari {{ count(\App\Models\PekerjaanFoto::SLOT) }})</h6>
        <div class="row g-3">
            @foreach(\App\Models\PekerjaanFoto::SLOT as $slot => $label)
                <div class="col-6 col-md-4 col-xl-3">
                    @if($eviden->has($slot))
                        <a href="{{ route('foto.tampil', $eviden[$slot]) }}" target="_blank" rel="noopener"><img class="foto-ev" src="{{ route('foto.tampil', $eviden[$slot]) }}" alt="{{ $label }}" loading="lazy"></a>
                    @else
                        <div class="foto-kosong">Belum ada foto</div>
                    @endif
                    <div class="mt-1" style="font-size: .78rem; font-weight: 600;">{{ $loop->iteration }}. {{ $label }}</div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-12 col-lg-7">
            <div class="kotak p-4 rounded-4 shadow-sm h-100">
                <h6 class="fw-bold mb-2">Laporan</h6>
                @foreach(\App\Models\LaporanTeknisi::KOLOM as $kol => $label)
                    <div class="baris-lap"><span>{{ $label }}</span><b>{{ $laporan?->{$kol} ?: '-' }}</b></div>
                @endforeach
            </div>
        </div>
        <div class="col-12 col-lg-5">
            <div class="kotak p-4 rounded-4 shadow-sm mb-3">
                <h6 class="fw-bold mb-2">Material terpakai</h6>
                @forelse($material as $p)
                    <div class="baris-lap"><span>{{ $p->material->nama }}</span><b>{{ $p->qty }} {{ $p->material->satuan }}</b></div>
                @empty
                    <div style="color: var(--teks-mute); font-size: .85rem;">Tidak ada material dicatat.</div>
                @endforelse
                <h6 class="fw-bold mt-4 mb-1">Catatan teknisi</h6>
                <div style="font-size: .88rem; white-space: pre-line;">{{ $m->catatan_teknisi ?: '-' }}</div>
            </div>

            @if($menunggu)
            <div class="kotak p-4 rounded-4 shadow-sm">
                <h6 class="fw-bold mb-3">Keputusan Corlap</h6>
                <form method="POST" action="{{ route('corlap.verifikasi', $m) }}" onsubmit="return confirm('Verifikasi kendala valid dan teruskan order ini ke TSEL?')">
                    @csrf
                    <label for="catatan_ok" class="form-label" style="font-size: .85rem;">Catatan untuk TSEL (opsional)</label>
                    <textarea id="catatan_ok" name="corlap_catatan" rows="2" maxlength="1000" class="form-control mb-2" style="background: var(--bg-card); color: var(--teks); border-color: var(--border);">{{ old('corlap_catatan') }}</textarea>
                    <button class="btn btn-success w-100"><i class="bi bi-send-check"></i> Valid Kendala &amp; Teruskan ke TSEL</button>
                </form>
                <hr>
                <form method="POST" action="{{ route('corlap.tolak', $m) }}">
                    @csrf
                    <label for="catatan_tolak" class="form-label" style="font-size: .85rem;">Alasan penolakan kendala</label>
                    <textarea id="catatan_tolak" name="corlap_catatan" rows="3" maxlength="1000" required class="form-control mb-2" style="background: var(--bg-card); color: var(--teks); border-color: var(--border);">{{ old('corlap_catatan') }}</textarea>
                    <button class="btn btn-outline-danger w-100"><i class="bi bi-arrow-counterclockwise"></i> Bukan Kendala · Kembalikan ke Teknisi</button>
                </form>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
