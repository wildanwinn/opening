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
        <div class="baris-judul"><h3>Evident pekerjaan</h3><span class="muted">{{ $eviden->count() }} dari {{ count(\App\Models\PekerjaanFoto::SLOT) }}</span></div>
        <div class="muted" style="font-size:12px;margin-top:4px">Foto sesuai urutan. {{ \App\Models\PekerjaanFoto::WAJIB_LENGKAP ? 'Semua wajib lengkap sebelum tugas diselesaikan.' : 'Boleh dilengkapi bertahap.' }}</div>
        @foreach(\App\Models\PekerjaanFoto::SLOT as $slot => $label)
            @php $ada = $eviden->get($slot); @endphp
            <div class="slot-ev">
                <span class="no">{{ $loop->iteration }}</span>
                <div class="nama"><b>{{ $label }}</b><span class="muted" id="st_{{ $slot }}">{{ $ada ? 'Sudah diunggah' : 'Belum ada foto' }}</span></div>
                @if($ada)<img src="{{ route('foto.tampil', $ada) }}" alt="{{ $label }}">@endif
                <label class="unggah kecil">
                    <span>{{ $ada ? 'Ganti' : 'Foto' }}</span>
                    <input type="file" name="eviden[{{ $slot }}]" accept="image/*" capture="environment" onchange="pilihEv(this,'{{ $slot }}')">
                </label>
            </div>
        @endforeach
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
function pilihEv(inp,slot){
    var e=document.getElementById('st_'+slot);
    if(inp.files.length){e.textContent='Terpilih: '+inp.files[0].name}
}
</script>
@endsection
