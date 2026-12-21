<?php

namespace Tests\Feature;

use App\Models\Monitoring;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Oc3CorlapTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $nik, string $role): User
    {
        return User::create([
            'nik'          => $nik,
            'nama'         => strtoupper($role) . $nik,
            'kode_teknisi' => $role === 'teknisi' ? 'T01' : null,
            'password'     => 'x',
            'role'         => $role,
        ]);
    }

    public function test_oc3_hanya_melihat_order_kendala_di_monitoring_dan_dashboard(): void
    {
        $oc3 = $this->user('1', 'oc3');
        $hd = $this->user('2', 'hd');

        Monitoring::create(['wonum' => 'WO-NORMAL', 'status' => 'STARTWORK', 'diambil_oleh' => $hd->id]);
        $kendala = Monitoring::create(['wonum' => 'WO-KENDALA', 'status' => 'KENDALA', 'kendala_jenis' => 'ODP FULL', 'diambil_oleh' => $hd->id]);
        $bukan = Monitoring::where('wonum', 'WO-NORMAL')->first();

        $this->actingAs($oc3)->get(route('monitoring.index'))
            ->assertOk()
            ->assertSee('WO-KENDALA')
            ->assertDontSee('WO-NORMAL');

        $this->actingAs($oc3)->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('totalOrder', 1);

        $this->actingAs($oc3)->get(route('monitoring.show', $kendala), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk();
        $this->actingAs($oc3)->get(route('monitoring.show', $bukan), ['X-Requested-With' => 'XMLHttpRequest'])->assertForbidden();
    }

    public function test_alur_hd_terima_kendala_ke_corlap_lalu_diteruskan_ke_tsel(): void
    {
        Storage::fake('local');
        $hd = $this->user('1', 'hd');
        $corlap = $this->user('2', 'corlap');
        $tsel = $this->user('3', 'tsel');
        $tek = $this->user('4', 'teknisi');

        $m = Monitoring::create([
            'wonum'                   => 'WO-ESK',
            'odp_name'                => 'ODP-1',
            'chief_code'              => 'T01',
            'tahap'                   => 'validasi',
            'status'                  => 'CONTWORK',
            'diambil_oleh'            => $hd->id,
            'kendala_jenis'           => 'ODP FULL',
            'kendala_catatan'         => 'Port penuh semua',
            'kendala_dinyatakan_pada' => now(),
        ]);

        Storage::put('pekerjaan/k.jpg', 'isi');
        $foto = $m->fotos()->create(['user_id' => $tek->id, 'jenis' => 'eviden', 'slot' => 'odp_terbuka', 'path' => 'pekerjaan/k.jpg']);

        // HD menyetujui kendala -> status KENDALA, menunggu Corlap, TSEL belum boleh lihat
        $this->actingAs($hd)->post(route('validasi.setujui', $m))->assertSessionHas('sukses');
        $this->actingAs($hd)->get(route('validasi.index'))->assertOk(); // konsumsi flash sukses HD sebelum ganti user
        $m->refresh();
        $this->assertSame('KENDALA', $m->status);
        $this->assertSame('menunggu', $m->corlap_status);
        $this->assertFalse($m->diteruskan_ke_tsel);
        $this->assertSame([], Monitoring::untukUser($tsel)->pluck('wonum')->all());
        $this->actingAs($tsel)->get(route('monitoring.index'))->assertOk()->assertDontSee('WO-ESK');

        // HD & TSEL & Teknisi tidak bisa membuka menu Corlap
        $this->actingAs($hd)->get(route('corlap.index'))->assertForbidden();
        $this->actingAs($tsel)->get(route('corlap.index'))->assertForbidden();
        $this->actingAs($tek)->get(route('corlap.index'))->assertForbidden();

        // Corlap bisa melihat daftar, detail, dan foto bukti kendala
        $this->actingAs($corlap)->get(route('corlap.index'))->assertOk()->assertSee('WO-ESK')->assertSee('ODP FULL');
        $this->actingAs($corlap)->get(route('corlap.show', $m))->assertOk()->assertSee('Port penuh semua');
        $this->actingAs($corlap)->get(route('foto.tampil', $foto))->assertOk();

        // Corlap verifikasi valid kendala -> diteruskan ke TSEL
        $this->actingAs($corlap)->post(route('corlap.verifikasi', $m), ['corlap_catatan' => 'Valid, butuh ekspansi ODP'])
            ->assertRedirect(route('corlap.index'))
            ->assertSessionHas('sukses');

        $m->refresh();
        $this->assertSame('terverifikasi', $m->corlap_status);
        $this->assertTrue($m->diteruskan_ke_tsel);
        $this->assertSame($corlap->id, (int) $m->corlap_oleh);
        $this->assertNotNull($m->corlap_pada);

        // Tidak bisa diverifikasi/ditolak dua kali
        $this->actingAs($corlap)->post(route('corlap.tolak', $m), ['corlap_catatan' => 'telat'])->assertSessionHas('error');
        $this->assertTrue($m->fresh()->diteruskan_ke_tsel);

        // Kini TSEL dapat melihat order kendala yang sudah diverifikasi Corlap
        $this->actingAs($tsel)->get(route('monitoring.index'))->assertOk()->assertSee('WO-ESK')->assertSee('Eskalasi TSEL');
        $this->actingAs($corlap)->get(route('corlap.index', ['tab' => 'tsel']))->assertOk()->assertSee('WO-ESK');
    }

    public function test_corlap_tolak_kendala_mengembalikan_ke_pre_teknisi_dan_tetap_sembunyi_dari_tsel(): void
    {
        $hd = $this->user('1', 'hd');
        $corlap = $this->user('2', 'corlap');
        $tsel = $this->user('3', 'tsel');
        $tek = $this->user('4', 'teknisi');

        $m = Monitoring::create([
            'wonum'                   => 'WO-TOLAK',
            'odp_name'                => 'ODP-2',
            'chief_code'              => 'T01',
            'tahap'                   => 'selesai',
            'status'                  => 'KENDALA',
            'diambil_oleh'            => $hd->id,
            'kendala_jenis'           => 'CUACA',
            'kendala_catatan'         => 'Hujan',
            'kendala_dinyatakan_pada' => now(),
            'corlap_status'           => 'menunggu',
        ]);

        $this->actingAs($corlap)->post(route('corlap.tolak', $m))->assertSessionHasErrors('corlap_catatan');
        $this->actingAs($corlap)->post(route('corlap.tolak', $m), ['corlap_catatan' => 'Sudah cerah, lanjut tarik'])
            ->assertRedirect(route('corlap.index'))
            ->assertSessionHas('sukses');
        $this->actingAs($corlap)->get(route('corlap.index', ['tab' => 'ditolak']))->assertOk()->assertSee('WO-TOLAK');

        $m->refresh();
        $this->assertSame(['CONTWORK', 'pre', 'ditolak'], [$m->status, $m->tahap, $m->corlap_status]);
        $this->assertFalse($m->diteruskan_ke_tsel);
        $this->assertNull($m->kendala_jenis);
        $this->assertNull($m->kendala_dinyatakan_pada);
        $this->assertStringContainsString('Sudah cerah', (string) $m->catatan_validasi);

        $this->actingAs($tek)->get("/tugas/{$m->id}/pre")->assertOk()->assertSee('Sudah cerah');
        $this->actingAs($tsel)->get(route('monitoring.index'))->assertOk()->assertDontSee('WO-TOLAK');
    }

    public function test_corlap_tidak_bisa_membuka_foto_order_non_kendala_dan_admin_bisa_tambah_corlap(): void
    {
        Storage::fake('local');
        $admin = $this->user('1', 'admin');
        $corlap = $this->user('2', 'corlap');
        $tek = $this->user('3', 'teknisi');

        $normal = Monitoring::create(['wonum' => 'WO-N', 'status' => 'STARTWORK', 'chief_code' => 'T01']);
        Storage::put('pekerjaan/n.jpg', 'isi');
        $foto = $normal->fotos()->create(['user_id' => $tek->id, 'jenis' => 'eviden', 'slot' => 'otp', 'path' => 'pekerjaan/n.jpg']);

        $this->actingAs($corlap)->get(route('corlap.show', $normal))->assertForbidden();
        $this->actingAs($corlap)->get(route('foto.tampil', $foto))->assertForbidden();

        $this->actingAs($admin)->post(route('user.store'), [
            'nik'      => '9001',
            'nama'     => 'Corlap Baru',
            'password' => 'secret123',
            'role'     => 'corlap',
        ])->assertRedirect(route('user.index'));

        $this->assertDatabaseHas('users', ['nik' => '9001', 'role' => 'corlap']);
    }
}
