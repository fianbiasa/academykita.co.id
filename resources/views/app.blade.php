<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @class(['dark' => ($appearance ?? 'system') == 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="author" content="Jowtech">
        <link rel="author" href="/humans.txt">

        {{-- Dikembangkan oleh Jowtech — https://jowtech.my.id --}}

        {{-- Inline script to detect system dark mode preference and apply it immediately --}}
        <script>
            (function() {
                const appearance = '{{ $appearance ?? "system" }}';

                if (appearance === 'system') {
                    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;

                    if (prefersDark) {
                        document.documentElement.classList.add('dark');
                    }
                }
            })();
        </script>

        {{-- Inline style to set the HTML background color based on our theme in app.css --}}
        <style>
            html {
                background-color: oklch(1 0 0);
            }

            html.dark {
                background-color: oklch(0.145 0 0);
            }
        </style>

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
        {{--
            Isi slot ini dipakai ketika SSR tidak aktif — yaitu keadaan kita,
            karena SSR Inertia menuntut proses Node yang hidup terus.
        --}}
        <x-inertia::head>
            @include('partials.seo')
        </x-inertia::head>
    </head>
    <body class="font-sans antialiased">
        <x-inertia::app />
    </body>
</html>
