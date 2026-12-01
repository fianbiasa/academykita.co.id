<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace Tests\Unit;

use App\Modules\Platform\Services\WaSend\NomorWhatsApp;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Pembakuan nomor WhatsApp.
 *
 * Peserta mengetik nomornya dengan segala cara. Menyimpannya apa adanya
 * berarti satu orang bisa terdaftar sebagai tiga nomor berbeda, dan
 * pencarian staf meleset tepat ketika paling dibutuhkan.
 */
class NomorWhatsAppTest extends TestCase
{
    /**
     * @return list<array{string, string}>
     */
    public static function bentukYangSah(): array
    {
        return [
            ['081234567890', '6281234567890'],
            ['6281234567890', '6281234567890'],
            ['+6281234567890', '6281234567890'],
            ['+62 812-3456-7890', '6281234567890'],
            ['0812 3456 7890', '6281234567890'],
            ['0812.3456.7890', '6281234567890'],
            // Tanpa awalan sama sekali — nomor seluler Indonesia selalu
            // mulai dari 8 setelah kode negaranya.
            ['81234567890', '6281234567890'],
        ];
    }

    #[Test]
    #[DataProvider('bentukYangSah')]
    public function segala_bentuk_tulisan_menjadi_satu_bentuk_baku(string $masukan, string $harapan): void
    {
        $this->assertSame($harapan, NomorWhatsApp::baku($masukan));
    }

    /**
     * @return list<array{string|null}>
     */
    public static function bentukYangTidakSah(): array
    {
        return [
            [null],
            [''],
            ['bukan nomor'],
            ['021-5551234'],      // telepon rumah, bukan seluler
            ['0812345'],           // terlalu pendek
            ['081234567890123456'], // terlalu panjang
            ['+1 415 555 0100'],   // bukan Indonesia
        ];
    }

    #[Test]
    #[DataProvider('bentukYangTidakSah')]
    public function yang_bukan_nomor_seluler_indonesia_menghasilkan_null(?string $masukan): void
    {
        $this->assertNull(NomorWhatsApp::baku($masukan));
    }

    #[Test]
    public function bentuk_tampilan_mudah_dibaca_staf(): void
    {
        $this->assertSame('+62 812-3456-7890', NomorWhatsApp::tampil('081234567890'));
        $this->assertNull(NomorWhatsApp::tampil('bukan nomor'));
    }
}
