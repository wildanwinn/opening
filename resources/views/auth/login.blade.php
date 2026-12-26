@extends('layouts.app')
@section('judul', 'Login')

@push('head')
<style>
    /* Critical splash CSS di <head> agar tidak sempat berkedip tanpa gaya */
    #splash {
        position: fixed; inset: 0; z-index: 3000; overflow: hidden;
        display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 1rem;
        background: radial-gradient(circle at 50% 40%, #ffffff 0%, #fff4f4 60%, #ffe3e5 100%);
        transition: opacity .5s ease, visibility .5s ease;
    }
    #splash.selesai { opacity: 0; visibility: hidden; }
    #splash .splash-maskot {
        width: min(760px, 120vw); max-width: none; height: auto; margin: -70px 0 -50px; mix-blend-mode: multiply;
        animation: splash-masuk .7s cubic-bezier(.2,1.3,.4,1) both, splash-melayang 2.2s ease-in-out .7s infinite;
    }
    #splash .splash-nama {
        font-family: 'Plus Jakarta Sans', 'Segoe UI', system-ui, sans-serif;
        font-weight: 800; font-size: 1.5rem; letter-spacing: .04em; color: #C81E30; margin: 0;
    }
    #splash .splash-bar { width: min(260px, 60vw); height: 6px; border-radius: 99px; background: rgba(200,30,48,.16); overflow: hidden; }
    #splash .splash-bar span { display: block; height: 100%; width: 0; border-radius: 99px; background: #C81E30; animation: splash-isi var(--splash-durasi, 2.8s) ease-in-out forwards; }
    #splash .splash-teks { font-size: .82rem; color: #655457; margin: 0; font-family: 'Plus Jakarta Sans', 'Segoe UI', system-ui, sans-serif; }
    @keyframes splash-masuk { from { opacity: 0; transform: translateY(20px) scale(.9); } to { opacity: 1; transform: none; } }
    @keyframes splash-melayang { 0%,100% { transform: translateY(0); } 50% { transform: translateY(-10px); } }
    @keyframes splash-isi { 0% { width: 0; } 60% { width: 72%; } 100% { width: 100%; } }
    @media (prefers-reduced-motion: reduce) { #splash .splash-maskot { animation: none; } }

    .input-berikon { position: relative; }
    .input-berikon i.ikon-kiri {
        position: absolute; left: 14px; top: 50%; transform: translateY(-50%);
        color: #655457; transition: color .15s ease; pointer-events: none;
    }
    .input-berikon input {
        padding-left: 42px; padding-top: .65rem; padding-bottom: .65rem;
    }
    .toggle-password {
        position: absolute; right: 12px; top: 50%; transform: translateY(-50%);
        width: 32px; height: 32px; display: grid; place-items: center;
        color: #655457; cursor: pointer; background: none; border: 0; padding: 0; border-radius: 6px;
    }
    .btn-login-gradient {
        padding: .72rem; letter-spacing: .01em;
    }
</style>
@endpush

@section('konten')
<div id="splash" role="status" aria-live="polite">
    <img src="{{ asset('images/maskot-telkom.png') }}" alt="" class="splash-maskot">
    <p class="splash-nama">OPENING</p>
    <div class="splash-bar"><span></span></div>
    <p class="splash-teks">Memuat…</p>
</div>
<script>
    // Splash hanya tampil sekali per sesi browser (tidak muncul lagi saat login gagal / halaman dimuat ulang).
    (function () {
        var el = document.getElementById('splash');
        try { if (sessionStorage.getItem('splash_dilihat')) { el.remove(); } } catch (e) {}
    })();
</script>
<div class="row justify-content-center align-items-center m-0" style="min-height: 100vh;">
    <div class="col-11 col-sm-8 col-md-5 col-lg-4 py-4">
        <div class="card kartu-login p-2">
            <div class="card-body p-4">

                <div class="text-center mb-3">
                    <img src="{{ asset('images/logo-opera.png') }}" alt="Logo OPERA" style="width: 76px; height: 76px; object-fit: contain;">
                </div>

                <div class="text-center mb-4">
                    <h4 class="mb-1">OPENING</h4>
                    <p class="text-muted small mb-0">Operasional Provisioning · Branch Pekalongan</p>
                </div>

                @if($errors->any())
                    <div class="alert alert-danger py-2 small" role="alert">
                        <i class="bi bi-exclamation-circle-fill me-1"></i>{{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('login') }}">
                    @csrf

                    <div class="mb-3">
                        <label for="inputNik" class="form-label small fw-semibold">NIK</label>
                        <div class="input-berikon">
                            <i class="bi bi-person-fill ikon-kiri"></i>
                            <input type="text" name="nik" id="inputNik" value="{{ old('nik') }}"
                                   class="form-control" autofocus required placeholder="Masukkan NIK">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="inputPassword" class="form-label small fw-semibold">Password</label>
                        <div class="input-berikon">
                            <i class="bi bi-lock-fill ikon-kiri"></i>
                            <input type="password" name="password" id="inputPassword"
                                   class="form-control" required placeholder="Masukkan password" style="padding-right: 44px;">
                            <button type="button" class="toggle-password" onclick="toggleLihatPassword()" aria-label="Tampilkan atau sembunyikan password">
                                <i class="bi bi-eye-fill" id="ikonMata"></i>
                            </button>
                        </div>
                    </div>

                    <div class="form-check mb-4">
                        <input type="checkbox" name="remember" id="remember" class="form-check-input">
                        <label for="remember" class="form-check-label small text-muted">Ingat saya</label>
                    </div>

                    <button type="submit" class="btn btn-login-gradient w-100">
                        <i class="bi bi-box-arrow-in-right me-1"></i> Login
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    function toggleLihatPassword() {
        const input = document.getElementById('inputPassword');
        const ikon = document.getElementById('ikonMata');
        if (input.type === 'password') {
            input.type = 'text';
            ikon.classList.remove('bi-eye-fill');
            ikon.classList.add('bi-eye-slash-fill');
        } else {
            input.type = 'password';
            ikon.classList.remove('bi-eye-slash-fill');
            ikon.classList.add('bi-eye-fill');
        }
    }
</script>
<script>
    (function () {
        var el = document.getElementById('splash');
        if (!el) return;
        var durasi = window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 600 : 2800;
        el.style.setProperty('--splash-durasi', durasi + 'ms');
        setTimeout(function () {
            el.classList.add('selesai');
            try { sessionStorage.setItem('splash_dilihat', '1'); } catch (e) {}
            setTimeout(function () { el.remove(); }, 700);
        }, durasi + 200);
    })();
</script>
@endsection
