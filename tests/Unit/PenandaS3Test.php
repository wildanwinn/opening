<?php

namespace Tests\Unit;

use App\Services\Foto\PenandaS3;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

/** Contoh resmi "Signature Version 4" dari dokumentasi Amazon S3. */
class PenandaS3Test extends TestCase
{
    private function penanda(): PenandaS3
    {
        return new PenandaS3('AKIAIOSFODNN7EXAMPLE', 'wJalrXUtnFEMI/K7MDENG/bPxRfiCYEXAMPLEKEY', 'us-east-1');
    }

    public function test_get_object(): void
    {
        $h = $this->penanda()->header('GET', 'https://examplebucket.s3.amazonaws.com/test.txt', ['range' => 'bytes=0-9'], '', new DateTimeImmutable('2013-05-24T00:00:00Z'));

        $this->assertStringContainsString('SignedHeaders=host;range;x-amz-content-sha256;x-amz-date', $h['Authorization']);
        $this->assertStringEndsWith('Signature=f0e8bdb87c964420e857bd35b5d6ed310bd44f0170aba48dd91039c6036bdb41', $h['Authorization']);
    }

    public function test_put_object(): void
    {
        $h = $this->penanda()->header(
            'PUT',
            'https://examplebucket.s3.amazonaws.com/test%24file.text',
            ['date' => 'Fri, 24 May 2013 00:00:00 GMT', 'x-amz-storage-class' => 'REDUCED_REDUNDANCY'],
            'Welcome to Amazon S3.',
            new DateTimeImmutable('2013-05-24T00:00:00Z'),
        );

        $this->assertStringEndsWith('Signature=98ad721746da40c64f1a55b78f14c238d841ea1380cd77a1b5971af0ece108bd', $h['Authorization']);
    }

    public function test_daftar_object_dengan_query(): void
    {
        $h = $this->penanda()->header('GET', 'https://examplebucket.s3.amazonaws.com/?max-keys=2&prefix=J', [], '', new DateTimeImmutable('2013-05-24T00:00:00Z'));

        $this->assertStringEndsWith('Signature=34b48302e7b5fa45bde8084f4b7868a86f0a534bc59db6670ed5711ef69dc6f7', $h['Authorization']);
    }
}
