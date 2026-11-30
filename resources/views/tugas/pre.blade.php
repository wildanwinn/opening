@extends('layouts.mobile')
@section('judul', 'Pre · Pekerjaan')

@section('konten')
<div class="isi">
@include('tugas._judul', ['judul' => 'Pre · Pekerjaan', 'kembali' => route('tugas.index')])

@if($m->catatan_validasi)
    <div class="alert err" role="alert"><b>Dikembalikan saat validasi:</b> {{ $m->catatan_validasi }}</div>
@endif

<form method="POST" action="{{ route('tugas.pre.simpan', $m) }}" class="form">
    @csrf
    {{-- Tombol pertama = tombol bawaan saat menekan Enter, jadi dibuat "simpan" agar tidak terkirim tanpa sengaja. --}}
    <button type="submit" name="aksi" value="simpan" class="sr" tabindex="-1" aria-hidden="true">Simpan</button>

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

    @include('tugas._eviden')

    @include('tugas._laporan')

    <div class="kartu muncul" style="--i:3">
        <label for="catatan" style="font-size:14.5px;font-weight:600">Catatan (opsional)</label>
        <textarea id="catatan" name="catatan" rows="3" placeholder="Contoh: pelanggan sudah aktif, redaman normal.">{{ old('catatan', $m->catatan_teknisi) }}</textarea>
    </div>

    <div class="bawah tumpuk">
        <button type="submit" name="aksi" value="simpan" class="btn lain" data-tunggu-foto>Simpan sementara</button>
        <button type="submit" name="aksi" value="kirim" class="btn" data-tunggu-foto>Kirim untuk Validasi</button>
    </div>
</form>
</div>
<script>
function ubah(id,d){var e=document.getElementById('qty'+id);e.value=Math.max(0,(parseInt(e.value)||0)+d)}
</script>
@endsection
