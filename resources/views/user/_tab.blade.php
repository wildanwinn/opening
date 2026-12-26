{{-- Tab Manajemen User: Semua User | Teknisi | Session Log --}}
<div class="tab-user">
    <a href="{{ route('user.index') }}" class="{{ request()->routeIs('user.*') ? 'aktif' : '' }}"><i class="bi bi-person-badge me-1"></i> Semua User</a>
    <a href="{{ route('teknisi.index') }}" class="{{ request()->routeIs('teknisi.*') ? 'aktif' : '' }}"><i class="bi bi-people me-1"></i> Data Teknisi</a>
    <a href="{{ route('session.index') }}" class="{{ request()->routeIs('session.*') ? 'aktif' : '' }}"><i class="bi bi-shield-lock me-1"></i> Session Log</a>
</div>
