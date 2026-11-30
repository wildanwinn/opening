{{-- Isian laporan pekerjaan + tombol salin format WA. Butuh $laporan. --}}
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
<script>
function salinLaporan(){
    var t=[];document.querySelectorAll('[name^="laporan["]').forEach(function(e){t.push(e.dataset.label+' : '+(e.value||''))});
    var s=t.join('\n');
    (navigator.clipboard?navigator.clipboard.writeText(s):Promise.reject()).then(function(){alert('Teks laporan disalin.')},function(){prompt('Salin teks ini:',s)});
}
</script>
