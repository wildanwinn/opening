<div class="modal fade" id="modalSend" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" id="formSend" class="modal-content" style="background: var(--bg-panel); color: var(--teks); border: 1px solid var(--border); border-radius: 18px;">
            @csrf
            <div class="modal-header" style="border-color: var(--border);">
                <h6 class="modal-title fw-bold">Kirim tugas ke teknisi</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="mb-2" style="font-size:.85rem; color: var(--teks-mute);">
                    Order <strong id="sendWo" style="color: var(--teks); font-family: monospace;"></strong>
                    <span id="sendSaatIni"></span>
                </div>
                <label for="sendTeknisi" class="form-label" style="font-size:.85rem;">Pilih teknisi</label>
                <select name="teknisi_id" id="sendTeknisi" class="form-select" required>
                    <option value="">-- Pilih teknisi --</option>
                    @foreach($daftarTeknisi as $t)
                        <option value="{{ $t->id }}" data-sto="{{ $t->sto?->kode_sto }}">{{ $t->nama }}{{ $t->sto ? ' — STO ' . $t->sto->kode_sto : '' }}</option>
                    @endforeach
                </select>
                <div class="form-text" style="color: var(--teks-mute);">Teknisi akan langsung menerima tugas ini secara realtime di aplikasi mobile (/tugas). Teknisi dengan STO yang sama dengan order ditampilkan lebih dulu.</div>
            </div>
            <div class="modal-footer" style="border-color: var(--border);">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-danger btn-sm px-3"><i class="bi bi-send"></i> Kirim</button>
            </div>
        </form>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const el = document.getElementById('modalSend');
    if (!el || typeof bootstrap === 'undefined') return;
    const modal = new bootstrap.Modal(el);
    const sel = document.getElementById('sendTeknisi');
    document.addEventListener('click', function (e) {
        const b = e.target.closest('[data-send-url]');
        if (!b || b.disabled) return;
        document.getElementById('formSend').action = b.dataset.sendUrl;
        document.getElementById('sendWo').textContent = b.dataset.sendWo;
        document.getElementById('sendSaatIni').textContent = b.dataset.sendNama ? '(saat ini: ' + b.dataset.sendNama + ')' : '(belum ada teknisi)';
        const sto = b.dataset.sendSto;
        Array.from(sel.options).filter(o => o.value).sort((a, c) =>
            (c.dataset.sto === sto) - (a.dataset.sto === sto) || a.text.localeCompare(c.text)
        ).forEach(o => sel.appendChild(o));
        sel.value = '';
        modal.show();
    });
});
</script>
