<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Services;

use App\Modules\Platform\Contracts\HtmlSanitizer as Contract;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Pembersih HTML berbasis daftar-izin.
 *
 * Isi artikel, halaman statis, uraian skema, deskripsi acara, dan isi
 * pelajaran disimpan sebagai HTML lalu dirender dengan
 * `dangerouslySetInnerHTML`. Sebelum berkas ini ada, tidak ada pembersih
 * apa pun — dokumen arsitektur sempat mengklaim sebaliknya.
 *
 * Ancamannya bukan tamu: hanya Owner dan Staf yang dapat menulis kolom itu.
 * Yang dicegah adalah ESKALASI — staf berniat buruk, atau staf yang akunnya
 * diambil alih, menyisipkan skrip yang berjalan di peramban Owner dan
 * bertindak atas namanya. Risiko itu naik sejak 2FA dibuat opsional.
 *
 * Memakai symfony/html-sanitizer, bukan pembersih buatan sendiri.
 * Pembersih HTML buatan tangan terkenal mudah salah: yang menentukan bukan
 * daftar tag yang dibuang, melainkan ribuan cara peramban memaafkan markup
 * rusak — dan itulah yang dipelihara pustaka ini.
 */
class AllowlistHtmlSanitizer implements Contract
{
    /**
     * Tag yang diizinkan beserta atributnya.
     *
     * Sengaja sempit: ini daftar yang cukup untuk menulis materi pelatihan,
     * bukan daftar yang cukup untuk membangun halaman. `style`, `class`,
     * dan `id` tidak ada di mana pun — keduanya jalan masuk untuk merusak
     * tata letak halaman yang menampungnya.
     *
     * @var array<string, list<string>>
     */
    private const ALLOWED = [
        'p' => [],
        'br' => [],
        'strong' => [], 'b' => [],
        'em' => [], 'i' => [],
        'u' => [],
        's' => [],
        'h2' => [], 'h3' => [], 'h4' => [],
        'ul' => [], 'ol' => [], 'li' => [],
        'blockquote' => [],
        'code' => [], 'pre' => [],
        'hr' => [],
        'a' => ['href', 'title', 'target', 'rel'],
        'table' => [], 'thead' => [], 'tbody' => [], 'tr' => [], 'th' => [], 'td' => [],
        'img' => ['src', 'alt', 'width', 'height', 'loading'],
    ];

    public function clean(?string $html): ?string
    {
        if ($html === null) {
            return null;
        }

        $bersih = trim($this->sanitizer()->sanitize($html));

        /*
         * Editor kaya meninggalkan satu paragraf kosong ketika isinya
         * dihapus habis. Disamakan dengan null supaya kolom "tanpa isi"
         * benar-benar kosong di basis data, bukan berisi "<p></p>".
         */
        return in_array($bersih, ['', '<p></p>', '<p><br></p>'], true) ? null : $bersih;
    }

    private function sanitizer(): HtmlSanitizer
    {
        $config = (new HtmlSanitizerConfig)
            /*
             * Hanya http(s) dan mailto. Tanpa pembatasan ini, `javascript:`
             * pada href tetap lolos meskipun seluruh tag <script> dibuang.
             */
            ->allowLinkSchemes(['https', 'http', 'mailto'])
            /*
             * Tanpa `data`. Sejak editor kaya mengunggah gambarnya ke disk
             * publik, tidak ada lagi alasan sah untuk menanamkan berkas
             * sebagai base64 di dalam kolom HTML — satu tangkapan layar
             * 2 MB akan menjadi ~2,7 juta huruf dalam satu baris basis
             * data. Ekstensi Image di sisi klien pun menolak base64.
             */
            ->allowMediaSchemes(['https', 'http'])
            /*
             * URL relatif diizinkan. Tanpa keduanya, Symfony membuang
             * atributnya diam-diam: tautan ke halaman sendiri ("/pelatihan"),
             * jangkar dalam halaman ("#syarat"), dan — sejak editor kaya
             * dapat mengunggah gambar — seluruh <img src="/storage/...">
             * kehilangan alamatnya saat disimpan. Ini tidak membuka
             * `javascript:` kembali: alamat berskema tetap diperiksa
             * terhadap daftar skema di atas.
             */
            ->allowRelativeLinks()
            ->allowRelativeMedias()
            // Tautan keluar tidak boleh membawa serta tab aslinya.
            ->forceAttribute('a', 'rel', 'noopener noreferrer');

        foreach (self::ALLOWED as $tag => $attributes) {
            $config = $config->allowElement($tag, $attributes);
        }

        return new HtmlSanitizer($config);
    }
}
