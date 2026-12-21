<?php

namespace Tests\Feature;

use App\Models\Monitoring;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ResponsivitasHdTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $nik, string $nama, string $role): User
    {
        return User::create([
            'nik'          => $nik,
            'nama'         => $nama,
            'kode_teknisi' => $role === 'teknisi' ? 'T01' : null,
            'password'     => 'x',
            'role'         => $role,
        ]);
    }

    public function test_format_detik_rapi(): void
    {
        $this->assertSame('-', Monitoring::formatDetik(null));
        $this->assertSame('45 dtk', Monitoring::formatDetik(45));
        $this->assertSame('2 mnt', Monitoring::formatDetik(120));
        $this->assertSame('2 mnt 15 dtk', Monitoring::formatDetik(135));
        $this->assertSame('1 j 5 mnt', Monitoring::formatDetik(3900));
    }

    public function test_mencatat_waktu_respons_pickup_kirim_mulai_dan_rekap_harian(): void
    {
        $dasar = Carbon::create(2026, 12, 21, 9, 0, 0);
        Carbon::setTestNow($dasar);

        $hd1 = $this->user('1', 'HD Cepat', 'hd');
        $hd2 = $this->user('2', 'HD Kedua', 'hd');
        $tek = $this->user('3', 'Dedi', 'teknisi');
        $admin = $this->user('4', 'Admin', 'admin');
        $oc3 = $this->user('5', 'OC3', 'oc3');

        $m1 = Monitoring::create(['wonum' => 'WO-R1', 'odp_name' => 'ODP-1', 'order_masuk_pada' => $dasar->copy()]);
        $m2 = Monitoring::create(['wonum' => 'WO-R2', 'odp_name' => 'ODP-2', 'datecreated' => $dasar->copy()]);
        $m3 = Monitoring::create(['wonum' => 'WO-R3', 'odp_name' => 'ODP-3', 'order_masuk_pada' => $dasar->copy()]);

        // HD1 pickup m1 setelah 45 detik, lalu kirim setelah +30 detik
        Carbon::setTestNow($dasar->copy()->addSeconds(45));
        $this->actingAs($hd1)->post(route('loker.ambil', $m1))->assertSessionHas('sukses');
        $this->assertSame(45, $m1->fresh()->respon_pickup_detik);

        Carbon::setTestNow($dasar->copy()->addSeconds(75));
        $this->actingAs($hd1)->post(route('monitoring.assign', $m1), ['teknisi_id' => $tek->id])->assertSessionHas('sukses');
        $this->assertSame(30, $m1->fresh()->respon_kirim_detik);
        $this->assertNotNull($m1->fresh()->dikirim_pada);

        // Teknisi klik Mulai setelah +15 detik -> mulai_pada tercatat
        Carbon::setTestNow($dasar->copy()->addSeconds(90));
        $this->actingAs($tek)->post(route('tugas.mulai', $m1))->assertRedirect(route('tugas.lokasi', $m1));
        $this->assertNotNull($m1->fresh()->mulai_pada);

        // HD1 pickup m2 setelah 105 detik (rata-rata pickup HD1 = (45 + 105) / 2 = 75 detik)
        Carbon::setTestNow($dasar->copy()->addSeconds(105));
        $this->actingAs($hd1)->post(route('loker.ambil', $m2))->assertSessionHas('sukses');

        // HD2 pickup m3 setelah 60 detik
        Carbon::setTestNow($dasar->copy()->addSeconds(60));
        $this->actingAs($hd2)->post(route('loker.ambil', $m3))->assertSessionHas('sukses');

        // Loker tab Tugas Saya menampilkan info respon HD
        $this->actingAs($hd1)->get(route('loker.index', ['tab' => 'saya']))
            ->assertOk()
            ->assertSee('Respon: 45 dtk');

        // Dashboard Harian JSON merangkum & mengurutkan HD terbanyak pickup hari ini
        $this->actingAs($admin)->getJson(route('dashboard.harian.data'))
            ->assertOk()
            ->assertJsonPath('hd_ringkas.top_hd', 'HD Cepat')
            ->assertJsonPath('hd_ringkas.top_pickup', 2)
            ->assertJsonPath('hd_ringkas.total_pickup', 3)
            ->assertJsonPath('hd_ringkas.rata_pickup_detik', 70)
            ->assertJsonPath('hd_rekap.0.nama', 'HD Cepat')
            ->assertJsonPath('hd_rekap.0.pickup_hari_ini', 2)
            ->assertJsonPath('hd_rekap.0.kirim_hari_ini', 1)
            ->assertJsonPath('hd_rekap.0.rata_pickup_detik', 75)
            ->assertJsonPath('hd_rekap.0.rata_kirim_detik', 30)
            ->assertJsonPath('hd_rekap.1.nama', 'HD Kedua')
            ->assertJsonPath('hd_rekap.1.pickup_hari_ini', 1);

        // Panel HD tampil di admin/hd, disembunyikan di oc3
        $this->actingAs($admin)->get(route('dashboard.harian'))->assertOk()->assertSee('PERFORMA &amp; PICKUP HD HARI INI', false);
        $this->actingAs($oc3)->get(route('dashboard.harian'))->assertOk()->assertDontSee('PERFORMA &amp; PICKUP HD HARI INI', false);
        $this->actingAs($oc3)->getJson(route('dashboard.harian.data'))->assertOk()->assertJsonPath('hd_rekap', []);

        Carbon::setTestNow();
    }
}
