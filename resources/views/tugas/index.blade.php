@extends('layouts.mobile')
@section('judul', 'Daftar Tugas')

@section('konten')
@include('tugas._header')

<div class="stats">
    <button type="button" class="stat stat-btn" id="btnStatBelum" data-filter="belum" aria-expanded="false" aria-controls="panelStat">
        <b id="statBelum">{{ $stat['belum'] }}</b>
        <span>Belum mulai</span>
        <small class="stat-petunjuk">Lihat daftar</small>
    </button>
    <button type="button" class="stat hot stat-btn" id="btnStatJalan" data-filter="jalan" aria-expanded="false" aria-controls="panelStat">
        <b id="statJalan">{{ $stat['jalan'] }}</b>
        <span>Dikerjakan</span>
        <small class="stat-petunjuk">Lihat daftar</small>
    </button>
    <div class="stat">
        <b id="statSelesai">{{ $stat['selesai'] }}</b>
        <span>Selesai hari ini</span>
    </div>
</div>

<div class="isi">
    @include('tugas._alert')
    <div id="notifBaru" class="alert ok notif-baru" role="status" aria-live="polite" hidden></div>

    <div id="panelStat" class="kartu panel-stat" role="region" aria-live="polite" hidden>
        <div class="panel-stat-head">
            <h3 id="panelStatJudul">Daftar</h3>
            <button type="button" class="btn-tutup-stat" id="btnTutupStat" aria-label="Tutup panel">Tutup</button>
        </div>
        <div id="panelStatIsi" class="panel-stat-list"></div>
    </div>

    <form class="cari" method="GET" action="{{ route('tugas.index') }}">
        <label for="q" class="sr">Cari tugas</label>
        <input id="q" name="q" value="{{ $q }}" placeholder="Cari ODP, nomor WO, atau pelanggan…" autocomplete="off">
        <button type="submit" aria-label="Cari"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg></button>
    </form>

    <div id="wadahAktif">
    @if($aktif)
    @php
        $cur   = array_search($aktif->tahap_alur, array_keys(\App\Models\Monitoring::ALUR), true);
        $rute  = ['lokasi' => 'tugas.lokasi', 'pre' => 'tugas.pre', 'validasi' => 'tugas.validasi'];
    @endphp
    <div class="kartu muncul" style="--i:0">
        <div class="baris-judul"><h3>Sedang dikerjakan</h3><span class="muted">{{ $aktif->odp_name ?? $aktif->wonum }}</span></div>
        <div class="alur">
            <div class="garis"></div><div class="isi-garis" style="width:{{ $cur * 20 }}%"></div>
            <div class="grid">
                @foreach(array_values(\App\Models\Monitoring::ALUR) as $i => $n)
                    <div>
                        <div class="n {{ $i < $cur ? 'done' : ($i === $cur ? 'now' : '') }}">
                            @if($i < $cur)<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>
                            @else<span style="font-weight:700">{{ $i + 1 }}</span>@endif
                        </div>
                        <div class="l {{ $i === $cur ? 'now' : '' }}">{{ $n }}</div>
                    </div>
                @endforeach
            </div>
        </div>
        <a class="btn kecil-btn" href="{{ route($rute[$aktif->tahap_alur], $aktif) }}">{{ $aktif->tahap === 'validasi' ? 'Lihat status validasi' : 'Lanjutkan tugas ini' }}</a>
    </div>
    @endif
    </div>

    <div class="baris-judul" style="margin-top:22px">
        <h3 style="font-size:16px">Daftar Tugas</h3>
        <span class="live-pill" id="liveStatus"><i class="live-dot" aria-hidden="true"></i><span id="jumlahDaftar">{{ $tugas->count() }} tugas</span></span>
    </div>

    <div id="daftarTugas">
    @forelse($tugas as $i => $t)
        <div class="tugas muncul {{ $aktif && $aktif->id === $t->id ? 'aktif' : '' }}" style="--i:{{ $i + 1 }}" data-tugas-id="{{ $t->id }}">
            <div class="no">{{ $i + 1 }}</div>
            <div class="teks">
                <div class="odp">{{ $t->odp_name ?? '-' }}<span class="chip {{ $t->tahap_alur }}">{{ $t->tahap ? strtoupper($t->tahap_alur) : 'BELUM' }}</span></div>
                <div class="muted">{{ $t->wonum }} · STO {{ $t->sto ?? '-' }}@if($t->customer_name) · {{ \Illuminate\Support\Str::limit($t->customer_name, 18) }}@endif</div>
            </div>
            <div class="aksi">
                <a class="btn-k" href="{{ route('tugas.lokasi', $t) }}">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 10c0 7-9 12-9 12s-9-5-9-12a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>Lokasi</a>
                @if($t->tahap === null)
                    <form method="POST" action="{{ route('tugas.mulai', $t) }}">@csrf<button class="btn-k isi" style="width:100%">Mulai</button></form>
                @else
                    <a class="btn-k isi" href="{{ route(['lokasi' => 'tugas.lokasi', 'pre' => 'tugas.pre', 'validasi' => 'tugas.validasi'][$t->tahap_alur] ?? 'tugas.lokasi', $t) }}">{{ $t->tahap === 'validasi' ? 'Status' : 'Lanjut' }}</a>
                @endif
            </div>
        </div>
    @empty
        <div class="kartu kosong-list">
            <svg width="42" height="42" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2M9 3h6v4H9zM9 14l2 2 4-4"/></svg>
            <div><b>{{ $q !== '' ? 'Tidak ada hasil' : 'Belum ada tugas' }}</b></div>
            <div class="muted">{{ $q !== '' ? 'Coba kata kunci lain.' : 'Tugas yang dikirim HD akan langsung muncul di sini.' }}</div>
        </div>
    @endforelse
    </div>
