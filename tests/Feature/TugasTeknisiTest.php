<?php

namespace Tests\Feature;

use App\Models\Material;
use App\Models\Monitoring;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TugasTeknisiTest extends TestCase
{
    use RefreshDatabase;

    private function evidenLengkap(int $n = 10): array
    {
        $out = [];
        foreach (array_slice(array_keys(\App\Models\PekerjaanFoto::SLOT), 0, $n) as $slot) {
            $out[$slot] = UploadedFile::fake()->image($slot . '.jpg');
        }

        return $out;
    }

    /** Unggah evident satu per satu, seperti yang dilakukan ponsel. */
    private function unggah(User $t, Monitoring $m, array $files): void
    {
        foreach ($files as $slot => $file) {
            $this->actingAs($t)->post("/tugas/{$m->id}/foto/{$slot}", ['foto' => $file], ['Accept' => 'application/json'])->assertOk();
        }
    }

    private function teknisi(): User
    {
        return User::create(['nik' => '2', 'nama' => 'Dedi Irawan', 'kode_teknisi' => 'T01', 'password' => 'x', 'role' => 'teknisi']);
    }

    public function test_alur_mulai_lokasi_pre_validasi(): void
    {
        Storage::fake('local');
        $t = $this->teknisi();
        $m = Monitoring::create(['wonum' => 'WO1', 'sto' => 'TEG', 'odp_name' => 'ODP-01', 'chief_code' => 'T01', 'chief_name' => 'Dedi Irawan']);
        $mat = Material::first();

        $this->actingAs($t)->get('/dashboard')->assertRedirect('/tugas');
        $this->actingAs($t)->get('/tugas')->assertOk()->assertSee('ODP-01')->assertSee('Mulai');

        $this->actingAs($t)->post("/tugas/{$m->id}/mulai")->assertRedirect("/tugas/{$m->id}/lokasi");
        $this->assertSame(['STARTWORK', 'lokasi'], [$m->fresh()->status, $m->fresh()->tahap]);

        // Pre belum bisa dibuka sebelum tiba di lokasi
        $this->actingAs($t)->get("/tugas/{$m->id}/pre")->assertRedirect("/tugas/{$m->id}/lokasi");
        $this->actingAs($t)->get("/tugas/{$m->id}/lokasi")->assertOk()->assertSee('Saya sudah tiba');

        $this->actingAs($t)->post("/tugas/{$m->id}/tiba")->assertRedirect("/tugas/{$m->id}/pre");
        $this->assertSame(['CONTWORK', 'pre'], [$m->fresh()->status, $m->fresh()->tahap]);
        $this->actingAs($t)->get("/tugas/{$m->id}/pre")->assertOk()->assertSee('ODP TERBUKA')->assertSee('Kirim untuk Validasi');

        // simpan sementara tidak mengubah tahap
        $this->actingAs($t)->post("/tugas/{$m->id}/pre", ['aksi' => 'simpan', 'qty' => [$mat->id => 5], 'catatan' => 'ok'])
            ->assertRedirect("/tugas/{$m->id}/pre")->assertSessionHas('sukses');
        $this->assertSame(5, $m->pekerjaanMaterials()->first()->qty);

        // evident belum lengkap -> belum bisa dikirim
        $this->unggah($t, $m, $this->evidenLengkap(3));
        $this->actingAs($t)->post("/tugas/{$m->id}/pre", ['aksi' => 'kirim'])->assertSessionHas('error');
        $this->assertSame('pre', $m->fresh()->tahap);

        // lengkapi + ganti foto pertama -> slot tidak dobel, berkas lama terhapus
        $lama = $m->fotos()->where('slot', 'odp_terbuka')->value('path');
        $this->unggah($t, $m, array_slice($this->evidenLengkap(), 3, null, true) + ['odp_terbuka' => UploadedFile::fake()->image('ganti.jpg')]);
        Storage::disk('local')->assertMissing($lama);
        $this->assertSame(10, $m->fotos()->where('jenis', 'eviden')->count());

        $this->actingAs($t)->post("/tugas/{$m->id}/pre", ['aksi' => 'kirim'])->assertRedirect("/tugas/{$m->id}/validasi");
        $this->assertSame(['CONTWORK', 'validasi'], [$m->fresh()->status, $m->fresh()->tahap]);
        $this->actingAs($t)->get("/tugas/{$m->id}/validasi")->assertOk()->assertSee('Ada kendala?');
        $this->actingAs($t)->post("/tugas/{$m->id}/kendala", ['ada_kendala' => 'tidak']);
        $this->actingAs($t)->get("/tugas/{$m->id}/validasi")->assertOk()->assertSee('Menunggu validasi');
        $this->actingAs($t)->get('/tugas')->assertOk()->assertSee('VALIDASI');

        // terkunci selama divalidasi
        $this->actingAs($t)->post("/tugas/{$m->id}/foto/otp", ['foto' => UploadedFile::fake()->image('x.jpg')], ['Accept' => 'application/json'])->assertStatus(409);
        $this->actingAs($t)->post("/tugas/{$m->id}/pre", ['aksi' => 'simpan', 'catatan' => 'ubah'])->assertRedirect("/tugas/{$m->id}/validasi");
        $this->assertSame('ok', $m->fresh()->catatan_teknisi);

        $foto = $m->fotos()->first();
        $this->actingAs($t)->get("/foto/{$foto->id}")->assertOk();
    }

    public function test_order_alur_lama_tahap_jalan_dilanjutkan_di_pre(): void
    {
        $t = $this->teknisi();
        $m = Monitoring::create(['wonum' => 'WO-LAMA', 'sto' => 'TEG', 'odp_name' => 'ODP-L', 'chief_code' => 'T01', 'tahap' => 'jalan']);

        $this->actingAs($t)->get('/tugas')->assertOk()->assertSee('PRE');
        $this->actingAs($t)->get("/tugas/{$m->id}/pre")->assertOk();
    }

    public function test_laporan_terisi_otomatis_bisa_diubah_dan_tersimpan(): void
    {
        Storage::fake('local');
        $t = $this->teknisi();
        $m = Monitoring::create(['wonum' => 'WO9', 'scorderno' => 'AOi555', 'sto' => 'TEG', 'odp_name' => 'ODP-09', 'chief_code' => 'T01', 'chief_name' => 'Dedi Irawan', 'tahap' => 'pre']);

        // terisi otomatis dari order dan teknisi
        $this->actingAs($t)->get("/tugas/{$m->id}/pre")->assertOk()
            ->assertSee('value="AOi555 / WO9"', false)->assertSee('value="ODP-09"', false)
            ->assertSee('value="Dedi Irawan"', false)->assertSee('value="T01"', false);

        // teknisi menghapus ODP, mengubah SC, mengisi kolom lain
        $this->unggah($t, $m, $this->evidenLengkap());
        $this->actingAs($t)->post("/tugas/{$m->id}/pre", [
            'aksi' => 'kirim',
            'laporan' => ['odp' => '', 'sc_wonum' => 'AOi555', 'port' => '3', 'sn_ont_baru' => 'ZTEG123', 'jenis_order' => 'PDA', 'teknisi' => 'Dedi', 'crew_nik' => 'T01'],
        ])->assertRedirect("/tugas/{$m->id}/validasi");

        $l = $m->fresh()->laporan;
        $this->assertNull($l->odp);
        $this->assertSame('AOi555', $l->sc_wonum);
        $this->assertSame('3', $l->port);
        $this->assertSame('PDA', $l->jenis_order);

        // refresh dulu: $m di memori masih 'pre', sehingga update() tanpa refresh tidak menulis apa pun.
        $m->refresh()->update(['tahap' => 'pre']);
        $this->assertSame('pre', $m->fresh()->tahap);
        $this->actingAs($t)->post("/tugas/{$m->id}/pre", ['laporan' => ['jenis_order' => 'XYZ']])
            ->assertSessionHasErrors('laporan.jenis_order');
    }

    public function test_evident_menolak_file_bukan_gambar(): void
    {
        Storage::fake('local');
        $t = User::create(['nik' => '2', 'nama' => 'Dedi', 'kode_teknisi' => 'T01', 'password' => 'x', 'role' => 'teknisi']);
        $m = Monitoring::create(['wonum' => 'WO8', 'sto' => 'TEG', 'odp_name' => 'ODP-8', 'chief_code' => 'T01', 'tahap' => 'pre']);

        $pdf = UploadedFile::fake()->create('x.pdf', 10, 'application/pdf');
        $this->actingAs($t)->post("/tugas/{$m->id}/foto/qr_odp", ['foto' => $pdf], ['Accept' => 'application/json'])
            ->assertStatus(422)->assertJsonValidationErrors('foto');
        $this->assertSame(0, $m->fotos()->count());
    }

    public function test_unggah_foto_menolak_slot_asing_dan_tahap_yang_salah(): void
    {
        Storage::fake('local');
        $t = User::create(['nik' => '2', 'nama' => 'Dedi', 'kode_teknisi' => 'T01', 'password' => 'x', 'role' => 'teknisi']);
        $m = Monitoring::create(['wonum' => 'WO7', 'sto' => 'TEG', 'chief_code' => 'T01', 'tahap' => 'pre']);
        $foto = fn () => ['foto' => UploadedFile::fake()->image('a.jpg')];

        $this->actingAs($t)->post("/tugas/{$m->id}/foto/bukan_slot", $foto(), ['Accept' => 'application/json'])->assertNotFound();

        $m->update(['tahap' => 'selesai']);
        $this->actingAs($t)->post("/tugas/{$m->id}/foto/qr_odp", $foto(), ['Accept' => 'application/json'])->assertStatus(409);
        $this->assertSame(0, $m->fotos()->count());
    }

    public function test_foto_dikirim_ke_r2_dan_gagal_r2_tidak_mencatat_foto(): void
    {
        config(['foto.disk' => 'r2', 'foto.r2' => ['endpoint' => 'https://akun.r2.test', 'bucket' => 'eviden', 'key' => 'k', 'secret' => 's']]);
        Http::fake(['akun.r2.test/*' => Http::sequence()->push('', 200)->push('', 500)]);
        $t = User::create(['nik' => '2', 'nama' => 'Dedi', 'kode_teknisi' => 'T01', 'password' => 'x', 'role' => 'teknisi']);
        $m = Monitoring::create(['wonum' => 'WO6', 'sto' => 'TEG', 'chief_code' => 'T01', 'tahap' => 'pre']);

        $this->unggah($t, $m, ['qr_odp' => UploadedFile::fake()->image('a.jpg')]);
        Http::assertSent(fn ($r) => $r->method() === 'PUT'
            && str_starts_with($r->url(), "https://akun.r2.test/eviden/pekerjaan/{$m->id}/qr_odp-")
            && str_starts_with($r->header('Authorization')[0], 'AWS4-HMAC-SHA256'));

        $this->actingAs($t)->post("/tugas/{$m->id}/foto/otp", ['foto' => UploadedFile::fake()->image('b.jpg')], ['Accept' => 'application/json'])
            ->assertStatus(503);
        $this->assertSame(1, $m->fotos()->count());
    }

    public function test_teknisi_tidak_bisa_buka_tugas_orang_lain(): void
    {
        $t = User::create(['nik' => '2', 'nama' => 'Dedi', 'kode_teknisi' => 'T01', 'password' => 'x', 'role' => 'teknisi']);
        $lain = Monitoring::create(['wonum' => 'WO9', 'sto' => 'TEG', 'chief_code' => 'T99', 'chief_name' => 'Lain']);

        $this->actingAs($t)->post("/tugas/{$lain->id}/mulai")->assertNotFound();
    }

    public function test_perintah_tugas_demo_memberi_order(): void
    {
        $t = User::create(['nik' => '24040075', 'nama' => 'wildan', 'password' => 'x', 'role' => 'teknisi']);
        Monitoring::create(['wonum' => 'WO5', 'sto' => 'TEG', 'odp_name' => 'ODP-05']);

        $this->artisan('tugas:demo', ['teknisi' => '24040075'])->assertSuccessful();
        $this->actingAs($t)->get('/tugas?q=ODP-05')->assertOk()->assertSee('ODP-05');
    }

    public function test_teknisi_masuk_kembali_diarahkan_ke_tahap_terakhir_dan_loading_global_ada(): void
    {
        $t = $this->teknisi();
        $m = Monitoring::create(['wonum' => 'WO-RESUME', 'sto' => 'TEG', 'odp_name' => 'ODP-R', 'chief_code' => 'T01', 'tahap' => 'lokasi', 'status' => 'STARTWORK']);

        $this->actingAs($t)->get('/dashboard')->assertRedirect("/tugas/{$m->id}/lokasi");

        $m->update(['tahap' => 'pre', 'status' => 'CONTWORK']);
        $this->actingAs($t)->get('/dashboard')->assertRedirect("/tugas/{$m->id}/pre");

        $m->update(['tahap' => 'validasi', 'status' => 'CONTWORK']);
        $this->actingAs($t)->get('/dashboard')->assertRedirect("/tugas/{$m->id}/validasi");

        $this->actingAs($t)->get('/tugas')->assertOk()->assertSee('loadingOverlay', false);
        $this->actingAs(User::create(['nik' => '99', 'nama' => 'Admin', 'password' => 'x', 'role' => 'admin']))
            ->get('/dashboard')->assertOk()->assertSee('loadingOverlay', false);
    }
}
