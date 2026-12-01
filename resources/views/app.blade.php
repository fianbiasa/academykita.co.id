<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="author" content="Jowtech">
        <link rel="author" href="/humans.txt">
        {{--
            Isi slot ini dipakai ketika SSR tidak aktif — yaitu keadaan kita,
            karena SSR Inertia menuntut proses Node yang hidup terus dan
            hosting bersama tidak menyediakannya.

            Berlaku di pengembangan juga: `inertia.ssr.enabled` bernilai
            false, supaya <head> yang dilihat saat mengembangkan adalah
            <head> yang sama dengan yang dikirim produksi.

            Diletakkan di awal <head> agar judul dan meta deskripsi berada
            sebelum tag skrip: perayap yang berhenti membaca di tengah
            <head> tetap mendapat keduanya.
        --}}
        <x-inertia::head>
            @include('partials.seo')
        </x-inertia::head>

        {{-- Dikembangkan oleh Jowtech — https://jowtech.my.id --}}


        {{--
            Latar <html> ditetapkan lebih dahulu supaya tidak ada kedipan
            putih sebelum CSS utama termuat. Nilainya tetap: situs ini
            tidak punya mode gelap.
        --}}
        <style>
            html {
                background-color: oklch(1 0 0);
            }
        </style>

        {{--
            favicon.ico disebut lebih dulu. Peramban dan perayap lama
            meminta /favicon.ico ke akar situs apa pun yang tertulis di
            sini, dan tanpa berkasnya setiap kunjungan meninggalkan 404
            di konsol serta di log server.
        --}}
        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon-32.png" sizes="32x32" type="image/png">
        <link rel="icon" href="/kita-favicon-192.png" sizes="192x192" type="image/png">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">
        <meta name="theme-color" content="#1D2764">

        @fonts

        {{--
            Pelacakan konversi kirim.id. Kuncinya diisi lewat /admin/integrasi,
            dan hanya kuncinya — bukan potongan HTML — yang disimpan, sehingga
            kolom pengaturan tidak bisa dipakai menyuntikkan skrip lain.
        --}}
        @if (! empty($kirimTrackingKey))
            <script
                src="{{ $kirimTrackingScript }}"
                data-key="{{ $kirimTrackingKey }}"
                @if (! empty($kirimTrackingDomain)) data-domain="{{ $kirimTrackingDomain }}" @endif
                async
            ></script>
        @endif

        {{--
            Notifikasi dorong kirim.id. Snippet ini hanya mengurus ajakan
            berlangganan di peramban; berkas kirim-push-sw.js di akar situs
            yang menerima notifikasinya. Tanpa berkas itu, snippet ini tidak
            berbuat apa-apa.
        --}}
        @if (! empty($kirimPushSite))
            <script src="{{ $kirimPushScript }}" data-site="{{ $kirimPushSite }}" async></script>
        @endif

        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/app.tsx', "resources/js/pages/{$page['component']}.tsx"])
    </head>
    <body class="font-sans antialiased">
        <x-inertia::app />
    </body>
</html>
