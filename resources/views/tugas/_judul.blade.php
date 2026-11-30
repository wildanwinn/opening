<div class="atas">
    <a href="{{ $kembali ?? route('tugas.index') }}" class="ib solid" aria-label="Kembali">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg>
    </a>
    <div style="flex:1;min-width:0">
        <h1>{{ $judul }}</h1>
        <div class="muted">{{ $m->wonum }} · {{ $m->odp_name ?? 'ODP -' }}</div>
    </div>
    @include('tugas._ikon')
</div>
@php
    $nama = array_values(\App\Models\Monitoring::ALUR);
    // Indeks langkah yang sedang berjalan; 'selesai' menandai semua langkah.
    $cur  = $langkah ?? (array_search($m->tahap_alur ?? 'mulai', array_keys(\App\Models\Monitoring::ALUR), true) ?: 0);
@endphp
<div class="mini">
    @foreach($nama as $i => $n)
        <div><i class="{{ $i <= $cur ? 'on' : '' }}"></i><span class="{{ $i === $cur ? 'now' : '' }}">{{ $n }}{{ $i < $cur ? ' ✓' : '' }}</span></div>
    @endforeach
</div>
@include('tugas._alert')
