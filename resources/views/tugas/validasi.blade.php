@extends('layouts.mobile')
@section('judul', 'Menunggu Validasi')

@section('konten')
<div class="isi">
@include('tugas._judul', ['judul' => 'Validasi', 'kembali' => route('tugas.index')])

<div class="kartu muncul" style="--i:0">
    <h3>Menunggu validasi</h3>
    <div class="muted" style="margin-top:6px">Laporan sudah terkirim. Tugas menjadi Selesai setelah disetujui. Isian terkunci selama diperiksa.</div>
</div>

<div class="kartu muncul" style="--i:1">
    <div class="baris-judul"><h3>Evident pekerjaan</h3><span class="muted">{{ $eviden->count() }} dari {{ count(\App\Models\PekerjaanFoto::SLOT) }}</span></div>
    <div class="thumbs">
        @foreach(\App\Models\PekerjaanFoto::SLOT as $slot => $label)
            @if($eviden->has($slot))<img src="{{ route('foto.tampil', $eviden[$slot]) }}" alt="{{ $label }}" title="{{ $label }}" loading="lazy">@endif
        @endforeach
    </div>
</div>

<div class="kartu muncul" style="--i:2">
    <h3>Laporan pekerjaan</h3>
    <div style="margin-top:8px">
        @foreach(\App\Models\LaporanTeknisi::KOLOM as $kol => $label)
            @if(filled($laporan[$kol] ?? null))<div class="baris"><span>{{ $label }}</span><b>{{ $laporan[$kol] }}</b></div>@endif
        @endforeach
    </div>
</div>

<div class="bawah"><a class="btn" href="{{ route('tugas.index') }}">Kembali ke Daftar Tugas</a></div>
</div>
@endsection
