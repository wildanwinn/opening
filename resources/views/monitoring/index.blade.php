@extends('layouts.app')
@section('judul', 'Data Monitoring')

@push('skrip')
<link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.bootstrap5.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>

<style>
    .panel-utama { width: 100%; overflow-x: auto; }
    .tabel-monitoring td, .tabel-monitoring th { white-space: nowrap; }
    .tabel-monitoring tr:last-child td { border-bottom: none; }

    /* Tom Select diselaraskan ke token tema */
    .ts-wrapper .ts-control {
        background-color: var(--bg-card);
        border: 1px solid var(--border);
        color: var(--teks);
        border-radius: var(--radius-md);
        padding: .4rem .75rem;
        font-size: .85rem;
        min-height: 38px;
    }
    .ts-wrapper.focus .ts-control {
        border-color: var(--primary);
        box-shadow: 0 0 0 3px color-mix(in srgb, var(--primary) 20%, transparent);
    }
    .ts-wrapper .ts-control input { color: var(--teks); font-size: .85rem; }
    .ts-wrapper .ts-control input::placeholder { color: var(--teks-mute); }
    .ts-wrapper .ts-control .item { color: var(--teks); background: transparent; border: none; padding: 0; }
    .ts-dropdown {
        background-color: var(--bg-panel);
        border: 1px solid var(--border);
        color: var(--teks);
        border-radius: var(--radius-md);
        box-shadow: var(--shadow-pop);
    }
    .ts-dropdown .option { color: var(--teks); font-size: .85rem; padding: .5rem .75rem; }
    .ts-dropdown .option:hover, .ts-dropdown .option.active { background-color: var(--bg-hover); color: var(--primary); }
    .ts-dropdown .option.selected { background-color: var(--primary-soft); color: var(--primary); }
    .ts-dropdown .no-results { color: var(--teks-mute); font-size: .82rem; padding: .6rem .75rem; }
    .ts-wrapper.single .ts-control::after { border-color: var(--teks-mute) transparent transparent transparent; }
    .ts-wrapper.single.input-active .ts-control::after { border-color: transparent transparent var(--teks-mute) transparent; }
</style>
@endpush

