@extends('layouts.mobile')
@section('judul', 'Pre · Material, Laporan & Evident')

@section('konten')
<div class="isi">
@include('tugas._judul', ['judul' => 'Pre · Material & Evident'])

<form method="POST" action="{{ route('tugas.pre.simpan', $m) }}" enctype="multipart/form-data" class="form">
    @csrf
    <div class="kartu muncul" style="--i:0">
        <div class="baris-judul"><h3>Material dibawa</h3><span class="muted">{{ $materials->count() }} jenis</span></div>
        <div style="margin-top:6px">
            @foreach($materials as $mat)
                <div class="mat">
                    <div class="nm">{{ $mat->nama }}<div class="muted">satuan: {{ $mat->satuan }}</div></div>
                    <button type="button" aria-label="Kurangi {{ $mat->nama }}" onclick="ubah({{ $mat->id }},-1)">−</button>
                    <input type="number" min="0" inputmode="numeric" id="qty{{ $mat->id }}" name="qty[{{ $mat->id }}]" value="{{ old('qty.'.$mat->id, $qty[$mat->id] ?? 0) }}" aria-label="Jumlah {{ $mat->nama }}">
                    <button type="button" class="p" aria-label="Tambah {{ $mat->nama }}" onclick="ubah({{ $mat->id }},1)">+</button>
                </div>
            @endforeach
        </div>
    </div>

    @include('tugas._laporan')
    @include('tugas._eviden')

    <div class="bawah">
        <button class="btn" type="submit">Simpan &amp; Lanjut Validasi
            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
        </button>
    </div>
</form>
</div>
<script>
function ubah(id,d){var e=document.getElementById('qty'+id);e.value=Math.max(0,(parseInt(e.value)||0)+d)}
function pilihEv(inp,slot){
    var e=document.getElementById('st_'+slot);
    if(inp.files.length){e.textContent='Terpilih: '+inp.files[0].name}
}
</script>
@endsection
