<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Services;

use App\Modules\Platform\Contracts\AvatarResolver;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * Menentukan apakah sebuah alamat email punya Gravatar.
 *
 * Rancangan pertama menyerahkan pemeriksaan itu kepada peramban: alamat
 * Gravatar dipasang apa adanya dengan `d=404`, lalu komponen Avatar jatuh
 * ke inisial ketika gambarnya gagal dimuat. Hasilnya bekerja, tetapi
 * buruk — hampir tidak ada peserta pelatihan K3 yang punya Gravatar,
 * sehingga SETIAP muat halaman menembakkan dua permintaan yang pasti
 * gagal, dan console dipenuhi 404 merah yang menenggelamkan galat
 * sungguhan.
 *
 * Sekarang pemeriksaannya dilakukan sekali di server lalu disimpan di
 * cache. Peramban hanya menerima alamat Gravatar bila gambarnya memang
 * ada; selebihnya tidak ada permintaan sama sekali, dan inisial langsung
 * ditampilkan.
 *
 * Efek sampingnya baik untuk privasi: hash alamat email hanya sampai ke
 * Automattic untuk orang yang memang sudah terdaftar di sana.
 */
class GravatarResolver implements AvatarResolver
{
    private const PREFIX = 'gravatar:';

    /**
     * Jawaban "ada" disimpan lama — orang jarang menghapus Gravatar-nya.
     */
    private const SIMPAN_ADA_HARI = 30;

    /**
     * Jawaban "tidak ada" disimpan singkat. Nilai ini juga yang tercatat
     * ketika gravatar.com sedang tidak dapat dihubungi, dan gangguan
     * sementara tidak boleh mengosongkan avatar selama sebulan.
     */
    private const SIMPAN_TIDAK_ADA_HARI = 1;

    /**
     * Alamat gambar, atau null bila alamat email itu tidak punya Gravatar.
     */
    public function urlFor(string $email, int $size = 160): ?string
    {
        $hash = $this->hash($email);
        $kunci = self::PREFIX.$hash;

        $tersimpan = Cache::get($kunci);

        if (is_bool($tersimpan)) {
            return $tersimpan ? $this->url($hash, $size) : null;
        }

        $ada = $this->periksa($hash);

        Cache::put(
            $kunci,
            $ada,
            now()->addDays($ada ? self::SIMPAN_ADA_HARI : self::SIMPAN_TIDAK_ADA_HARI),
        );

        return $ada ? $this->url($hash, $size) : null;
    }

    /**
     * SHA-256 atas alamat huruf kecil tanpa spasi tepi.
     *
     * Bukan MD5: keduanya masih dilayani Gravatar, tetapi MD5 adalah
     * fungsi hash yang sudah patah dan rutin ditandai pemindai keamanan.
     */
    private function hash(string $email): string
    {
        return hash('sha256', Str::lower(trim($email)));
    }

    private function url(string $hash, int $size): string
    {
        /*
         * `d=404` tetap dipasang meskipun keberadaannya sudah diperiksa.
         * Hasil pemeriksaan berumur sampai 30 hari, dan pemilik Gravatar
         * boleh menghapusnya kapan saja; tanpa parameter itu, yang tampil
         * adalah siluet abu-abu bawaan Gravatar, bukan inisial kita.
         */
        return sprintf('https://www.gravatar.com/avatar/%s?s=%d&d=404', $hash, $size);
    }

    /**
     * Satu permintaan HEAD dengan tenggat pendek.
     *
     * Kegagalan apa pun — jaringan, DNS, tenggat — dibaca sebagai "tidak
     * punya Gravatar". Avatar bukan alasan yang cukup untuk menahan satu
     * halaman pun, apalagi menjatuhkannya.
     */
    private function periksa(string $hash): bool
    {
        try {
            return Http::timeout(2)
                ->connectTimeout(1)
                ->head($this->url($hash, 160))
                ->successful();
        } catch (Throwable) {
            return false;
        }
    }
}
