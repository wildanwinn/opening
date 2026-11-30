<?php

namespace Tests\Feature;

use App\Services\Foto\PenyimpananFoto;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class PenyimpananFotoTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Http::fake();
        config([
            'filesystems.default' => 'local',
            'foto.disk'     => 'r2',
            'foto.wajib_r2' => false,
            'foto.dir_sementara' => null,
            'foto.r2'       => ['endpoint' => null, 'bucket' => null, 'key' => null, 'secret' => null],
        ]);
    }

    public function test_r2_belum_diisi_memakai_disk_lokal_saat_lokal_atau_test(): void
    {
        $foto = new PenyimpananFoto();
        $foto->simpan('pekerjaan/1/a.jpg', 'isi', 'image/jpeg');

        Storage::disk('local')->assertExists('pekerjaan/1/a.jpg');
        $this->assertSame('isi', $foto->ambil('pekerjaan/1/a.jpg')['isi']);
        $foto->hapus('pekerjaan/1/a.jpg');
        Storage::disk('local')->assertMissing('pekerjaan/1/a.jpg');
        Http::assertNothingSent();
    }

    public function test_folder_sementara_dipakai_bila_diatur(): void
    {
        $dir = sys_get_temp_dir() . '/foto-uji-' . uniqid();
        config(['foto.disk' => 'local', 'foto.dir_sementara' => $dir]);
        $foto = new PenyimpananFoto();

        $foto->simpan('pekerjaan/1/a.jpg', 'isi', 'image/jpeg');
        $this->assertFileExists($dir . '/pekerjaan/1/a.jpg');
        $this->assertSame('isi', $foto->ambil('pekerjaan/1/a.jpg')['isi']);
        $foto->hapus('pekerjaan/1/a.jpg');
        $this->assertNull($foto->ambil('pekerjaan/1/a.jpg'));
    }

    public function test_wajib_r2_tanpa_r2_unggahan_ditolak(): void
    {
        config(['foto.wajib_r2' => true]);

        $this->expectException(RuntimeException::class);
        (new PenyimpananFoto())->simpan('pekerjaan/1/a.jpg', 'isi', 'image/jpeg');
    }

    public function test_di_server_produksi_tanpa_r2_tidak_ada_fallback(): void
    {
        $this->app['env'] = 'production';

        $this->expectException(RuntimeException::class);
        (new PenyimpananFoto())->simpan('pekerjaan/1/a.jpg', 'isi', 'image/jpeg');
    }
}
