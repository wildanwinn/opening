@extends('layouts.mobile')
@section('judul', 'Selesai')

@section('konten')
<div class="isi">
@include('tugas._judul', ['judul' => 'Selesai · Tutup Tugas', 'kembali' => route('tugas.validasi', $m)])

<form method="POST" action="{{ route('tugas.selesai.simpan', $m) }}" class="form">
    @csrf
    <div class="kartu muncul" style="--i:0">
        <label for="catatan" style="font-size:14.5px;font-weight:600">Catatan (opsional)</label>
        <textarea id="catatan" name="catatan" rows="3" placeholder="Contoh: pelanggan sudah aktif, redaman normal.">{{ old('catatan', $m->catatan_teknisi) }}</textarea>
    </div>

    <div class="bawah"><button class="btn" type="submit">Selesaikan Tugas</button></div>
</form>
</div>
@endsection