@section('konten')
<div class="container-fluid px-0">
    <div class="panel-utama p-4">

        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
            <h5 class="mb-0 fw-bold" style="color: var(--teks);">Data Monitoring</h5>
            <small style="color: var(--teks-mute);">
                Total: {{ number_format($dataMonitoring->total()) }} order
                · <strong style="color: var(--teks);">{{ number_format($totalCocokOdp) }}</strong> terhubung ODP
            </small>
        </div>

        <form action="{{ route('monitoring.index') }}" method="GET" class="row g-2 mb-4 align-items-center">
            <div class="col-12 col-md-3">
                <input type="text" name="cari" value="{{ request('cari') }}"
                       class="form-control form-control-sm"
                       placeholder="Cari WONUM / SC Order / Pelanggan / ODP"
                       style="height: 38px;">
            </div>
            <div class="col-12 col-md-2">
                <select name="sto" id="comboSto">
                    <option value="">-- Semua STO --</option>
                    @foreach($daftarSto as $s)
                        <option value="{{ $s->kode_sto }}" @selected(request('sto') === $s->kode_sto)>
                            {{ $s->kode_sto }} — {{ $s->nama_sto }} ({{ $s->wilayah }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-2">
                <select name="status" id="comboStatus">
                    <option value="">-- Semua Status --</option>
                    @foreach($daftarStatus as $kode => $label)
                        <option value="{{ $kode }}" @selected(request('status') === $kode)>
                            {{ $label }} ({{ $kode }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <select name="tsel" class="form-select form-select-sm" style="height: 38px;" aria-label="Filter TSEL">
                    <option value="">Semua (TSEL &amp; non)</option>
                    <option value="ya" @selected(request('tsel') === 'ya')>Hanya TSEL</option>
                    <option value="tidak" @selected(request('tsel') === 'tidak')>Hanya non TSEL</option>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <select name="odp" class="form-select form-select-sm" style="height: 38px;" aria-label="Filter ODP">
                    <option value="">Semua ODP</option>
                    <option value="cocok" @selected(request('odp') === 'cocok')>Terhubung ODP &amp; Lat/Long</option>
                    <option value="ada" @selected(request('odp') === 'ada')>Ada Nama ODP</option>
                    <option value="kosong" @selected(request('odp') === 'kosong')>Belum Ada ODP</option>
                </select>
            </div>
            <div class="col-12 col-md-1 d-flex gap-1">
                <button type="submit" class="btn btn-danger btn-sm flex-grow-1" style="height: 38px;">
                    <i class="bi bi-search"></i>
                </button>
                @if(request()->hasAny(['sto', 'status', 'cari', 'tsel', 'odp']))
                    <a href="{{ route('monitoring.index') }}" class="btn btn-outline-secondary btn-sm"
                       style="height: 38px;" title="Reset">
                        <i class="bi bi-x-lg"></i>
                    </a>
                @endif
            </div>
        </form>

        <div class="table-responsive">
            <table class="tabel-monitoring">
                <thead>
                    <tr>
                        <th>WONUM</th>
                        <th>STO</th>
                        <th>ODP</th>
                        <th>LAT ODP</th>
                        <th>LONG ODP</th>
                        <th>CUSTOMER_NAME</th>
                        <th>PACKAGE_NAME</th>
                        <th>Teknisi</th>
                        <th>Status (BIMA)</th>
                        <th>TSEL</th>
                        <th>Tanggal</th>
                        <th>SCORDERNO</th>
                        <th>SERVICENUM</th>
                        <th>LATITUDE_INS</th>
                        <th>LONGITUDE_INS</th>
                        <th>TGL_MANJA</th>
                        <th>CHIEF_CODE</th>
                        <th>STATUSDATE</th>
                        <th>ENGINEERMEMO</th>
                        <th>ERRORCODE_AKHIR</th>
                        <th>SUBERRORCODE_AKHIR</th>
                        <th>FLAG_HOMEPASSID</th>
                        <th>LONG_INST_UT</th>
                        <th>LAT_INST_UT</th>
                        <th>DURASI_TTI</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($dataMonitoring as $row)
                    <tr>
                        <td class="kode-mono">{{ $row->wonum }}</td>
                        <td>{{ $row->sto ?? '-' }}</td>
                        <td>{{ $row->odp->nama_odp ?? $row->odp_name ?? '-' }}</td>
                        {{-- LAT/LONG ODP diambil dari master ODP (seperti VLOOKUP di Excel); #N/A = ODP belum ada di master ODP --}}
                        @php
                            $latOdp  = $row->odp?->latitude  !== null ? rtrim(rtrim($row->odp->latitude, '0'), '.')  : null;
                            $longOdp = $row->odp?->longitude !== null ? rtrim(rtrim($row->odp->longitude, '0'), '.') : null;
                        @endphp
                        <td>{!! $latOdp  ?? ($row->odp_name ? '<span style="color: var(--teks-mute);">#N/A</span>' : '-') !!}</td>
                        <td>{!! $longOdp ?? ($row->odp_name ? '<span style="color: var(--teks-mute);">#N/A</span>' : '-') !!}</td>
                        <td>{{ $row->customer_name ?? '-' }}</td>
                        <td>{{ $row->package_name ?? '-' }}</td>
                        <td>
                            @if($row->chief_name)
                                {{ strtoupper($row->chief_name) }}
                            @else
                                <span style="color: var(--teks-mute); font-style: italic;">Belum di-assign</span>
                            @endif
                        </td>
                        <td>
                            @php $st = $row->status_tampil; @endphp
                            <span class="badge-status badge-{{ $st ?? 'CANCLWORK' }}">{{ $st ?? 'UNKNOWN' }}</span>
                            @if($row->diteruskan_ke_tsel)
                                <span class="badge text-bg-info ms-1" title="{{ $row->corlap_catatan ?: 'Diverifikasi Corlap' }}">Eskalasi TSEL</span>
                            @elseif($row->corlap_status === 'menunggu')
                                <span class="badge text-bg-warning ms-1">Menunggu Corlap</span>
                            @endif
                        </td>
                        <td style="white-space: nowrap;">
                            @if($row->tsel)
                                <span class="badge-status badge-tsel" title="Order ID TSEL">TSEL</span>
                                <span class="kode-mono" style="font-size:.76rem; color: var(--teks-mute);">{{ $row->tsel->order_id_tsel }}</span>
                            @else
                                <span style="color: var(--teks-mute); font-size:.82rem;">Non TSEL</span>
                            @endif
                        </td>
                        <td style="color: var(--teks-mute); font-size:.82rem;">
                            {{ $row->datecreated?->format('d/m/Y H:i') ?? '-' }}
                        </td>
                        {{-- kolom tambahan = header kuning Excel DATA MASTER --}}
                        <td class="kode-mono">{{ $row->scorderno ?? '-' }}</td>
                        <td>{{ $row->servicenum ?? '-' }}</td>
                        <td>{{ $row->latitude_ins ?? '-' }}</td>
                        <td>{{ $row->longitude_ins ?? '-' }}</td>
                        <td style="color: var(--teks-mute); font-size:.82rem;">{{ $row->tgl_manja?->format('d/m/Y H:i') ?? '-' }}</td>
                        <td>{{ $row->chief_code ?? '-' }}</td>
                        <td style="color: var(--teks-mute); font-size:.82rem;">{{ $row->statusdate?->format('d/m/Y H:i') ?? '-' }}</td>
                        <td style="min-width: 220px; white-space: normal; font-size:.82rem;">{{ $row->engineermemo ? \Illuminate\Support\Str::limit($row->engineermemo, 80) : '-' }}</td>
                        <td>{{ $row->errorcode_akhir ?? '-' }}</td>
                        <td>{{ $row->suberrorcode_akhir ?? '-' }}</td>
                        <td>{{ $row->homepass_id ?? '-' }}</td>
                        <td>{{ $row->long_inst_ut ?? '-' }}</td>
                        <td>{{ $row->lat_inst_ut ?? '-' }}</td>
                        <td>{{ $row->durasi_tti ?? '-' }}</td>
                        <td class="text-end" style="white-space: nowrap;">
                            @if($bisaKirim)
                                <button type="button" class="btn btn-danger btn-sm"
                                        @disabled($row->tahap !== null || ! $row->bisaDikirim())
                                        title="{{ ! $row->bisaDikirim() ? 'Belum ada ODP, tidak bisa dikirim' : ($row->tahap !== null ? 'Sudah dikerjakan teknisi' : ($row->chief_name ? 'Kirim ulang ke teknisi lain' : 'Kirim tugas ke teknisi')) }}"
                                        data-send-url="{{ route('monitoring.assign', $row) }}"
                                        data-send-wo="{{ $row->wonum }}" data-send-sto="{{ $row->sto }}"
                                        data-send-nama="{{ $row->chief_name }}">
                                    <i class="bi bi-send"></i> Send
                                </button>
                            @endif
                            <button type="button" class="btn btn-outline-secondary btn-sm"
                                    data-edit-url="{{ route('monitoring.show', $row) }}">
                                <i class="bi bi-pencil-square"></i> Edit Data
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="26" class="text-center py-4" style="color: var(--teks-mute);">
                            Belum ada data monitoring.
                            @if(request()->hasAny(['sto', 'status', 'cari', 'tsel', 'odp']))
                                <br>
                                <a href="{{ route('monitoring.index') }}" class="btn btn-sm btn-outline-secondary mt-2">
                                    Reset Filter
                                </a>
                            @endif
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        @if($dataMonitoring->hasPages())
            <div class="mt-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <small style="color: var(--teks-mute);">
                    Menampilkan {{ $dataMonitoring->firstItem() }}–{{ $dataMonitoring->lastItem() }}
                    dari {{ $dataMonitoring->total() }} data
                </small>
                <div>{{ $dataMonitoring->links() }}</div>
            </div>
        @endif
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        new TomSelect('#comboSto', {
            placeholder: 'Cari STO...',
            allowEmptyOption: true,
            maxOptions: 100,
            sortField: { field: 'text', direction: 'asc' },
            render: {
                no_results: function(data, escape) {
                    return '<div class="no-results">STO "' + escape(data.input) + '" tidak ditemukan</div>';
                }
            }
        });

        new TomSelect('#comboStatus', {
            placeholder: 'Cari Status...',
            allowEmptyOption: true,
            maxOptions: 100,
            render: {
                no_results: function(data, escape) {
                    return '<div class="no-results">Status "' + escape(data.input) + '" tidak ditemukan</div>';
                }
            }
        });
    });
</script>
@if($bisaKirim)
    @include('partials.modal-send', ['daftarTeknisi' => $daftarTeknisi])
@endif

<div class="modal fade" id="modalEditData" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-fullscreen modal-dialog-scrollable">
        <div class="modal-content" id="isiModalEdit"></div>
    </div>
</div>

@push('skrip')
<style>
    /* Popup Edit Data: layar penuh, warna ikut tema (sebelumnya teks pucat karena latar putih) */
    #modalEditData .modal-content { background: var(--bg-panel); color: var(--teks); border: 0; border-radius: 0; }
    #modalEditData .modal-header, #modalEditData .modal-footer { border-color: var(--border); padding-left: 2rem; padding-right: 2rem; }
    #modalEditData .modal-body { padding: 1.5rem 2rem; }
    #modalEditData .isi-edit { max-width: 1500px; margin: 0 auto; }
    #modalEditData .modal-title { color: var(--teks); }
    html[data-tema="dark"] #modalEditData .btn-close { filter: invert(1); }
    #modalEditData .form-control:disabled { background-color: var(--bg-hover) !important; color: var(--teks) !important; opacity: .9; }
    .badge-kosong { font-size: .68rem; font-weight: 700; padding: .1rem .5rem; border-radius: 999px;
                    background: color-mix(in srgb, var(--primary) 16%, transparent); color: var(--primary); margin-left: .35rem; }
    .isi-kosong { border-color: var(--primary) !important; }
    .form-control:disabled, .form-select:disabled { opacity: .75; cursor: not-allowed; }
</style>
<script>
(function () {
    const elModal = document.getElementById('modalEditData');
    const isi     = document.getElementById('isiModalEdit');
    const modal   = new bootstrap.Modal(elModal);
    const XHR     = { 'X-Requested-With': 'XMLHttpRequest' };

    document.addEventListener('click', function (e) {
        const tombol = e.target.closest('[data-edit-url]');
        if (!tombol) return;
        e.preventDefault();

        isi.innerHTML = '<div class="modal-body text-center py-5"><div class="spinner-border text-danger" role="status"></div>'
                      + '<div class="mt-3" style="color: var(--teks-mute);">Memuat data…</div></div>';
        modal.show();

        fetch(tombol.dataset.editUrl, { headers: XHR })
            .then(r => { if (!r.ok) throw r; return r.text(); })
            .then(html => { isi.innerHTML = html; })
            .catch(() => {
                isi.innerHTML = '<div class="modal-body py-4 text-center">Data tidak bisa dimuat (mungkin kamu tidak punya akses ke order ini).</div>'
                              + '<div class="modal-footer"><button class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Tutup</button></div>';
            });
    });

    elModal.addEventListener('submit', async function (e) {
        const form = e.target;
        if (form.id !== 'formEditData') return;
        e.preventDefault();

        const pesan  = document.getElementById('pesanEdit');
        const simpan = document.querySelector('button[type="submit"][form="formEditData"]');
        pesan.classList.add('d-none');
        if (simpan) simpan.disabled = true;

        try {
            const res  = await fetch(form.action, {
                method: 'POST', body: new FormData(form),
                headers: Object.assign({ 'Accept': 'application/json' }, XHR)
            });
            const json = await res.json().catch(() => ({}));

            if (res.ok) {
                modal.hide();
                Swal.fire({ icon: 'success', title: json.pesan || 'Tersimpan', timer: 1300, showConfirmButton: false })
                    .then(() => location.reload());
                return;
            }

            const galat = json.errors ? Object.values(json.errors)[0][0] : (json.message || 'Gagal menyimpan.');
            pesan.textContent = galat;
            pesan.classList.remove('d-none');
            elModal.querySelector('.modal-body').scrollTo({ top: 0, behavior: 'smooth' });
        } catch (err) {
            pesan.textContent = 'Koneksi bermasalah. Coba lagi.';
            pesan.classList.remove('d-none');
        } finally {
            if (simpan) simpan.disabled = false;
        }
    });
})();
</script>
@endpush

@endsection