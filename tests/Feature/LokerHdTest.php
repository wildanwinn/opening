<?php

namespace Tests\Feature;

use App\Models\BimaOrder;
use App\Models\Monitoring;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LokerHdTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $nik, string $role): User
    {
        return User::create(['nik' => $nik, 'nama' => strtoupper($role) . $nik, 'password' => 'x', 'role' => $role]);
    }

    public function test_loker_hanya_menampilkan_order_aktif_yang_belum_diambil(): void
    {
        $hd = $this->user('1', 'hd');
        Monitoring::create(['wonum' => 'WO-AKTIF', 'odp_name' => 'ODP-1']);
        Monitoring::create(['wonum' => 'WO-SELESAI']);
        BimaOrder::create(['workorder' => 'WO-AKTIF', 'status' => 'STARTWORK']);
        BimaOrder::create(['workorder' => 'WO-SELESAI', 'status' => 'COMPWORK']);

        $this->actingAs($hd)->get(route('loker.index'))->assertOk()->assertSee('WO-AKTIF')->assertDontSee('WO-SELESAI');
    }

    public function test_ambil_mengunci_order_ke_satu_hd(): void
    {
        $hd1 = $this->user('1', 'hd');
        $hd2 = $this->user('2', 'hd');
        $m = Monitoring::create(['wonum' => 'WO1', 'odp_name' => 'ODP-1']);

        $this->actingAs($hd1)->post(route('loker.ambil', $m))->assertSessionHas('sukses');
        $m->refresh();
        $this->assertSame($hd1->id, (int) $m->diambil_oleh);
        $this->assertNotNull($m->diambil_pada);

        $this->actingAs($hd2)->post(route('loker.ambil', $m))->assertSessionHas('error');
        $this->assertSame($hd1->id, (int) $m->fresh()->diambil_oleh);

        $this->actingAs($hd1)->get(route('loker.index', ['tab' => 'saya']))->assertSee('WO1');
        $this->actingAs($hd2)->get(route('loker.index'))->assertDontSee('WO1');
        $this->actingAs($hd2)->get(route('loker.index', ['tab' => 'saya']))->assertDontSee('WO1');
    }

    public function test_hd_tidak_bisa_send_order_yang_bukan_miliknya(): void
    {
        $hd1 = $this->user('1', 'hd');
        $hd2 = $this->user('2', 'hd');
        $t = User::create(['nik' => '3', 'nama' => 'Dedi', 'kode_teknisi' => 'T01', 'password' => 'x', 'role' => 'teknisi']);
        $m = Monitoring::create(['wonum' => 'WO1', 'odp_name' => 'ODP-1', 'diambil_oleh' => $hd1->id]);
        $bebas = Monitoring::create(['wonum' => 'WO2', 'odp_name' => 'ODP-2']);

        $this->actingAs($hd2)->post(route('monitoring.assign', $m), ['teknisi_id' => $t->id])->assertSessionHas('error');
        $this->actingAs($hd1)->post(route('monitoring.assign', $bebas), ['teknisi_id' => $t->id])->assertSessionHas('error');
        $this->assertNull($m->fresh()->chief_name);

        $this->actingAs($hd1)->post(route('monitoring.assign', $m), ['teknisi_id' => $t->id])->assertSessionHas('sukses');
    }

    public function test_tsel_tidak_melihat_order_yang_sudah_diambil_hd_dan_teknisi_tidak_masuk_loker(): void
    {
        $hd = $this->user('1', 'hd');
        $tsel = $this->user('4', 'tsel');
        $tek = $this->user('5', 'teknisi');
        $diambil = Monitoring::create(['wonum' => 'WO-DIAMBIL', 'diambil_oleh' => $hd->id]);
        Monitoring::create(['wonum' => 'WO-BEBAS']);

        $this->assertSame(['WO-BEBAS'], Monitoring::untukUser($tsel)->pluck('wonum')->all());
        $this->actingAs($tek)->get(route('loker.index'))->assertForbidden();
    }

    public function test_tab_tugas_saya_memiliki_tombol_send_langsung(): void
    {
        $hd = $this->user('1', 'hd');
        $tek = User::create(['nik' => '3', 'nama' => 'Dedi', 'kode_teknisi' => 'T01', 'password' => 'x', 'role' => 'teknisi']);
        $siap = Monitoring::create(['wonum' => 'WO-SIAP', 'odp_name' => 'ODP-1', 'diambil_oleh' => $hd->id, 'diambil_pada' => now()]);
        Monitoring::create(['wonum' => 'WO-NO-ODP', 'scorderno' => 'AOi999', 'diambil_oleh' => $hd->id, 'diambil_pada' => now()]);

        $this->actingAs($hd)->get(route('loker.index', ['tab' => 'saya']))
            ->assertOk()
            ->assertSee('id="modalSend"', false)
            ->assertSee(route('monitoring.assign', $siap), false)
            ->assertSee('Dedi')
            ->assertSee('Belum ada ODP, tidak bisa dikirim');

        $this->actingAs($hd)->from(route('loker.index', ['tab' => 'saya']))
            ->post(route('monitoring.assign', $siap), ['teknisi_id' => $tek->id])
            ->assertRedirect(route('loker.index', ['tab' => 'saya']))
            ->assertSessionHas('sukses');

        $this->assertSame('T01', $siap->fresh()->chief_code);
        $this->actingAs($hd)->get(route('loker.index', ['tab' => 'saya']))->assertSee('DEDI');
    }
}
