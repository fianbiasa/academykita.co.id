{{--
    Templat sertifikat resmi KITA.

    Dicetak lewat dompdf, yang hanya memahami sebagian kecil CSS: tidak ada
    flexbox, tidak ada grid, tidak ada transform, dan tidak ada gradien yang
    dapat diandalkan. Rancangan aslinya memakai keempatnya; di sini
    semuanya diterjemahkan ke tabel dan posisi absolut — bukan karena itu
    cara yang baik di peramban, melainkan karena hanya itu yang tergambar
    sama di PDF.

    Tanda tangan dan stempel datang dari penyimpanan privat, bukan dari
    repositori maupun public/. Jalurnya dikirim renderer dan boleh kosong:
    pemasangan yang belum menyalin berkasnya tetap menghasilkan sertifikat
    yang utuh, bukan PDF bergambar rusak.

    A4 TEGAK, mengikuti rancangan aslinya.
--}}
@php
    $gambar = static fn (string $nama): string => resource_path('images/sertifikat/'.$nama);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $certificate->certificate_number }}</title>
    <style>
        @page { margin: 0; }

        body {
            margin: 0;
            font-family: 'DejaVu Sans', sans-serif;
            color: #1e2433;
        }

        .page {
            position: relative;
            width: 210mm;
            height: 297mm;
            background: #ffffff;
            page-break-after: always;
        }
        .page.last { page-break-after: auto; }

        /* --- Pita tepi kiri --- */
        .band {
            position: absolute;
            left: 0; top: 0;
            width: 15mm; height: 297mm;
            background: #1d2764;
        }
        .band-accent {
            position: absolute;
            left: 15mm; top: 0;
            width: 2.2mm; height: 297mm;
            background: #7ac143;
        }

        /*
            Bingkai ganda. Dua elemen nyata, bukan ::before — dompdf
            mengabaikan pseudo-element yang isinya kosong.
        */
        .frame {
            position: absolute;
            top: 10mm; left: 25mm;
            width: 175mm; height: 277mm;
            border: 0.6mm solid #1d2764;
        }
        .frame-inner {
            position: absolute;
            top: 11.6mm; left: 26.6mm;
            width: 171.2mm; height: 273.4mm;
            border: 0.25mm solid #b8975a;
        }

        .content {
            position: absolute;
            top: 25mm; left: 41mm;
            width: 143mm;
            text-align: center;
        }

        /* --- Kepala --- */
        .head { width: 100%; }
        .head td { vertical-align: top; }
        .logo { height: 15mm; }
        .serial {
            text-align: right;
            font-size: 7.5pt;
            color: #6b7285;
            line-height: 1.5;
        }
        .serial b {
            display: block;
            color: #1d2764;
            font-size: 9pt;
        }

        .eyebrow {
            margin-top: 14mm;
            font-size: 9pt;
            font-weight: bold;
            letter-spacing: 0.42em;
            color: #4e9a2a;
            text-transform: uppercase;
        }
        .title {
            font-family: 'DejaVu Serif', serif;
            font-weight: bold;
            color: #1d2764;
            font-size: 38pt;
            line-height: 1;
            letter-spacing: 0.06em;
            margin-top: 3mm;
            text-transform: uppercase;
        }
        .title-en {
            font-size: 9pt;
            letter-spacing: 0.5em;
            color: #6b7285;
            margin-top: 2.5mm;
            text-transform: uppercase;
        }

        /*
            Ornamen pemisah. Belah ketupatnya tidak dapat diputar —
            dompdf mengabaikan transform — jadi digambar sebagai kotak.
        */
        .rule { margin: 7mm auto 6mm; }
        .rule td { padding: 0 1.5mm; }
        .rule .line { width: 26mm; height: 0.3mm; background: #b8975a; font-size: 0; }
        .rule .dot { width: 2.4mm; height: 2.4mm; background: #7ac143; font-size: 0; }

        .label { font-size: 9.5pt; }
        .label em {
            display: block;
            font-size: 8pt;
            color: #6b7285;
            margin-top: 0.6mm;
        }

        .name {
            font-family: 'DejaVu Serif', serif;
            font-weight: bold;
            font-style: italic;
            color: #1d2764;
            font-size: 26pt;
            margin-top: 6mm;
            line-height: 1.15;
        }
        /* Gradien tidak dapat diandalkan di dompdf; garis lurus saja. */
        .name-line {
            width: 120mm;
            height: 0.35mm;
            background: #1d2764;
            margin: 3mm auto 0;
            font-size: 0;
        }
        .participant-id {
            font-size: 7.5pt;
            color: #6b7285;
            letter-spacing: 0.14em;
            margin-top: 2mm;
            text-transform: uppercase;
        }

        .body { margin-top: 7mm; }
        .body p { font-size: 9.5pt; line-height: 1.6; margin: 0; }
        .body p.en {
            font-size: 8pt;
            color: #6b7285;
            font-style: italic;
            margin-top: 2mm;
            line-height: 1.55;
        }

        .program {
            margin-top: 6mm;
            padding: 3.5mm 9mm;
            border-top: 0.25mm solid #d9dee8;
            border-bottom: 0.25mm solid #d9dee8;
        }
        .program .k {
            font-size: 7pt;
            letter-spacing: 0.3em;
            color: #4e9a2a;
            font-weight: bold;
            text-transform: uppercase;
        }
        .program .v {
            font-family: 'DejaVu Serif', serif;
            font-weight: bold;
            font-size: 15pt;
            color: #1d2764;
            margin-top: 1mm;
        }
        .program .e {
            font-size: 8pt;
            color: #6b7285;
            font-style: italic;
            margin-top: 0.5mm;
        }

        .meta { width: 100%; margin-top: 7mm; }
        .meta td {
            width: 33.33%;
            padding: 0 3mm;
            text-align: center;
            vertical-align: top;
        }
        .meta td + td { border-left: 0.25mm solid #d9dee8; }
        .meta .k {
            font-size: 6.8pt;
            letter-spacing: 0.18em;
            color: #6b7285;
            text-transform: uppercase;
            font-weight: bold;
        }
        .meta .v {
            font-size: 9.5pt;
            font-weight: bold;
            color: #1d2764;
            margin-top: 1.4mm;
        }

        /*
            Kaki ditempel ke dasar halaman. Rancangan aslinya memakai
            margin-top:auto di dalam flex column, yang tidak ada di sini.
        */
        /*
            Mengalir setelah blok meta, bukan ditempel ke dasar halaman.
            Posisi absolut bersarang di dalam posisi absolut lain tidak
            dapat diandalkan di dompdf: isinya kerap lolos ke luar
            induknya dan menimpa garis bawah halaman.
        */
        .foot { width: 100%; margin-top: 9mm; }
        .foot td { vertical-align: bottom; }
        .qr img { width: 24mm; height: 24mm; }
        .qr-cap {
            font-size: 5.5pt;
            line-height: 1.25;
            color: #6b7285;
            margin-top: 1.2mm;
            text-align: left;
        }
        .sign { text-align: center; }
        .sign .place { font-size: 8.5pt; }
        /*
            Tanda tangan dan stempel bertumpuk pada ruang yang sama:
            stempelnya bergeser ke kiri, seperti cap basah yang dibubuhkan
            berhimpit dengan tanda tangannya.
        */
        /*
            Stempel dan tanda tangan disusun sebaris dengan tumpang
            tindih lewat margin negatif. Cara aslinya — keduanya absolut
            di dalam kotak relatif — membuat dompdf melemparkan gambarnya
            ke luar kaki halaman.
        */
        .sign .ink { height: 17mm; }
        .sign .cap { height: 15mm; vertical-align: middle; }
        .sign .ttd { height: 16mm; vertical-align: middle; margin-left: -8mm; }
        .sign .who {
            font-weight: bold;
            font-size: 10pt;
            color: #1d2764;
            border-top: 0.35mm solid #1d2764;
            padding-top: 2mm;
        }
        .sign .role { font-size: 8.5pt; font-weight: bold; margin-top: 0.8mm; }
        .sign .role em {
            display: block;
            font-weight: normal;
            font-size: 7.5pt;
            color: #6b7285;
        }

        .bottom-strip {
            position: absolute;
            left: 25mm; bottom: 4mm;
            width: 175mm;
            font-size: 6.5pt;
            color: #6b7285;
            text-align: center;
            letter-spacing: 0.12em;
        }

        /* --- Halaman lampiran --- */
        .p2-content {
            position: absolute;
            top: 24mm; left: 41mm;
            width: 143mm;
            text-align: left;
        }
        .p2-title h2 {
            font-family: 'DejaVu Serif', serif;
            font-size: 20pt;
            color: #1d2764;
            margin: 1.5mm 0 0;
        }
        .p2-title .eyebrow { margin-top: 0; letter-spacing: 0.3em; font-size: 8pt; }
        .p2-title .sub { font-size: 8.5pt; color: #6b7285; margin-top: 1.5mm; }
        .p2-title .sub b { color: #1d2764; }

        table.units { width: 100%; border-collapse: collapse; margin-top: 6mm; }
        table.units thead th {
            background: #1d2764;
            color: #ffffff;
            font-size: 7.5pt;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            padding: 2.6mm 3mm;
            text-align: left;
        }
        table.units thead th em {
            display: block;
            font-weight: normal;
            font-size: 6.5pt;
            text-transform: none;
        }
        table.units thead th.no { width: 13mm; text-align: center; }
        table.units tbody td {
            padding: 1.7mm 3mm;
            border-bottom: 0.25mm solid #d9dee8;
            vertical-align: top;
            font-size: 8.5pt;
        }
        table.units tbody td.no { text-align: center; color: #6b7285; }
        table.units tbody td em {
            display: block;
            font-size: 7pt;
            color: #6b7285;
            font-style: italic;
            margin-top: 0.4mm;
        }
        .units-empty {
            margin-top: 6mm;
            font-size: 8.5pt;
            color: #6b7285;
            font-style: italic;
        }
    </style>
</head>
<body>

{{-- ====================== Halaman 1: sertifikat ====================== --}}
<div class="page">
    <div class="band"></div>
    <div class="band-accent"></div>
    <div class="frame"></div>
    <div class="frame-inner"></div>

    <div class="content">
        <table class="head">
            <tr>
                <td><img class="logo" src="{{ $gambar('logo.png') }}" alt=""></td>
                <td class="serial">
                    Nomor Sertifikat · Certificate No.
                    <b>{{ $certificate->certificate_number }}</b>
                </td>
            </tr>
        </table>

        <div class="eyebrow">Pelatihan &amp; Uji Kompetensi</div>
        <div class="title">Sertifikat</div>
        <div class="title-en">Certificate of Completion</div>

        <table class="rule">
            <tr>
                <td class="line"></td>
                <td class="dot"></td>
                <td class="line"></td>
            </tr>
        </table>

        <div class="label">
            Dengan ini diberikan kepada
            <em>This certificate is proudly presented to</em>
        </div>

        <div class="name">{{ $certificate->holder_name }}</div>
        <div class="name-line"></div>
        @if ($participantNumber !== null)
            <div class="participant-id">No. Peserta · {{ $participantNumber }}</div>
        @endif

        <div class="body">
            <p>
                Telah mengikuti dan menyelesaikan seluruh rangkaian pelatihan
                dengan baik serta dinyatakan memenuhi kompetensi dasar sesuai
                kurikulum yang ditetapkan.
            </p>
            <p class="en">
                Has attended and successfully completed the entire training
                programme and is hereby declared to meet the basic competency
                in accordance with the established curriculum.
            </p>
        </div>

        <div class="program">
            <div class="k">Program Pelatihan · Training Programme</div>
            <div class="v">{{ $certificate->scheme_name }}</div>
            @if ($schemeNameEn !== null)
                <div class="e">{{ $schemeNameEn }}</div>
            @endif
        </div>

        <table class="meta">
            <tr>
                <td>
                    <div class="k">Periode · Period</div>
                    <div class="v">{{ $period }}</div>
                </td>
                <td>
                    <div class="k">Durasi · Duration</div>
                    <div class="v">{{ $duration }}</div>
                </td>
                <td>
                    <div class="k">Tempat · Venue</div>
                    <div class="v">{{ $venue }}</div>
                </td>
            </tr>
        </table>

        <table class="foot">
            <tr>
                <td width="22%">
                    <div class="qr"><img src="{{ $qr }}" alt=""></div>
                    <div class="qr-cap">Verifikasi keaslian<br>{{ $verificationHost }}</div>
                </td>
                <td width="56%" class="sign">
                    <div class="place">{{ $signedPlace }}, {{ $signedDate }}</div>
                    <div class="ink">
                        @if ($stampPath !== null)
                            <img class="cap" src="{{ $stampPath }}" alt="">
                        @endif
                        @if ($signaturePath !== null)
                            <img class="ttd" src="{{ $signaturePath }}" alt="">
                        @endif
                    </div>
                    <div class="who">{{ $signatoryName }}</div>
                    <div class="role">
                        {{ $signatoryRole }}
                        <em>{{ $signatoryRoleEn }}</em>
                    </div>
                </td>
                <td width="22%"></td>
            </tr>
        </table>
    </div>

    <div class="bottom-strip">
        {{ mb_strtoupper($company['name']) }} · {{ mb_strtoupper($verificationHost) }}
    </div>
</div>

{{-- ====================== Halaman 2: lampiran ====================== --}}
<div class="page last">
    <div class="band"></div>
    <div class="band-accent"></div>
    <div class="frame"></div>
    <div class="frame-inner"></div>

    <div class="p2-content">
        <table class="head">
            <tr>
                <td><img class="logo" src="{{ $gambar('logo.png') }}" alt=""></td>
                <td class="serial">
                    Lampiran Sertifikat
                    <b>{{ $certificate->certificate_number }}</b>
                </td>
            </tr>
        </table>

        <div class="p2-title">
            <div class="eyebrow">Lampiran · Appendix</div>
            <h2>Kurikulum Pelatihan</h2>
            <div class="sub">
                Training Curriculum — <b>{{ $certificate->scheme_name }}</b>
            </div>
        </div>

        @if ($units === [])
            {{--
                Kurikulum belum diisi pada skemanya. Lampirannya tetap
                dicetak dengan keterangan apa adanya, bukan dibiarkan
                kosong: halaman yang hanya berisi judul membuat pemeriksa
                mengira berkasnya rusak.
            --}}
            <p class="units-empty">
                Rincian kurikulum belum dicantumkan pada skema pelatihan ini.
            </p>
        @else
            <table class="units">
                <thead>
                    <tr>
                        <th class="no">No.</th>
                        <th>
                            Unit / Materi Pelatihan
                            <em>Training Unit / Module</em>
                        </th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($units as $i => $baris)
                        <tr>
                            <td class="no">{{ $i + 1 }}</td>
                            <td>
                                {{ $baris['id'] }}
                                @if ($baris['en'] !== null)
                                    <em>{{ $baris['en'] }}</em>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <div class="bottom-strip">
        {{ mb_strtoupper($company['name']) }} · {{ mb_strtoupper($verificationHost) }}
    </div>
</div>

</body>
</html>
