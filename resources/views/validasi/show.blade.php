@extends('layouts.app')
@section('judul', 'Periksa Laporan')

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
<div class="container-fluid px-0" style="color: var(--teks);">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h5 class="mb-0 fw-bold">Periksa Laporan <span style="font-family: monospace;">{{ $m->wonum }}</span></h5>
            <div style="color: var(--teks-mute); font-size: .85rem;">{{ $m->customer_name ?? '-' }} · ODP {{ $m->odp_name ?? '-' }} · Teknisi {{ $m->chief_name ?? '-' }}</div>
        </div>
        <a href="{{ route('validasi.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i> Kembali</a>
    </div>

    @if($errors->any()) <div class="alert alert-danger">{{ $errors->first() }}</div> @endif

    @if($m->kendala_jenis)
        <div class="alert alert-warning">
            <b>Teknisi menyatakan kendala: {{ $m->kendala_jenis }}</b>
            <div style="white-space: pre-line;">{{ $m->kendala_catatan }}</div>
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

            <div class="kotak p-4 rounded-4 shadow-sm">
                <h6 class="fw-bold mb-3">Keputusan</h6>
                <form method="POST" action="{{ route('validasi.setujui', $m) }}" onsubmit="return confirm('{{ $m->kendala_jenis === 'BATAL' ? 'Setujui pembatalan order ini?' : ($m->kendala_jenis ? 'Terima kendala dan kirim ke Corlap untuk verifikasi?' : 'Setujui dan selesaikan order ini?') }}')">
                    @csrf
                    <button class="btn btn-success w-100"><i class="bi bi-check2-circle"></i> {{ $m->kendala_jenis === 'BATAL' ? 'Setujui pembatalan' : ($m->kendala_jenis ? 'Terima kendala' : 'Setujui') }}</button>
                </form>
                <hr>
                <form method="POST" action="{{ route('validasi.tolak', $m) }}">
                    @csrf
                    <label for="catatan_validasi" class="form-label" style="font-size: .85rem;">Alasan penolakan</label>
                    <textarea id="catatan_validasi" name="catatan_validasi" rows="3" maxlength="1000" required class="form-control mb-2" style="background: var(--bg-card); color: var(--teks); border-color: var(--border);">{{ old('catatan_validasi') }}</textarea>
                    <button class="btn btn-outline-danger w-100"><i class="bi bi-arrow-counterclockwise"></i> {{ $m->kendala_jenis ? 'Kembalikan ke teknisi' : 'Tolak dan kembalikan' }}</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
