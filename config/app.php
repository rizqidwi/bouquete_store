<?php
declare(strict_types=1);

return [
    'name'           => 'BouquetStore',
    'env'            => getenv('APP_ENV') ?: 'production',
    'debug'          => filter_var(getenv('APP_DEBUG') ?: '0', FILTER_VALIDATE_BOOLEAN),
    'timezone'       => 'Asia/Jakarta',

    // 'auto' otomatis memakai '/BouquetStore' untuk http://localhost/BouquetStore
    // dan '' saat dijalankan melalui VirtualHost / DNS khusus.
    'base_url'       => 'auto',

    // Path khusus halaman Admin (menggantikan '/admin' agar tersembunyi).
    // Contoh akses default: http://localhost/BouquetStore/portal-admin
    'admin_path'     => '/portal-admin',

    // Opsional: Pisahkan Admin ke DNS/hostname khusus (misal: 'admin.bouquetstore.local').
    // Jika diisi, Admin hanya bisa dibuka di domain tersebut (route admin di localhost akan 404).
    'admin_host'     => '',

    // Opsional: URL storefront jika tombol "Lihat Toko" diklik dari DNS Admin terpisah.
    'storefront_url' => '',

    'upload_dir'     => dirname(__DIR__) . '/public/uploads',
    'session'        => [
        'name' => 'bouquetstore_sess',
    ],
];
