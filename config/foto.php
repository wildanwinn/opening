<?php

return [

    // "r2" = Cloudflare R2; "local" = disk privat server (hanya untuk laptop/XAMPP).
    'disk' => env('FOTO_DISK', 'local'),

    // true = tolak unggahan selama R2 belum diaktifkan.
    'wajib_r2' => (bool) env('FOTO_WAJIB_R2', false),

    // SEMENTARA (demo): di Vercel hanya /tmp yang bisa ditulis. Foto di sana bisa hilang kapan saja.
    'dir_sementara' => env('VERCEL') ? '/tmp/foto' : null,

    // Batas per foto (KB) di server. Ponsel mengecilkan foto dulu; harus di bawah batas request Vercel (+-4,5 MB).
    'maks_kb' => 4096,

    'r2' => [
        'endpoint' => env('R2_ENDPOINT'), // https://<account-id>.r2.cloudflarestorage.com
        'bucket'   => env('R2_BUCKET'),
        'key'      => env('R2_ACCESS_KEY_ID'),
        'secret'   => env('R2_SECRET_ACCESS_KEY'),
    ],

];
