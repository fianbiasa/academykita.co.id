<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Shared\Services;

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

/**
 * Pembuat kode QR.
 *
 * SVG dipakai untuk peramban. Untuk PDF disediakan PNG: dompdf memang
 * mengenal SVG, tetapi lewat pustaka terpisah yang hanya memahami sebagian
 * bentuknya — dan sebuah QR yang tergambar setengah tetap terlihat seperti
 * QR, hanya saja tidak bisa dipindai. PNG tidak punya cara gagal seperti
 * itu.
 */
class QrCodeRenderer
{
    public function svg(string $text, int $size = 320): string
    {
        $writer = new Writer(new ImageRenderer(new RendererStyle($size), new SvgImageBackEnd));

        return $writer->writeString($text);
    }

    /**
     * PNG sebagai data URI, siap ditaruh pada atribut src.
     *
     * Digambar sendiri dari matriksnya dengan GD, bukan lewat backend
     * Imagick milik bacon: Imagick tidak selalu terpasang di hosting
     * bersama, sedangkan GD praktis selalu ada.
     *
     * @param  int  $moduleSize  sisi satu kotak QR dalam piksel
     */
    public function pngDataUri(string $text, int $moduleSize = 6, int $quietZone = 4): string
    {
        $moduleSize = max(1, $moduleSize);
        $quietZone = max(0, $quietZone);

        $matrix = Encoder::encode($text, ErrorCorrectionLevel::M())->getMatrix();
        $modules = $matrix->getWidth();
        $side = max(1, ($modules + $quietZone * 2) * $moduleSize);

        $image = imagecreatetruecolor($side, $side);
        $white = (int) imagecolorallocate($image, 255, 255, 255);
        $black = (int) imagecolorallocate($image, 0, 0, 0);
        imagefilledrectangle($image, 0, 0, $side - 1, $side - 1, $white);

        for ($y = 0; $y < $modules; $y++) {
            for ($x = 0; $x < $modules; $x++) {
                if ($matrix->get($x, $y) !== 1) {
                    continue;
                }

                $left = ($x + $quietZone) * $moduleSize;
                $top = ($y + $quietZone) * $moduleSize;

                imagefilledrectangle(
                    $image,
                    $left,
                    $top,
                    $left + $moduleSize - 1,
                    $top + $moduleSize - 1,
                    $black,
                );
            }
        }

        ob_start();
        imagepng($image, null, 9);
        $png = (string) ob_get_clean();
        imagedestroy($image);

        return 'data:image/png;base64,'.base64_encode($png);
    }
}
