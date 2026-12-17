    <div class="kartu muncul" style="--i:2">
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

