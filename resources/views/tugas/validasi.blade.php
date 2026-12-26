@extends('layouts.mobile')
@section('judul', 'Menunggu Validasi')

@section('konten')
<div class="isi">
@include('tugas._judul', ['judul' => 'Validasi', 'kembali' => route('tugas.index')])

@if(! $m->sudahMenyatakanKendala())
<div class="alert err" role="alert"><b>Belum masuk antrean HD.</b> Pilih ada atau tidak ada kendala di bawah, lalu tekan <b>Kirim ke HD</b> agar laporan muncul di halaman Validasi HD.</div>
<form method="POST" action="{{ route('tugas.kendala', $m) }}" class="kartu muncul form" style="--i:0">
    @csrf
    <h3>Ada kendala?</h3>
    <div class="muted" style="margin:6px 0 10px">Jawab dulu sebelum laporan diperiksa HD.</div>
    <label style="display:block;padding:8px 0"><input type="radio" name="ada_kendala" value="tidak" @checked(old('ada_kendala') === 'tidak') onchange="kendalaBox(false)"> Tidak ada kendala</label>
    <label style="display:block;padding:8px 0"><input type="radio" name="ada_kendala" value="ya" @checked(old('ada_kendala') === 'ya') onchange="kendalaBox(true)"> Ada kendala</label>
    <div id="kendalaBox" style="display:{{ old('ada_kendala') === 'ya' ? 'block' : 'none' }}">
        <label for="kendala_jenis" style="font-size:14.5px;font-weight:600">Jenis kendala</label>
        <select id="kendala_jenis" name="kendala_jenis">
            <option value="">Pilih jenis…</option>
            @foreach(\App\Models\Monitoring::KENDALA as $j)<option value="{{ $j }}" @selected(old('kendala_jenis') === $j)>{{ $j }}</option>@endforeach
        </select>
        <label for="kendala_catatan" style="font-size:14.5px;font-weight:600;margin-top:10px;display:block">Keterangan</label>
        <textarea id="kendala_catatan" name="kendala_catatan" rows="3" maxlength="1000" placeholder="Jelaskan kendalanya.">{{ old('kendala_catatan') }}</textarea>
    </div>
    <button type="submit" class="btn" style="margin-top:12px">Kirim ke HD</button>
</form>
<script>function kendalaBox(a){document.getElementById('kendalaBox').style.display=a?'block':'none'}</script>
@else
<div class="kartu muncul" style="--i:0">
    <h3>{{ $m->kendala_jenis ? 'Kendala terkirim: ' . $m->kendala_jenis : 'Menunggu validasi' }}</h3>
    <div class="muted" style="margin-top:6px">{{ $m->kendala_jenis ? 'HD akan memeriksa kendala ini.' : 'Laporan sudah terkirim. Tugas menjadi Selesai setelah disetujui.' }} Isian terkunci selama diperiksa.</div>
</div>
@endif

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
