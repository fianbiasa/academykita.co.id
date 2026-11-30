<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Server Side Rendering
    |--------------------------------------------------------------------------
    |
    | These options configures if and how Inertia uses Server Side Rendering
    | to pre-render each initial request made to your application's pages
    | so that server rendered HTML is delivered for the user's browser.
    |
    | See: https://inertiajs.com/server-side-rendering
    |
    */

    'ssr' => [
        /*
         * Mati, dan sengaja menjadi satu-satunya sakelar.
         *
         * Produksi tidak memakai SSR: ia menuntut proses Node yang hidup
         * terus, dan hosting bersama tidak menyediakannya. Nilai ini dulu
         * `true`, sehingga SSR tetap menyala di PENGEMBANGAN lewat dev
         * server Vite — dan di sanalah ia merugikan:
         *
         * 1. Dev berperilaku beda dari produksi. <head> datang dari
         *    komponen React di sini, tetapi dari partials/seo.blade.php di
         *    sana. Perbedaan itu pernah menyembunyikan cacat og:locale:
         *    menyunting berkas Blade-nya tidak mengubah apa pun di
         *    pengujian, dan sebabnya baru terlihat setelah ditelusuri.
         * 2. Setiap halaman area kerja memuntahkan galat console —
         *    `renderToString` tidak mendukung Suspense, sedangkan layout
         *    area kerja dimuat malas.
         * 3. Jumlah permintaan di pengujian berubah-ubah mengikuti
         *    hidup-matinya dev server, karena Laravel memanggil
         *    `__inertia_ssr` lewat klien HTTP yang sama.
         *
         * Sakelarnya ditaruh di sini, bukan di vite.config.ts, karena di
         * sinilah keputusannya benar-benar diambil: Laravel yang memanggil
         * mesin SSR. Mematikannya di plugin Vite sementara nilai ini tetap
         * true hanya menghasilkan panggilan yang gagal.
         */
        'enabled' => (bool) env('INERTIA_SSR_ENABLED', false),
        'url' => 'http://127.0.0.1:13714',
        // 'bundle' => base_path('bootstrap/ssr/ssr.mjs'),

    ],

    /*
    |--------------------------------------------------------------------------
    | Pages
    |--------------------------------------------------------------------------
    |
    | These options configure how Inertia discovers page components on the
    | filesystem. The paths and extensions are used to locate components
    | when rendering responses and during testing assertions.
    |
    */

    'pages' => [

        'paths' => [
            resource_path('js/pages'),
        ],

        'extensions' => [
            'js',
            'jsx',
            'svelte',
            'ts',
            'tsx',
            'vue',
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Testing
    |--------------------------------------------------------------------------
    |
    | The values described here are used to locate Inertia components on the
    | filesystem. For instance, when using `assertInertia`, the assertion
    | attempts to locate the component as a file relative to the paths.
    |
    */

    'testing' => [

        'ensure_pages_exist' => true,

    ],

];