</div>

@php
    $tahapAwal = $tugas->mapWithKeys(fn ($t) => [$t->id => $t->tahap_alur])->all();
@endphp
<script>
(function () {
    var INTERVAL = 8000;
    var urlBase = @json(route('tugas.data'));
    var queryQ = @json($q);
    var csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
    var alurKeys = @json(array_keys(\App\Models\Monitoring::ALUR));
    var alurNama = @json(array_values(\App\Models\Monitoring::ALUR));
    var statusMap = @json($tahapAwal);
    var daftarTerakhir = @json($tugasJson ?? []);
    var filterAktif = null;
    var idBaru = new Set();
    var sedang = false, stop = false, terakhirCek = Date.now(), timerNotif = null;

    var elBelum = document.getElementById('statBelum');
    var elJalan = document.getElementById('statJalan');
    var elSelesai = document.getElementById('statSelesai');
    var elBtnBelum = document.getElementById('btnStatBelum');
    var elBtnJalan = document.getElementById('btnStatJalan');
    var elPanelStat = document.getElementById('panelStat');
    var elPanelJudul = document.getElementById('panelStatJudul');
    var elPanelIsi = document.getElementById('panelStatIsi');
    var elBtnTutup = document.getElementById('btnTutupStat');
    var elAktif = document.getElementById('wadahAktif');
    var elDaftar = document.getElementById('daftarTugas');
    var elJumlah = document.getElementById('jumlahDaftar');
    var elNotif = document.getElementById('notifBaru');

    function svgEl(tag, attrs, children) {
        var el = document.createElementNS('http://www.w3.org/2000/svg', tag);
        Object.keys(attrs).forEach(function (k) { el.setAttribute(k, attrs[k]); });
        (children || []).forEach(function (c) { el.appendChild(c); });
        return el;
    }

    function buatEl(tag, cls, text) {
        var el = document.createElement(tag);
        if (cls) el.className = cls;
        if (text !== undefined && text !== null) el.textContent = text;
        return el;
    }

    function renderAktif(aktif) {
        elAktif.textContent = '';
        if (!aktif) return;

        var cur = alurKeys.indexOf(aktif.tahap_alur);
        if (cur < 0) cur = 0;

        var kartu = buatEl('div', 'kartu');
        var bj = buatEl('div', 'baris-judul');
        bj.appendChild(buatEl('h3', '', 'Sedang dikerjakan'));
        bj.appendChild(buatEl('span', 'muted', aktif.odp_name || aktif.wonum));
        kartu.appendChild(bj);

        var alur = buatEl('div', 'alur');
        alur.appendChild(buatEl('div', 'garis'));
        var isiGaris = buatEl('div', 'isi-garis');
        isiGaris.style.width = (cur * 20) + '%';
        alur.appendChild(isiGaris);

        var grid = buatEl('div', 'grid');
        alurNama.forEach(function (nama, i) {
            var col = buatEl('div');
            var dot = buatEl('div', 'n ' + (i < cur ? 'done' : (i === cur ? 'now' : '')));
            if (i < cur) {
                dot.appendChild(svgEl('svg', { width: '18', height: '18', viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', 'stroke-width': '2.6', 'stroke-linecap': 'round', 'stroke-linejoin': 'round', 'aria-hidden': 'true' }, [
                    svgEl('path', { d: 'M5 12.5l4.5 4.5L19 7.5' })
                ]));
            } else {
                var num = buatEl('span', '', String(i + 1));
                num.style.fontWeight = '700';
                dot.appendChild(num);
            }
            col.appendChild(dot);
            col.appendChild(buatEl('div', 'l' + (i === cur ? ' now' : ''), nama));
            grid.appendChild(col);
        });
        alur.appendChild(grid);
        kartu.appendChild(alur);

        var a = buatEl('a', 'btn kecil-btn', aktif.tahap === 'validasi' ? 'Lihat status validasi' : 'Lanjutkan tugas ini');
        a.href = aktif.url_lanjut;
        kartu.appendChild(a);
        elAktif.appendChild(kartu);
    }

    function renderDaftar(tugas, aktif) {
        elDaftar.textContent = '';
        elJumlah.textContent = tugas.length + ' tugas';

        if (!tugas.length) {
            var empty = buatEl('div', 'kartu kosong-list');
            empty.appendChild(svgEl('svg', { width: '42', height: '42', viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', 'stroke-width': '1.5', 'stroke-linecap': 'round', 'stroke-linejoin': 'round', 'aria-hidden': 'true' }, [
                svgEl('path', { d: 'M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2M9 3h6v4H9zM9 14l2 2 4-4' })
            ]));
            var bWrap = buatEl('div');
            bWrap.appendChild(buatEl('b', '', queryQ ? 'Tidak ada hasil' : 'Belum ada tugas'));
            empty.appendChild(bWrap);
            empty.appendChild(buatEl('div', 'muted', queryQ ? 'Coba kata kunci lain.' : 'Tugas yang dikirim HD akan langsung muncul di sini.'));
            elDaftar.appendChild(empty);
            return;
        }

        tugas.forEach(function (t, i) {
            var cls = 'tugas';
            if (aktif && aktif.id === t.id) cls += ' aktif';
            if (idBaru.has(t.id)) cls += ' baru';
            var card = buatEl('div', cls);
            card.setAttribute('data-tugas-id', String(t.id));

            card.appendChild(buatEl('div', 'no', String(i + 1)));

            var teks = buatEl('div', 'teks');
            var odp = buatEl('div', 'odp', t.odp_name || '-');
            var chipCls = 'chip' + (t.tahap_alur ? ' ' + t.tahap_alur : '');
            odp.appendChild(buatEl('span', chipCls, t.tahap ? String(t.tahap_alur).toUpperCase() : 'BELUM'));
            teks.appendChild(odp);

            var info = t.wonum + ' · STO ' + (t.sto || '-');
            if (t.customer_singkat) info += ' · ' + t.customer_singkat;
            teks.appendChild(buatEl('div', 'muted', info));
            card.appendChild(teks);

            var aksi = buatEl('div', 'aksi');
            var lok = buatEl('a', 'btn-k');
            lok.href = t.url_lokasi;
            lok.appendChild(svgEl('svg', { width: '15', height: '15', viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', 'stroke-width': '2', 'stroke-linecap': 'round', 'stroke-linejoin': 'round', 'aria-hidden': 'true' }, [
                svgEl('path', { d: 'M21 10c0 7-9 12-9 12s-9-5-9-12a9 9 0 0 1 18 0z' }),
                svgEl('circle', { cx: '12', cy: '10', r: '3' })
            ]));
            lok.appendChild(document.createTextNode('Lokasi'));
            aksi.appendChild(lok);

            if (t.tahap === null) {
                var f = buatEl('form');
                f.method = 'POST';
                f.action = t.url_mulai;
                var tok = buatEl('input');
                tok.type = 'hidden';
                tok.name = '_token';
                tok.value = csrf;
                f.appendChild(tok);
                var btn = buatEl('button', 'btn-k isi', 'Mulai');
                btn.type = 'submit';
                btn.style.width = '100%';
                f.appendChild(btn);
                aksi.appendChild(f);
            } else {
                var ljt = buatEl('a', 'btn-k isi', t.tahap === 'validasi' ? 'Status' : 'Lanjut');
                ljt.href = t.url_lanjut;
                aksi.appendChild(ljt);
            }

            card.appendChild(aksi);
            elDaftar.appendChild(card);
        });
    }

    function tampilNotif(pesan) {
        if (!elNotif) return;
        elNotif.textContent = pesan;
        elNotif.hidden = false;
        clearTimeout(timerNotif);
        timerNotif = setTimeout(function () { elNotif.hidden = true; }, 10000);
        try { if (navigator.vibrate) navigator.vibrate([120, 60, 120]); } catch (e) {}
    }

    function periksa() {
        if (stop || sedang || document.hidden) return;
        sedang = true;
        terakhirCek = Date.now();
        var url = urlBase + (queryQ ? '?q=' + encodeURIComponent(queryQ) : '');

        fetch(url, {
            method: 'GET',
            credentials: 'same-origin',
            cache: 'no-store',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function (res) {
            if (res.status === 401 || res.status === 419 || res.status === 403) {
                stop = true;
                return null;
            }
            if (!res.ok) return null;
            return res.json();
        }).then(function (data) {
            if (!data || !data.stat || !Array.isArray(data.tugas)) return;

            var baruMasuk = [];
            var dikembalikan = [];
            var mapBaru = {};
            idBaru.clear();

            data.tugas.forEach(function (t) {
                mapBaru[t.id] = t.tahap_alur;
                if (!Object.prototype.hasOwnProperty.call(statusMap, t.id)) {
                    baruMasuk.push(t.wonum);
                    idBaru.add(t.id);
                } else if (statusMap[t.id] === 'validasi' && t.tahap_alur === 'pre') {
                    dikembalikan.push(t.wonum);
                    idBaru.add(t.id);
                }
            });
            statusMap = mapBaru;
            daftarTerakhir = data.tugas;

            elBelum.textContent = data.stat.belum;
            elJalan.textContent = data.stat.jalan;
            elSelesai.textContent = data.stat.selesai;
            renderAktif(data.aktif);
            renderDaftar(data.tugas, data.aktif);
            if (filterAktif) renderPanelStat(filterAktif);

            if (baruMasuk.length) {
                tampilNotif('Tugas baru masuk: ' + baruMasuk.slice(0, 3).join(', ') + (baruMasuk.length > 3 ? ' (+' + (baruMasuk.length - 3) + ')' : ''));
            } else if (dikembalikan.length) {
                tampilNotif('Tugas dikembalikan saat validasi: ' + dikembalikan.join(', '));
            }
        }).catch(function () {
            // Biarkan senyap saat jaringan putus sementara; polling berikutnya akan mencoba lagi.
        }).finally(function () {
            sedang = false;
        });
    }

    function renderPanelStat(filter) {
        if (!elPanelStat || !elPanelIsi || !elPanelJudul) return;
        var items = daftarTerakhir.filter(function (t) {
            return filter === 'belum' ? t.tahap === null : t.tahap !== null;
        });

        elPanelJudul.textContent = (filter === 'belum' ? 'Belum mulai' : 'Sedang dikerjakan') + ' (' + items.length + ')';
        elPanelIsi.textContent = '';

        if (!items.length) {
            elPanelIsi.appendChild(buatEl('div', 'stat-kosong',
                filter === 'belum'
                    ? 'Tidak ada tugas yang belum dimulai.'
                    : 'Belum ada tugas yang sedang dikerjakan.'));
            return;
        }

        items.forEach(function (t) {
            var row = buatEl('div', 'stat-item');
            var teks = buatEl('div', 'teks');
            var odp = buatEl('div', 'odp', t.odp_name || '-');
            var chipCls = 'chip' + (t.tahap_alur ? ' ' + t.tahap_alur : '');
            odp.appendChild(buatEl('span', chipCls, t.tahap ? String(t.tahap_alur).toUpperCase() : 'BELUM'));
            teks.appendChild(odp);

            var sub = t.wonum + ' · STO ' + (t.sto || '-');
            if (t.customer_singkat) sub += ' · ' + t.customer_singkat;
            teks.appendChild(buatEl('div', 'muted', sub));
            row.appendChild(teks);

            if (t.tahap === null) {
                var f = buatEl('form');
                f.method = 'POST';
                f.action = t.url_mulai;
                var tok = buatEl('input');
                tok.type = 'hidden';
                tok.name = '_token';
                tok.value = csrf;
                f.appendChild(tok);
                var btn = buatEl('button', 'btn-k isi', 'Mulai');
                btn.type = 'submit';
                f.appendChild(btn);
                row.appendChild(f);
            } else {
                var ljt = buatEl('a', 'btn-k isi', t.tahap === 'validasi' ? 'Status' : 'Lanjut');
                ljt.href = t.url_lanjut;
                row.appendChild(ljt);
            }
            elPanelIsi.appendChild(row);
        });
    }

    function setFilterStat(filter) {
        if (filter && filterAktif === filter) filter = null;
        filterAktif = filter;
        if (elBtnBelum) {
            elBtnBelum.classList.toggle('dipilih', filter === 'belum');
            elBtnBelum.setAttribute('aria-expanded', filter === 'belum' ? 'true' : 'false');
        }
        if (elBtnJalan) {
            elBtnJalan.classList.toggle('dipilih', filter === 'jalan');
            elBtnJalan.setAttribute('aria-expanded', filter === 'jalan' ? 'true' : 'false');
        }
        if (!elPanelStat) return;
        if (!filter) {
            elPanelStat.hidden = true;
            return;
        }
        renderPanelStat(filter);
        elPanelStat.hidden = false;
    }

    if (elBtnBelum) elBtnBelum.addEventListener('click', function () { setFilterStat('belum'); });
    if (elBtnJalan) elBtnJalan.addEventListener('click', function () { setFilterStat('jalan'); });
    if (elBtnTutup) elBtnTutup.addEventListener('click', function () { setFilterStat(null); });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && filterAktif) setFilterStat(null);
    });

    setInterval(periksa, INTERVAL);
    document.addEventListener('visibilitychange', function () {
        if (!document.hidden && Date.now() - terakhirCek > 2000) periksa();
    });
    window.addEventListener('focus', function () {
        if (Date.now() - terakhirCek > 2000) periksa();
    });
    window.addEventListener('pageshow', function (e) {
        if (e.persisted) periksa();
    });
})();
</script>
@endsection
