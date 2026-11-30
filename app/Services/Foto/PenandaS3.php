<?php

namespace App\Services\Foto;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;

/**
 * Tanda tangan AWS Signature V4 untuk API S3 (dipakai Cloudflare R2), tanpa paket tambahan.
 * Murni PHP supaya bisa diuji dengan contoh resmi dari dokumentasi AWS.
 */
class PenandaS3
{
    public function __construct(
        private string $accessKey,
        private string $secretKey,
        private string $region = 'auto',
    ) {
    }

    /**
     * @param  string  $url      URL lengkap; path sudah dalam bentuk ter-encode.
     * @param  array<string,string>  $headers  header tambahan yang ikut ditandatangani.
     * @return array<string,string>  header yang harus dikirim (termasuk Authorization, tanpa Host).
     */
    public function header(string $method, string $url, array $headers = [], string $isi = '', ?DateTimeInterface $waktu = null): array
    {
        $waktu = DateTimeImmutable::createFromInterface($waktu ?? new DateTimeImmutable())->setTimezone(new DateTimeZone('UTC'));
        $tanggalJam = $waktu->format('Ymd\THis\Z');
        $tanggal = $waktu->format('Ymd');
        $hashIsi = hash('sha256', $isi);

        $bagian = parse_url($url);
        $host = $bagian['host'] . (isset($bagian['port']) ? ':' . $bagian['port'] : '');

        $kirim = $headers + ['x-amz-content-sha256' => $hashIsi, 'x-amz-date' => $tanggalJam];

        $kanonik = ['host' => $host];
        foreach ($kirim as $nama => $nilai) {
            $kanonik[strtolower($nama)] = trim($nilai);
        }
        ksort($kanonik);

        $barisHeader = '';
        foreach ($kanonik as $nama => $nilai) {
            $barisHeader .= "{$nama}:{$nilai}\n";
        }
        $daftarHeader = implode(';', array_keys($kanonik));

        parse_str($bagian['query'] ?? '', $query);
        ksort($query);

        $permintaan = implode("\n", [
            strtoupper($method),
            $bagian['path'] ?? '/',
            http_build_query($query, '', '&', PHP_QUERY_RFC3986),
            $barisHeader,
            $daftarHeader,
            $hashIsi,
        ]);

        $cakupan = "{$tanggal}/{$this->region}/s3/aws4_request";
        $teks = implode("\n", ['AWS4-HMAC-SHA256', $tanggalJam, $cakupan, hash('sha256', $permintaan)]);

        $kunci = 'AWS4' . $this->secretKey;
        foreach ([$tanggal, $this->region, 's3', 'aws4_request'] as $langkah) {
            $kunci = hash_hmac('sha256', $langkah, $kunci, true);
        }

        $kirim['Authorization'] = "AWS4-HMAC-SHA256 Credential={$this->accessKey}/{$cakupan}, "
            . "SignedHeaders={$daftarHeader}, Signature=" . hash_hmac('sha256', $teks, $kunci);

        return $kirim;
    }
}
