<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Filesystem Disk
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default filesystem disk that should be used
    | by the framework. The "local" disk, as well as a variety of cloud
    | based disks are available to your application for file storage.
    |
    */

    'default' => env('FILESYSTEM_DISK', 'local'),

    /*
    |--------------------------------------------------------------------------
    | Filesystem Disks
    |--------------------------------------------------------------------------
    |
    | Below you may configure as many filesystem disks as necessary, and you
    | may even configure multiple disks for the same driver. Examples for
    | most supported storage drivers are configured here for reference.
    |
    | Supported drivers: "local", "ftp", "sftp", "s3"
    |
    */

    'disks' => [

        'local' => [
            'driver' => 'local',
            'root' => storage_path('app/private'),
            'serve' => true,
            'throw' => false,
            'report' => false,
        ],

        /*
         * Berkas pribadi peserta: pindaian KTP, ijazah, pas foto, bukti
         * transfer. Tidak pernah disajikan lewat URL publik. 'serve' sengaja
         * dimatikan — satu-satunya jalan keluar adalah controller yang
         * memeriksa Policy dan memakai URL bertanda tangan.
         */
        'private' => [
            'driver' => 'local',
            'root' => storage_path('app/private'),
            'serve' => false,
            'throw' => true,
            'report' => false,
        ],

        'public' => [
            'driver' => 'local',
            /*
             * Biasanya `storage/app/public`, dijangkau peramban lewat
             * symlink `public/storage` yang dibuat `storage:link`.
             *
             * FILESYSTEM_PUBLIC_ROOT menyediakan jalan keluar untuk
             * hosting yang menolak symlink. Sebagian host memasang
             * `Options -FollowSymLinks`, dan Apache lalu menjawab 403
             * untuk SELURUH isi /storage — termasuk berkas yang tidak
             * ada, karena penolakannya terjadi di tingkat direktori
             * sebelum berkasnya dicari. Arahkan variabel itu langsung ke
             * `public/storage` sebagai direktori sungguhan, dan jangan
             * jalankan `storage:link` lagi.
             */
            'root' => env('FILESYSTEM_PUBLIC_ROOT', storage_path('app/public')),
            /*
             * Awalannya dapat diubah lewat FILESYSTEM_PUBLIC_URL.
             *
             * `/storage` bertabrakan dengan direktori `storage/` milik
             * Laravel di akar proyek, dan sebagian hosting menolak alamat
             * itu di tingkat server — 403 untuk seluruh isinya, bahkan
             * untuk berkas yang tidak ada, dan tidak ada aturan .htaccess
             * yang dapat membatalkannya. Produksi memakai `/media`.
             *
             * Sengaja relatif, bukan lengkap dengan nama domain: alamat
             * ini ikut tersimpan ke dalam isi artikel lewat editor, dan
             * nama domain yang tertulis di sana membuat seluruh gambar
             * rusak begitu situsnya pindah domain. PageMeta yang
             * melengkapinya menjadi mutlak untuk og:image.
             */
            'url' => rtrim((string) env('FILESYSTEM_PUBLIC_URL', '/storage'), '/'),
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

        's3' => [
            'driver' => 's3',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'region' => env('AWS_DEFAULT_REGION'),
            'bucket' => env('AWS_BUCKET'),
            'url' => env('AWS_URL'),
            'endpoint' => env('AWS_ENDPOINT'),
            'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', false),
            'throw' => false,
            'report' => false,
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Symbolic Links
    |--------------------------------------------------------------------------
    |
    | Here you may configure the symbolic links that will be created when the
    | `storage:link` Artisan command is executed. The array keys should be
    | the locations of the links and the values should be their targets.
    |
    */

    'links' => [
        public_path('storage') => storage_path('app/public'),
    ],

];
