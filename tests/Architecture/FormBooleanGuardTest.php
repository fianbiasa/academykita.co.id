<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace Tests\Architecture;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * Menjaga agar tanda boolean di form admin benar-benar dapat dimatikan.
 *
 * Peramban tidak menyertakan checkbox yang tak tercentang dalam pengiriman
 * form. Akibatnya kunci itu hilang dari `$request->validated()`, nilai lama
 * bertahan, dan admin melihat pesan "berhasil disimpan" atas perubahan yang
 * tidak pernah terjadi. Tidak ada galat, tidak ada jejak di log.
 *
 * Kegagalan sediam itu tidak akan tertangkap tes HTTP mana pun — mereka
 * mengirim payload sendiri, bukan payload yang disusun peramban. Karena itu
 * invariannya dijaga pada sumbernya, dengan cara yang sama seperti
 * ConcurrencyGuardTest menjaga penguncian baris.
 */
class FormBooleanGuardTest extends TestCase
{
    private const FIELD_COMPONENT = 'resources/js/components/admin/resource-field.tsx';

    #[Test]
    public function checkbox_bersama_ikut_mengirim_keadaan_tidak_tercentang(): void
    {
        $contents = $this->read(self::FIELD_COMPONENT);

        $this->assertStringContainsString(
            '<input type="hidden" name={name} value="0" />',
            $contents,
            'CheckboxField kehilangan kolom tersembunyinya: tanda yang dimatikan tidak akan pernah tersimpan.',
        );
    }

    /**
     * Halaman admin wajib memakai CheckboxField, bukan Checkbox mentah.
     *
     * Checkbox mentah di dalam form membawa kembali cacat yang sama persis,
     * satu halaman pada satu waktu.
     */
    #[Test]
    public function halaman_admin_tidak_memakai_checkbox_mentah(): void
    {
        $violations = [];

        foreach ($this->filesIn('resources/js/pages/admin') as $path => $contents) {
            if (preg_match('/<Checkbox(?!Field)\b/', $contents) === 1) {
                $violations[] = $path;
            }
        }

        $this->assertSame(
            [],
            $violations,
            "Halaman berikut memakai <Checkbox> mentah, bukan CheckboxField:\n".implode("\n", $violations),
        );
    }

    /**
     * @return array<string, string>
     */
    private function filesIn(string $relative): array
    {
        $root = dirname(__DIR__, 2).'/'.$relative;
        $files = [];

        /** @var SplFileInfo $file */
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root)) as $file) {
            if ($file->isFile() && $file->getExtension() === 'tsx') {
                $files[$relative.'/'.$file->getFilename()] = (string) file_get_contents($file->getPathname());
            }
        }

        return $files;
    }

    private function read(string $relative): string
    {
        $path = dirname(__DIR__, 2).'/'.$relative;

        $this->assertFileExists($path);

        return (string) file_get_contents($path);
    }
}
