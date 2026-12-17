<div class="kartu muncul" style="--i:1">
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
    </div>
