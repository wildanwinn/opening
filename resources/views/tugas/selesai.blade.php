@extends('layouts.mobile')
@section('judul', 'Selesai')

@section('konten')
<div class="isi">
@include('tugas._judul', ['judul' => 'Selesai · Tutup Tugas', 'kembali' => route('tugas.lokasi', $m)])

<form method="POST" action="{{ route('tugas.selesai.simpan', $m) }}" enctype="multipart/form-data" class="form">
    @csrf
    <div class="kartu muncul" style="--i:0">
        <h3>Ringkasan material terpakai</h3>
        <div style="margin-top:8px">
            @forelse($ringkas as $r)
                <div class="baris"><span>{{ $r->material->nama }}</span><b>{{ $r->qty }} {{ $r->material->satuan }}</b></div>
            @empty
                <div class="muted">Tidak ada material dicatat.</div>
            @endforelse
        </div>
    </div>

    <div class="kartu muncul" style="--i:1">
        <h3>Foto ODP sesudah</h3>
        <div class="thumbs" id="thumbs">@foreach($fotos as $f)<img src="{{ route('foto.tampil', $f) }}" alt="Foto sesudah {{ $loop->iteration }}">@endforeach</div>
        <label class="unggah" style="min-height:76px">
            <span id="infoFoto">Ambil / pilih foto</span>
            <input type="file" name="foto[]" accept="image/*" multiple onchange="pratinjau(this)">
        </label>
    </div>

    <div class="kartu muncul" style="--i:2">
        <h3>Laporan pekerjaan</h3>
        <div class="muted" style="font-size:12px;margin-top:4px">Terisi otomatis dari order, boleh diubah atau dihapus. Kolom lain isi sesuai pekerjaan.</div>
        <div class="isian-grid">
        @foreach(\App\Models\LaporanTeknisi::KOLOM as $kol => $label)
            <div class="isian">
                <label for="lap_{{ $kol }}">{{ $label }}</label>
                @if($kol === 'jenis_order')
                    <select id="lap_{{ $kol }}" name="laporan[{{ $kol }}]" data-label="{{ $label }}">
                        <option value=""></option>
                        @foreach(\App\Models\LaporanTeknisi::JENIS_ORDER as $j)
                            <option value="{{ $j }}" @selected(old('laporan.'.$kol, $laporan[$kol] ?? null) === $j)>{{ $j }}</option>
                        @endforeach
                    </select>
                @else
                    <input type="text" id="lap_{{ $kol }}" name="laporan[{{ $kol }}]" maxlength="150" data-label="{{ $label }}" value="{{ old('laporan.'.$kol, $laporan[$kol] ?? '') }}" autocomplete="off">
                @endif
            </div>
        @endforeach
        </div>
        <button type="button" class="btn lain kecil-btn" onclick="salinLaporan()">Salin teks laporan</button>
    </div>

    <div class="kartu muncul" style="--i:3">
        <label for="catatan" style="font-size:14.5px;font-weight:600">Catatan (opsional)</label>
        <textarea id="catatan" name="catatan" rows="3" placeholder="Contoh: pelanggan sudah aktif, redaman normal.">{{ old('catatan', $m->catatan_teknisi) }}</textarea>
    </div>

    <div class="bawah"><button class="btn" type="submit">Selesaikan Tugas</button></div>
</form>
</div>
<script>
function salinLaporan(){
    var t=[];document.querySelectorAll('[name^="laporan["]').forEach(function(e){t.push(e.dataset.label+' : '+(e.value||''))});
    var s=t.join('\n');
    (navigator.clipboard?navigator.clipboard.writeText(s):Promise.reject()).then(function(){alert('Teks laporan disalin.')},function(){prompt('Salin teks ini:',s)});
}
function pratinjau(inp){
    document.getElementById('infoFoto').textContent=inp.files.length+' foto dipilih';
    var t=document.getElementById('thumbs');
    Array.prototype.forEach.call(inp.files,function(f){var i=document.createElement('img');i.src=URL.createObjectURL(f);i.alt='Foto baru';t.appendChild(i)});
}
</script>
@endsection
