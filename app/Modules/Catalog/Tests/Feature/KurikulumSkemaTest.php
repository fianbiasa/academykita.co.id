<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Catalog\Tests\Feature;

use App\Modules\Catalog\Models\CertificationBody;
use App\Modules\Catalog\Models\TrainingField;
use App\Modules\Catalog\Models\TrainingScheme;
use App\Modules\Platform\Database\Seeders\SettingSeeder;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Pengisian kurikulum pada skema pelatihan.
 *
 * Kurikulumnya dicetak di lampiran sertifikat, dan kedua bahasanya
 * dipasangkan menurut urutan. Yang dijaga paling ketat di sini adalah
 * pasangan itu: terjemahan yang bergeser menghasilkan sertifikat resmi
 * dengan keterangan yang salah — dan tidak ada yang menyadarinya sampai
 * ada alumni yang memakainya melamar kerja.
 */
class KurikulumSkemaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
    }

    /**
     * @param  array<string, mixed>  $tambahan
     * @return array<string, mixed>
     */
    private function isian(array $tambahan = []): array
    {
        return [
            'training_field_id' => TrainingField::factory()->create()->id,
            'code' => 'UJI-'.fake()->unique()->numberBetween(100, 999),
            'name' => 'Skema Uji',
            'slug' => 'skema-uji-'.fake()->unique()->numberBetween(100, 999),
            'delivery_modes' => ['offline'],
            'certification_body_id' => CertificationBody::factory()->create()->id,
            ...$tambahan,
        ];
    }

    private function simpan(array $tambahan = []): TrainingScheme
    {
        $this->actingAs(User::factory()->owner()->create())
            ->post(route('admin.schemes.store'), $this->isian($tambahan))
            ->assertSessionHasNoErrors();

        return TrainingScheme::latest('id')->sole();
    }

    #[Test]
    public function kurikulum_dua_bahasa_tersimpan(): void
    {
        $scheme = $this->simpan([
            'learning_outcomes' => ['Unit Satu', 'Unit Dua'],
            'learning_outcomes_en' => ['First Unit', 'Second Unit'],
        ]);

        $this->assertSame(['Unit Satu', 'Unit Dua'], $scheme->learning_outcomes);
        $this->assertSame(['First Unit', 'Second Unit'], $scheme->learning_outcomes_en);
    }

    /**
     * Pagar yang sebenarnya.
     *
     * Baris kosong di tengah daftar lahir dari formulir yang barisnya
     * ditambah lalu tidak jadi diisi. Membuangnya di masing-masing daftar
     * secara terpisah menggeser pasangannya: unit kedua mendapat
     * terjemahan unit ketiga.
     */
    #[Test]
    public function baris_kosong_dibuang_berpasangan_tanpa_menggeser_terjemahan(): void
    {
        $scheme = $this->simpan([
            // Baris tengahnya berisi spasi — persis seperti baris yang
            // ditambah staf lalu tidak jadi diisi.
            'learning_outcomes' => ['Unit Satu', '   ', 'Unit Tiga'],
            'learning_outcomes_en' => ['First Unit', '   ', 'Third Unit'],
        ]);

        $this->assertSame(['Unit Satu', 'Unit Tiga'], $scheme->learning_outcomes);
        $this->assertSame(['First Unit', 'Third Unit'], $scheme->learning_outcomes_en);
    }

    /**
     * Unit tanpa nama bukan unit, betapa pun lengkap terjemahannya.
     */
    #[Test]
    public function baris_yang_hanya_berisi_terjemahan_dibuang(): void
    {
        $scheme = $this->simpan([
            'learning_outcomes' => ['Unit Satu', ''],
            'learning_outcomes_en' => ['First Unit', 'Orphan Translation'],
        ]);

        $this->assertSame(['Unit Satu'], $scheme->learning_outcomes);
        $this->assertNotContains('Orphan Translation', $scheme->learning_outcomes_en ?? []);
    }

    /**
     * Terjemahan boleh tertinggal: staf yang baru mengisi sisi Indonesia
     * tetap harus dapat menyimpan.
     */
    #[Test]
    public function terjemahan_boleh_dikosongkan(): void
    {
        $scheme = $this->simpan([
            'learning_outcomes' => ['Unit Satu', 'Unit Dua'],
            'learning_outcomes_en' => ['First Unit'],
        ]);

        $this->assertSame(['Unit Satu', 'Unit Dua'], $scheme->learning_outcomes);
        $this->assertSame(['First Unit', ''], $scheme->learning_outcomes_en);
    }

    /**
     * Persyaratan punya masalah yang sama dengan kurikulum: divalidasi
     * sejak lama, tetapi tidak pernah punya kolom isian — sehingga
     * nilainya kosong di seluruh skema, dan halaman publik menampilkan
     * bagian persyaratan yang tak pernah berisi apa pun.
     */
    #[Test]
    public function persyaratan_peserta_tersimpan(): void
    {
        $scheme = $this->simpan([
            'requirements' => ['Minimal SMA sederajat', 'Usia minimal 18 tahun'],
        ]);

        $this->assertSame(
            ['Minimal SMA sederajat', 'Usia minimal 18 tahun'],
            $scheme->requirements,
        );
    }

    #[Test]
    public function baris_persyaratan_kosong_dibuang(): void
    {
        $scheme = $this->simpan([
            'requirements' => ['Minimal SMA sederajat', '   ', 'Sehat jasmani'],
        ]);

        $this->assertSame(
            ['Minimal SMA sederajat', 'Sehat jasmani'],
            $scheme->requirements,
        );
    }

    #[Test]
    public function halaman_ubah_mengirim_persyaratannya(): void
    {
        $scheme = TrainingScheme::factory()->create([
            'requirements' => ['Minimal SMA sederajat'],
        ]);

        $this->actingAs(User::factory()->owner()->create())
            ->get(route('admin.schemes.edit', $scheme))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('scheme.requirements.0', 'Minimal SMA sederajat')
                ->etc());
    }

    #[Test]
    public function halaman_ubah_mengirim_kurikulumnya_ke_formulir(): void
    {
        $scheme = TrainingScheme::factory()->create([
            'learning_outcomes' => ['Unit Satu'],
            'learning_outcomes_en' => ['First Unit'],
        ]);

        $this->actingAs(User::factory()->owner()->create())
            ->get(route('admin.schemes.edit', $scheme))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('scheme.learning_outcomes.0', 'Unit Satu')
                ->where('scheme.learning_outcomes_en.0', 'First Unit')
                ->etc());
    }
}
