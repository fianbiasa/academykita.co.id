{{--
    Templat sertifikat.

    Dicetak lewat dompdf, yang hanya memahami sebagian kecil CSS: tidak ada
    flexbox, tidak ada grid. Tata letaknya memakai posisi absolut dan tabel
    — bukan karena itu cara yang baik di peramban, melainkan karena hanya
    itu yang dapat diandalkan di sini.

    Rancangan resmi KITA (logo, pita, tanda tangan) belum tersedia; berkas
    ini menyediakan kerangka yang rapi dan netral untuk menggantikannya
    tanpa mengubah kode.
--}}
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
            color: #111827;
        }
        .sheet {
            position: relative;
            width: 297mm;
            height: 210mm;
        }
        /*
         * Lebar dan tinggi ditulis tegas, bukan lewat pasangan
         * right/bottom: dompdf tidak selalu menurunkan ukuran sebuah kotak
         * berposisi absolut dari kedua sisinya, dan bingkai yang lahir
         * tanpa ukuran terpotong di tepi kertas.
         */
        .frame {
            position: absolute;
            top: 8mm; left: 8mm;
            width: 277mm; height: 190mm;
            border: 0.8mm solid #1D2764;
        }
        .frame-inner {
            position: absolute;
            top: 3mm; left: 3mm;
            width: 269mm; height: 182mm;
            border: 0.4mm solid #15803D;
        }
        .content { position: absolute; top: 20mm; left: 24mm; width: 249mm; }
        .issuer { font-size: 9pt; letter-spacing: 2pt; color: #15803D; text-transform: uppercase; }
        .org { font-size: 17pt; font-weight: bold; color: #1D2764; margin-top: 2mm; }
        .org-sub { font-size: 8pt; color: #4B5563; margin-top: 1mm; }
        .kind { font-size: 24pt; font-weight: bold; color: #1D2764; margin-top: 10mm; letter-spacing: 1pt; }
        .number { font-size: 9.5pt; color: #4B5563; margin-top: 2mm; }
        .lead { font-size: 10pt; color: #374151; margin-top: 9mm; }
        .holder {
            font-size: 22pt;
            font-weight: bold;
            color: #111827;
            margin-top: 3mm;
            padding-bottom: 2mm;
            border-bottom: 0.4mm solid #D1D5DB;
        }
        .scheme { font-size: 13pt; color: #1D2764; margin-top: 6mm; font-weight: bold; }
        .meta { font-size: 9.5pt; color: #4B5563; margin-top: 3mm; }
        /*
         * Baris kaki disusun dari tiga kotak berposisi absolut, bukan dari
         * sebuah tabel. Tata letak tabel otomatis dompdf melebar mengikuti
         * isinya dan mendorong kolom terakhir ke luar kertas begitu cap
         * status muncul; koordinat tetap tidak punya cara gagal seperti
         * itu.
         *
         * Memakai top, bukan bottom: pada dompdf 'bottom' dihitung setelah
         * tinggi isinya diketahui, dan hasilnya meleset ke luar bingkai.
         */
        .foot-qr, .foot-stamp, .foot-sign { position: absolute; top: 150mm; }
        .foot-qr { left: 24mm; width: 70mm; }
        .foot-stamp { left: 104mm; width: 86mm; text-align: center; }
        .foot-sign { left: 196mm; width: 77mm; text-align: center; }
        .qr { width: 26mm; height: 26mm; }
        .verify { font-size: 7.5pt; color: #6B7280; }
        .sign-line {
            border-top: 0.3mm solid #9CA3AF;
            margin-top: 20mm;
            padding-top: 1.5mm;
            font-size: 8.5pt;
            color: #4B5563;
        }
        .void {
            display: inline-block;
            border: 0.8mm solid #DC2626;
            padding: 2.5mm 5mm;
            font-size: 16pt;
            font-weight: bold;
            letter-spacing: 2pt;
            text-transform: uppercase;
            color: #DC2626;
        }
    </style>
</head>
<body>
<div class="sheet">
    <div class="frame"><div class="frame-inner"></div></div>

    <div class="content">
        <div class="issuer">{{ $certificate->issuer->label() }}</div>
        <div class="org">{{ $company['name'] }}</div>
        @if ($company['status'] !== '')
            <div class="org-sub">{{ $company['status'] }}</div>
        @endif

        <div class="kind">{{ $certificate->type->label() }}</div>
        <div class="number">Nomor: {{ $certificate->certificate_number }}</div>

        <div class="lead">Diberikan kepada</div>
        <div class="holder">{{ $certificate->holder_name }}</div>

        <div class="scheme">{{ $certificate->scheme_name }}</div>
        <div class="meta">
            Diterbitkan {{ $certificate->issued_at->translatedFormat('d F Y') }}
            @if ($certificate->valid_until !== null)
                &nbsp;&middot;&nbsp; Berlaku sampai {{ $certificate->valid_until->translatedFormat('d F Y') }}
            @else
                &nbsp;&middot;&nbsp; Tanpa batas masa berlaku
            @endif
        </div>
    </div>

    <div class="foot-qr">
        <img class="qr" src="{{ $qr }}" alt="">
        <div class="verify">Pindai untuk memverifikasi<br>{{ $verificationUrl }}</div>
    </div>

    {{--
        Salinan yang dicetak setelah pencabutan tidak boleh terlihat sah.
        Tandanya dicetak di badan sertifikat, bukan hanya di halaman
        verifikasi, karena lembaran itulah yang beredar.
    --}}
    @if (! $certificate->isValid())
        <div class="foot-stamp">
            <span class="void">{{ $certificate->status->label() }}</span>
        </div>
    @endif

    <div class="foot-sign">
        <div class="sign-line">
            {{ $company['legal_name'] !== '' ? $company['legal_name'] : $company['name'] }}
        </div>
    </div>
</div>
</body>
</html>
