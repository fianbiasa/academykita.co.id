{{--
    Tag SEO versi server.

    Inertia menulis <head> dari JavaScript, sedangkan WhatsApp, Facebook,
    LinkedIn, dan X tidak menjalankan JavaScript sama sekali. Tanpa berkas
    ini, setiap tautan yang dibagikan tampil tanpa judul, deskripsi, maupun
    gambar — dan Google hanya melihatnya pada antrean render keduanya.

    Atribut data-inertia membuat komponen <Head> di sisi klien mengadopsi
    tag-tag ini: nilainya dicocokkan dengan head-key pada komponen Seo,
    lalu diganti saat navigasi SPA alih-alih digandakan.
    Sumber: https://inertiajs.com/docs/v3/the-basics/title-and-meta
--}}
@php
    $seo = data_get($page ?? [], 'props.seo');
    $ogLocale = data_get($page ?? [], 'props.locale.tag', 'id-ID');
@endphp

@if (is_array($seo))
    <title data-inertia>{{ $seo['title'] }}</title>

    @if (! empty($seo['description']))
        <meta data-inertia="description" name="description" content="{{ $seo['description'] }}">
    @endif

    {{--
        Halaman yang tidak boleh terindeks — hasil verifikasi sertifikat,
        misalnya. Tanpa ini nama setiap pemegang sertifikat berakhir di
        hasil pencarian Google.
    --}}
    @if (! empty($seo['robots']))
        <meta data-inertia="robots" name="robots" content="{{ $seo['robots'] }}">
    @endif

    @if (! empty($seo['url']))
        <link data-inertia="canonical" rel="canonical" href="{{ $seo['url'] }}">
        <meta data-inertia="og:url" property="og:url" content="{{ $seo['url'] }}">
    @endif

    <meta data-inertia="og:type" property="og:type" content="{{ $seo['type'] ?? 'website' }}">
    <meta data-inertia="og:site_name" property="og:site_name" content="{{ $seo['siteName'] ?? config('app.name') }}">
    <meta data-inertia="og:title" property="og:title" content="{{ $seo['title'] }}">
    {{--
        Mengikuti bahasa yang sedang aktif, bukan dipaku id_ID: tag ini
        memberi tahu pengunduh pratinjau tautan bahasa isi halamannya,
        dan halaman yang sama memang dapat disajikan dalam dua bahasa.
    --}}
    <meta data-inertia="og:locale" property="og:locale" content="{{ str_replace('-', '_', $ogLocale ?? 'id-ID') }}">
    <meta data-inertia="twitter:title" name="twitter:title" content="{{ $seo['title'] }}">
    <meta data-inertia="twitter:card" name="twitter:card" content="{{ empty($seo['image']) ? 'summary' : 'summary_large_image' }}">

    @if (! empty($seo['description']))
        <meta data-inertia="og:description" property="og:description" content="{{ $seo['description'] }}">
        <meta data-inertia="twitter:description" name="twitter:description" content="{{ $seo['description'] }}">
    @endif

    @if (! empty($seo['image']))
        <meta data-inertia="og:image" property="og:image" content="{{ $seo['image'] }}">
        <meta data-inertia="twitter:image" name="twitter:image" content="{{ $seo['image'] }}">
    @endif

    {{--
        JSON_HEX_TAG wajib: tanpanya sebuah nilai yang memuat </script>
        menutup blok ini lebih awal dan sisanya dieksekusi sebagai skrip.
    --}}
    @foreach ($seo['schema'] ?? [] as $index => $schema)
        <script data-inertia="schema:{{ $index }}" type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
    @endforeach
@else
    <title data-inertia>{{ config('app.name', 'Laravel') }}</title>
@endif
