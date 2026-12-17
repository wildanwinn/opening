<?php

namespace Tests\Feature;

use App\Models\Monitoring;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ValidasiTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $nik, string $role): User
    {
        return User::create(['nik' => $nik, 'nama' => strtoupper($role) . $nik, 'kode_teknisi' => $role === 'teknisi' ? 'T01' : null, 'password' => 'x', 'role' => $role]);
    }

    private function order(User $hd, string $wonum = 'WO-V'): Monitoring
    {
        return Monitoring::create(['wonum' => $wonum, 'odp_name' => 'ODP-1', 'chief_code' => 'T01', 'tahap' => 'validasi', 'status' => 'CONTWORK', 'diambil_oleh' => $hd->id, 'kendala_dinyatakan_pada' => now()]);
    }

    public function test_hd_hanya_melihat_order_miliknya_dan_admin_melihat_semua(): void
    {
        [$hd1, $hd2, $admin] = [$this->user('1', 'hd'), $this->user('2', 'hd'), $this->user('3', 'admin')];
        $m = $this->order($hd1);

        $this->actingAs($hd1)->get('/validasi')->assertOk()->assertSee('WO-V');
        $this->actingAs($hd1)->get("/validasi/{$m->id}")->assertOk()->assertSee('ODP TERBUKA');
        $this->actingAs($hd2)->get('/validasi')->assertOk()->assertDontSee('WO-V');
        $this->actingAs($hd2)->get("/validasi/{$m->id}")->assertForbidden();
        $this->actingAs($hd2)->post("/validasi/{$m->id}/setujui")->assertForbidden();
        $this->actingAs($admin)->get('/validasi')->assertSee('WO-V');
        $this->actingAs($this->user('4', 'teknisi'))->get('/validasi')->assertForbidden();
    }

    public function test_setujui_menyelesaikan_order_dan_tidak_bisa_dobel(): void
    {
        $hd = $this->user('1', 'hd');
        $m = $this->order($hd);

        $this->actingAs($hd)->post("/validasi/{$m->id}/setujui")->assertSessionHas('sukses');
        $m->refresh();
        $this->assertSame(['COMPWORK', 'selesai'], [$m->status, $m->tahap]);
        $this->assertSame($hd->id, (int) $m->divalidasi_oleh);

        $this->actingAs($hd)->post("/validasi/{$m->id}/tolak", ['catatan_validasi' => 'telat'])->assertSessionHas('error');
        $this->assertSame('selesai', $m->fresh()->tahap);
    }

    public function test_tolak_wajib_alasan_dan_teknisi_melihatnya_di_pre(): void
    {
        $hd = $this->user('1', 'hd');
        $t = $this->user('2', 'teknisi');
        $m = $this->order($hd);

        $this->actingAs($hd)->post("/validasi/{$m->id}/tolak")->assertSessionHasErrors('catatan_validasi');
        $this->actingAs($hd)->post("/validasi/{$m->id}/tolak", ['catatan_validasi' => 'Foto ODP buram'])->assertSessionHas('sukses');
        $this->assertSame(['CONTWORK', 'pre'], [$m->fresh()->status, $m->fresh()->tahap]);
        $this->actingAs($t)->get("/tugas/{$m->id}/pre")->assertOk()->assertSee('Foto ODP buram');
    }

    public function test_foto_hanya_untuk_hd_pemilik_admin_dan_teknisi_tugasnya(): void
    {
        Storage::fake('local');
        [$hd1, $hd2, $t] = [$this->user('1', 'hd'), $this->user('2', 'hd'), $this->user('3', 'teknisi')];
        $m = $this->order($hd1);
        Storage::put('pekerjaan/x.jpg', 'isi');
        $foto = $m->fotos()->create(['user_id' => $t->id, 'jenis' => 'eviden', 'slot' => 'otp', 'path' => 'pekerjaan/x.jpg']);

        $this->actingAs($hd1)->get("/foto/{$foto->id}")->assertOk();
        $this->actingAs($t)->get("/foto/{$foto->id}")->assertOk();
        $this->actingAs($hd2)->get("/foto/{$foto->id}")->assertForbidden();
        $this->actingAs($this->user('4', 'tsel'))->get("/foto/{$foto->id}")->assertForbidden();
    }

    private function orderBelumNyatakan(User $hd): Monitoring
    {
        $m = $this->order($hd, 'WO-K');
        $m->update(['kendala_dinyatakan_pada' => null]);

        return $m;
    }

    public function test_order_belum_menyatakan_kendala_belum_masuk_antrean_hd(): void
    {
        $hd = $this->user('1', 'hd');
        $m = $this->orderBelumNyatakan($hd);
        $this->actingAs($hd)->get('/validasi')->assertDontSee('WO-K');
        $this->actingAs($hd)->get("/validasi/{$m->id}")->assertRedirect('/validasi');
        $this->actingAs($hd)->post("/validasi/{$m->id}/setujui")->assertSessionHas('error');
    }

    public function test_teknisi_tanpa_kendala_masuk_antrean_hd(): void
    {
        $hd = $this->user('1', 'hd');
        $t = $this->user('2', 'teknisi');
        $m = $this->orderBelumNyatakan($hd);

        $this->actingAs($t)->post("/tugas/{$m->id}/kendala")->assertSessionHasErrors('ada_kendala');
        $this->actingAs($t)->post("/tugas/{$m->id}/kendala", ['ada_kendala' => 'tidak'])->assertSessionHas('sukses');
        $this->assertNull($m->fresh()->kendala_jenis);
        $this->actingAs($hd)->get('/validasi')->assertSee('WO-K');
        $this->actingAs($hd)->post("/validasi/{$m->id}/setujui");
        $this->assertSame('COMPWORK', $m->fresh()->status);
    }

    public function test_kendala_wajib_jenis_valid_dan_keterangan(): void
    {
        $hd = $this->user('1', 'hd');
        $t = $this->user('2', 'teknisi');
        $m = $this->orderBelumNyatakan($hd);

        $this->actingAs($t)->post("/tugas/{$m->id}/kendala", ['ada_kendala' => 'ya'])->assertSessionHasErrors(['kendala_jenis', 'kendala_catatan']);
        $this->actingAs($t)->post("/tugas/{$m->id}/kendala", ['ada_kendala' => 'ya', 'kendala_jenis' => 'Ngawur', 'kendala_catatan' => 'x'])->assertSessionHasErrors('kendala_jenis');
        $this->actingAs($t)->post("/tugas/{$m->id}/kendala", ['ada_kendala' => 'ya', 'kendala_jenis' => 'ODP FULL', 'kendala_catatan' => 'Port habis'])->assertSessionHas('sukses');
        $this->actingAs($hd)->get("/validasi/{$m->id}")->assertOk()->assertSee('ODP FULL')->assertSee('Port habis')->assertSee('Terima kendala');
        // tidak bisa dijawab dua kali
        $this->actingAs($t)->post("/tugas/{$m->id}/kendala", ['ada_kendala' => 'tidak']);
        $this->assertSame('ODP FULL', $m->fresh()->kendala_jenis);
    }

    public function test_batal_ditutup_kendala_lain_dicatat_dan_dikembalikan_mereset(): void
    {
        $hd = $this->user('1', 'hd');
        $batal = $this->order($hd, 'WO-B');
        $batal->update(['kendala_jenis' => 'BATAL', 'kendala_catatan' => 'Pelanggan batal']);
        $cuaca = $this->order($hd, 'WO-C');
        $cuaca->update(['kendala_jenis' => 'CUACA', 'kendala_catatan' => 'Hujan deras']);

        $this->actingAs($hd)->post("/validasi/{$batal->id}/setujui");
        $this->assertSame(['CANCLWORK', 'selesai'], [$batal->fresh()->status, $batal->fresh()->tahap]);

        $this->actingAs($hd)->post("/validasi/{$cuaca->id}/tolak", ['catatan_validasi' => 'Lanjutkan besok']);
        $c = $cuaca->fresh();
        $this->assertSame('pre', $c->tahap);
        $this->assertNull($c->kendala_jenis);
        $this->assertNull($c->kendala_dinyatakan_pada);
    }

    public function test_halaman_teknisi_menampilkan_form_kendala(): void
    {
        $hd = $this->user('1', 'hd');
        $t = $this->user('2', 'teknisi');
        $m = $this->orderBelumNyatakan($hd);
        $this->actingAs($t)->get("/tugas/{$m->id}/validasi")->assertOk()->assertSee('Ada kendala?')->assertSee('Kendala Jalur / Tarikan')->assertSee('CUACA');
    }
}
