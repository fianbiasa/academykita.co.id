<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Billing\Services\Qris;

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Throwable;

/**
 * Menggambar `qris_string` menjadi QR yang dapat dipindai.
 *
 * Gateway menyediakan `checkout_url` berisi QR siap pakai, tetapi halaman
 * itu berada di domain lain. Peserta yang sudah membuka aplikasi
 * m-banking-nya dan tinggal memindai tidak perlu dilempar ke sana lebih
 * dulu; tautannya tetap diberikan sebagai jalan cadangan.
 *
 * SVG, bukan PNG: tidak menuntut ekstensi gambar apa pun di server, dan
 * tetap tajam ketika peserta memperbesar layarnya untuk memindai.
 */
class QrisQrCode
{
    /**
     * Sisi gambar dalam piksel. Cukup besar untuk dipindai dari layar
     * ponsel lain, cukup kecil untuk tidak membengkakkan muatan halaman.
     */
    private const SIZE = 420;

    private const MARGIN = 2;

    /**
     * Gambar QR sebagai data URI, atau null bila tidak dapat digambar.
     *
     * Sengaja tidak pernah melempar. QR hanyalah kemudahan: kegagalan
     * menggambarnya tidak boleh menjatuhkan halaman tagihan, yang masih
     * memuat nominal, kode bayar, dan tautan halaman pembayaran gateway.
     */
    public function dataUri(?string $payload): ?string
    {
        if ($payload === null || trim($payload) === '') {
            return null;
        }

        try {
            $svg = (new Writer(new ImageRenderer(
                new RendererStyle(self::SIZE, self::MARGIN),
                new SvgImageBackEnd,
            )))->writeString($payload, 'UTF-8', ErrorCorrectionLevel::M());
        } catch (Throwable) {
            return null;
        }

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
