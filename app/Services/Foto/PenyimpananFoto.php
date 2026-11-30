<?php

namespace App\Services\Foto;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Tempat menyimpan foto evident. Dipilih lewat FOTO_DISK:
 * - "r2"    : Cloudflare R2 (wajib di Vercel, karena disk server tidak permanen).
 * - "local" : disk privat Laravel (untuk laptop/XAMPP dan test).
 */
class PenyimpananFoto
{
    /** Simpan foto. Gagal = RuntimeException, supaya tidak ada catatan foto tanpa berkas. */
    public function simpan(string $path, string $isi, string $mime): void
    {
        if ($this->pakaiR2()) {
            $respons = $this->kirim('PUT', $path, ['content-type' => $mime], $isi);
            if (! $respons->successful()) {
                throw new RuntimeException("R2 menolak unggahan (HTTP {$respons->status()}).");
            }

            return;
        }

        if (config('foto.wajib_r2')) {
            throw new RuntimeException('Penyimpanan foto belum dikonfigurasi: set FOTO_DISK=r2 dan variabel R2_*.');
        }

        if (! Storage::put($path, $isi)) {
            throw new RuntimeException('Foto gagal ditulis ke disk.');
        }
    }

    /** @return array{isi: string, mime: string}|null  null = foto tidak ada. */
    public function ambil(string $path): ?array
    {
        if ($this->pakaiR2()) {
            $respons = $this->kirim('GET', $path);
            if ($respons->successful()) {
                return ['isi' => $respons->body(), 'mime' => $respons->header('Content-Type') ?: 'image/jpeg'];
            }
            if ($respons->status() !== 404) {
                throw new RuntimeException("R2 gagal mengirim foto (HTTP {$respons->status()}).");
            }
            // 404: bisa jadi foto lama yang masih ada di disk lokal.
        }

        if (! Storage::exists($path)) {
            return null;
        }

        return ['isi' => Storage::get($path), 'mime' => Storage::mimeType($path) ?: 'image/jpeg'];
    }

    /** Hapus foto lama. Kegagalan hanya dicatat: berkas sisa tidak boleh membatalkan unggahan baru. */
    public function hapus(string $path): void
    {
        try {
            if ($this->pakaiR2()) {
                $this->kirim('DELETE', $path);
            }
            if (Storage::exists($path)) {
                Storage::delete($path);
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }

    private function pakaiR2(): bool
    {
        return config('foto.disk') === 'r2';
    }

    private function kirim(string $method, string $path, array $headers = [], string $isi = '')
    {
        $r2 = config('foto.r2');
        $wajib = ['endpoint' => 'R2_ENDPOINT', 'bucket' => 'R2_BUCKET', 'key' => 'R2_ACCESS_KEY_ID', 'secret' => 'R2_SECRET_ACCESS_KEY'];
        foreach ($wajib as $nama => $variabel) {
            if (blank($r2[$nama] ?? null)) {
                throw new RuntimeException("Variabel {$variabel} belum diisi.");
            }
        }

        $url = rtrim($r2['endpoint'], '/') . '/' . $r2['bucket'] . '/'
            . implode('/', array_map('rawurlencode', explode('/', $path)));

        $tanda = (new PenandaS3($r2['key'], $r2['secret']))->header($method, $url, $headers, $isi);

        // Content-Type dipasang lewat withBody (nilai sama dengan yang ditandatangani), jadi tidak dikirim dua kali.
        $permintaan = Http::withHeaders(array_diff_key($tanda, ['content-type' => true]))->timeout(20)->connectTimeout(8);
        if ($method === 'PUT') {
            $permintaan = $permintaan->withBody($isi, $headers['content-type']);
        }

        try {
            return $permintaan->send($method, $url);
        } catch (ConnectionException $e) {
            throw new RuntimeException('Tidak bisa menghubungi R2.', 0, $e);
        }
    }
}
