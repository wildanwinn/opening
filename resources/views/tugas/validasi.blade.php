@extends('layouts.mobile')
@section('judul', 'Validasi')

@section('konten')
<div class="isi">
@include('tugas._judul', ['judul' => 'Validasi · Periksa Data', 'kembali' => route('tugas.pre', $m)])

@if($kurang)
    <div class="kartu muncul" style="--i:0">
        <h3>Evident belum lengkap</h3>
        <div class="muted" style="margin-top:6px">Kurang: {{ implode(', ', $kurang) }}.</div>
    </div>
@endif

<div class="kartu muncul" style="--i:1">
    <h3>Material terpakai</h3>
    <div style="margin-top:8px">
        @forelse($ringkas as $r)
            <div class="baris"><span>{{ $r->material->nama }}</span><b>{{ $r->qty }} {{ $r->material->satuan }}</b></div>
        @empty
            <div class="muted">Tidak ada material dicatat.</div>
        @endforelse
    </div>
</div>

<div class="kartu muncul" style="--i:2">
    <h3>Laporan pekerjaan</h3>
    <div style="margin-top:8px">
        @foreach(\App\Models\LaporanTeknisi::KOLOM as $kol => $label)
            <div class="baris"><span>{{ $label }}</span><b>{{ $laporan[$kol] ?? '-' }}</b></div>
        @endforeach
    </div>
    <button type="button" class="btn lain kecil-btn" onclick="salinLaporan()">Salin teks laporan</button>
</div>

<div class="kartu muncul" style="--i:3">
    <div class="baris-judul"><h3>Evident pekerjaan</h3><span class="muted">{{ $eviden->count() }} dari {{ count(\App\Models\PekerjaanFoto::SLOT) }}</span></div>
    <div class="thumbs">
        @foreach(\App\Models\PekerjaanFoto::SLOT as $slot => $label)
            @if($eviden->get($slot))<img src="{{ route('foto.tampil', $eviden->get($slot)) }}" alt="{{ $label }}">@endif
        @endforeach
    </div>
</div>

<div class="bawah" style="display:flex;flex-direction:column;gap:10px">
    <form method="POST" action="{{ route('tugas.validasi.konfirmasi', $m) }}">@csrf
        <button class="btn" type="submit" @disabled($kurang && \App\Models\PekerjaanFoto::WAJIB_LENGKAP)>Data sudah benar · Lanjut Selesai</button>
    </form>
    <a class="btn lain" href="{{ route('tugas.pre', $m) }}">Ubah data</a>
</div>
</div>
<script>
var laporanTeks = @json(collect(\App\Models\LaporanTeknisi::KOLOM)->map(fn ($label, $kol) => $label . ' : ' . ($laporan[$kol] ?? ''))->values()->implode("\n"));
function salinLaporan(){
    (navigator.clipboard?navigator.clipboard.writeText(laporanTeks):Promise.reject()).then(function(){alert('Teks laporan disalin.')},function(){prompt('Salin teks ini:',laporanTeks)});
}
</script>
@endsection
