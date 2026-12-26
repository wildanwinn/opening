{{-- Evident pekerjaan: tiap foto langsung diunggah satu per satu (dikecilkan dulu di ponsel). Butuh $m dan $eviden. --}}
@php
    $evTotal = count(\App\Models\PekerjaanFoto::SLOT);
    $evAwal  = $eviden->count();
    $evPersen = $evTotal ? (int) round($evAwal / $evTotal * 100) : 0;
@endphp
<div class="kartu muncul" style="--i:1">
    <div class="baris-judul"><h3>Evident pekerjaan</h3><span class="muted"><span id="evJumlah">{{ $evAwal }}</span> dari {{ $evTotal }}</span></div>
    <div class="ev-progres" aria-label="Progres unggah foto eviden">
        <div class="ev-bar {{ $evAwal >= $evTotal ? 'lengkap' : '' }}" id="evBar" role="progressbar" aria-valuemin="0" aria-valuemax="{{ $evTotal }}" aria-valuenow="{{ $evAwal }}">
            <span id="evBarIsi" style="width: {{ $evPersen }}%"></span>
        </div>
        <span class="ev-persen {{ $evAwal >= $evTotal ? 'lengkap' : '' }}" id="evPersen">{{ $evPersen }}%</span>
    </div>
    <div class="muted" style="font-size:12px;margin-top:8px">Foto sesuai urutan, tersimpan otomatis begitu dipilih. {{ \App\Models\PekerjaanFoto::WAJIB_LENGKAP ? 'Semua wajib lengkap.' : 'Boleh dilengkapi bertahap.' }}</div>
    @foreach(\App\Models\PekerjaanFoto::SLOT as $slot => $label)
        @php $ada = $eviden->get($slot); @endphp
        <div class="slot-ev" data-slot="{{ $slot }}" data-url="{{ route('tugas.foto.unggah', [$m, $slot]) }}">
            <span class="no">{{ $loop->iteration }}</span>
            <div class="nama"><b>{{ $label }}</b><span class="muted status" aria-live="polite">{{ $ada ? 'Sudah diunggah' : 'Belum ada foto' }}</span></div>
            <img alt="{{ $label }}" @if($ada) src="{{ route('foto.tampil', $ada) }}" @else hidden @endif>
            <label class="unggah kecil">
                <span class="tombol">{{ $ada ? 'Ganti' : 'Foto' }}</span>
                {{-- Tanpa atribut name: berkas tidak ikut terkirim bersama form. --}}
                <input type="file" accept="image/*" capture="environment">
            </label>
        </div>
    @endforeach
</div>
<script>
(function () {
    var SISI_MAKS = 1600, UKURAN_MAKS = 1500 * 1024;
    var token = document.querySelector('meta[name="csrf-token"]').content;
    var antrean = Promise.resolve(), tertunda = 0;

    // Perkecil ke JPEG supaya jauh di bawah batas ukuran request.
    function kecilkan(file) {
        return new Promise(function (ok, gagal) {
            var url = URL.createObjectURL(file), img = new Image();
            img.onerror = function () { URL.revokeObjectURL(url); gagal(new Error('Format foto tidak didukung, pakai JPG atau PNG.')); };
            img.onload = function () {
                URL.revokeObjectURL(url);
                var sisi = SISI_MAKS, mutu = 0.82;
                (function coba() {
                    var skala = Math.min(1, sisi / Math.max(img.naturalWidth, img.naturalHeight));
                    var c = document.createElement('canvas');
                    c.width = Math.max(1, Math.round(img.naturalWidth * skala));
                    c.height = Math.max(1, Math.round(img.naturalHeight * skala));
                    var g = c.getContext('2d');
                    g.fillStyle = '#fff'; g.fillRect(0, 0, c.width, c.height);
                    g.drawImage(img, 0, 0, c.width, c.height);
                    c.toBlob(function (b) {
                        if (!b) { return gagal(new Error('Foto gagal diproses.')); }
                        if (b.size > UKURAN_MAKS && sisi > 640) { sisi = Math.round(sisi * 0.8); mutu = Math.max(0.6, mutu - 0.06); return coba(); }
                        ok(b);
                    }, 'image/jpeg', mutu);
                })();
            };
            img.src = url;
        });
    }

    function kunci() {
        document.querySelectorAll('button[data-tunggu-foto]').forEach(function (b) { b.disabled = tertunda > 0; });
    }

    function unggah(baris, file) {
        var pratinjau;
        var status = baris.querySelector('.status');
        status.textContent = 'Mengunggah…'; baris.classList.remove('gagal');
        return kecilkan(file).then(function (blob) {
            pratinjau = blob;
            var data = new FormData();
            data.append('foto', blob, baris.dataset.slot + '.jpg');
            return fetch(baris.dataset.url, {
                method: 'POST', body: data, credentials: 'same-origin',
                headers: { 'X-CSRF-TOKEN': token, 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            });
        }).then(function (r) {
            return r.json().catch(function () { return {}; }).then(function (j) {
                if (!r.ok) { throw new Error(r.status === 419 ? 'Sesi habis, muat ulang halaman.' : (j.message || 'Gagal diunggah (' + r.status + ').')); }
                return j;
            });
        }).then(function (j) {
            var img = baris.querySelector('img');
            img.src = URL.createObjectURL(pratinjau); img.hidden = false;
            baris.querySelector('.tombol').textContent = 'Ganti';
            status.textContent = 'Sudah diunggah';
            document.getElementById('evJumlah').textContent = j.jumlah;
            var total = {{ $evTotal }};
            var jml = Math.max(0, Math.min(total, parseInt(j.jumlah, 10) || 0));
            var pct = total ? Math.round(jml / total * 100) : 0;
            var bar = document.getElementById('evBar');
            var isi = document.getElementById('evBarIsi');
            var lbl = document.getElementById('evPersen');
            if (isi) isi.style.width = pct + '%';
            if (bar) { bar.setAttribute('aria-valuenow', String(jml)); bar.classList.toggle('lengkap', jml >= total); }
            if (lbl) { lbl.textContent = pct + '%'; lbl.classList.toggle('lengkap', jml >= total); }
        }).catch(function (e) {
            baris.classList.add('gagal');
            status.textContent = e instanceof TypeError ? 'Tidak ada koneksi, coba lagi.' : e.message;
        });
    }

    document.querySelectorAll('.slot-ev input[type="file"]').forEach(function (inp) {
        inp.addEventListener('change', function () {
            var file = inp.files[0], baris = inp.closest('.slot-ev');
            if (!file) { return; }
            inp.value = '';
            tertunda++; kunci();
            baris.querySelector('.status').textContent = 'Menunggu giliran…';
            antrean = antrean.then(function () { return unggah(baris, file); }).then(function () { tertunda--; kunci(); });
        });
    });

    window.addEventListener('beforeunload', function (e) { if (tertunda > 0) { e.preventDefault(); e.returnValue = ''; } });
})();
</script>
