<?php
declare(strict_types=1);
return [
    'name' => 'Nggunung.id',
    'timezone' => 'Asia/Jakarta',
    // Kontak yang tampil di Beranda dan footer. Kosongkan kolom yang belum ada.
    // Ganti dengan data asli sebelum presentasi; selama is_demo true, label "kontak demo" ditampilkan.
    'contact' => [
        'is_demo' => true,
        'whatsapp' => '',              // format internasional tanpa +, mis. 6281234567890
        'whatsapp_display' => '',      // mis. 0812-3456-7890
        'email' => 'halo@nggunung.test',
        'instagram' => '',             // nama akun tanpa @
        'address' => 'Surakarta, Jawa Tengah',
        'maps_url' => '',              // tautan Google Maps (opsional)
    ],
];
