<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Content\Tests\Feature;

use App\Modules\Content\Database\Seeders\FaqSeeder;
use App\Modules\Content\Models\Faq;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Isi bawaan halaman Pertanyaan yang Sering Diajukan.
 *
 * Halamannya sudah tayang dan ditautkan dari navigasi jauh sebelum
 * tabelnya terisi, sehingga pengunjung menemukan halaman hampa tanpa
 * satu pun galat yang memberi tahu siapa pun.
 */
class FaqBawaanTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Kelompok yang dikenali halaman admin dan kamus label dwibahasa.
     *
     * Kelompok di luar daftar ini tetap tersimpan — kolomnya hanya
     * string — tetapi halaman publik tidak menemukan labelnya, sehingga
     * pertanyaannya muncul di bawah judul kosong atau tidak muncul sama
     * sekali. Satu salah ketik di penyemai sudah cukup.
     */
    private const KELOMPOK_SAH = [
        'umum', 'pendaftaran', 'pembayaran', 'pelatihan', 'sertifikat',
    ];

    #[Test]
    public function halaman_faq_menampilkan_pertanyaan_bawaan(): void
    {
        $this->seed(FaqSeeder::class);

        $this->get('/faq')
            ->assertOk()
            ->assertSee('Berapa kehadiran minimum agar sertifikat bisa terbit?');
    }

    #[Test]
    public function seluruh_pertanyaan_terbit_dan_berkelompok_sah(): void
    {
        $this->seed(FaqSeeder::class);

        $faqs = Faq::all();

        $this->assertGreaterThanOrEqual(15, $faqs->count());

        foreach ($faqs as $faq) {
            $this->assertTrue($faq->is_published, "\"{$faq->question}\" tidak terbit.");
            $this->assertContains(
                $faq->group,
                self::KELOMPOK_SAH,
                "Kelompok \"{$faq->group}\" tidak dikenali halaman publik.",
            );
        }
    }

    /**
     * Setiap kelompok terwakili.
     *
     * Halaman publik menyusun daftarnya dari kelompok yang benar-benar
     * berisi. Kelompok yang kosong lenyap dari halaman tanpa jejak —
     * pengunjung yang mencari jawaban soal pembayaran, misalnya, tidak
     * menemukan judulnya sama sekali dan mengira pertanyaannya tidak
     * pernah dijawab.
     */
    #[Test]
    public function setiap_kelompok_punya_isi(): void
    {
        $this->seed(FaqSeeder::class);

        foreach (self::KELOMPOK_SAH as $kelompok) {
            $this->assertTrue(
                Faq::where('group', $kelompok)->exists(),
                "Kelompok \"{$kelompok}\" tidak punya satu pun pertanyaan.",
            );
        }
    }

    /**
     * Pagar yang sebenarnya.
     *
     * Penyemai ini berjalan pada SETIAP deploy. Bila ia menimpa, maka
     * jawaban yang sudah disunting KITA — harga, nomor telepon,
     * ketentuan yang berubah — kembali ke naskah bawaan diam-diam setiap
     * kali seseorang menekan deploy, dan tidak ada yang menghubungkan
     * kedua peristiwa itu.
     */
    #[Test]
    public function penyemaian_ulang_tidak_menimpa_jawaban_yang_disunting(): void
    {
        $this->seed(FaqSeeder::class);

        $faq = Faq::where('group', 'pembayaran')->firstOrFail();
        $faq->update(['answer' => 'Jawaban hasil suntingan KITA.']);
        $jumlahSemula = Faq::count();

        $this->seed(FaqSeeder::class);

        $this->assertSame('Jawaban hasil suntingan KITA.', $faq->fresh()->answer);
        $this->assertSame($jumlahSemula, Faq::count());
    }

    /**
     * Jawaban harus muat di kolom yang disediakan halaman admin.
     *
     * Aturan validasinya `max:3000`. Jawaban bawaan yang melampauinya
     * tersimpan lewat penyemai, lalu MENOLAK disimpan begitu staf
     * membuka dan menekan simpan tanpa mengubah apa pun.
     */
    #[Test]
    public function panjang_teks_masih_dalam_batas_formulir_admin(): void
    {
        $this->seed(FaqSeeder::class);

        foreach (Faq::all() as $faq) {
            $this->assertLessThanOrEqual(300, mb_strlen($faq->question));
            $this->assertLessThanOrEqual(3000, mb_strlen($faq->answer));
        }
    }
}
