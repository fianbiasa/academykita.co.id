<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Scheduling\Tests\Feature;

use App\Modules\Catalog\Models\TrainingScheme;
use App\Modules\Corporate\Models\Company;
use App\Modules\Scheduling\Enums\BatchMentorRole;
use App\Modules\Scheduling\Models\Batch;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Penugasan pengajar pada sebuah batch.
 *
 * Seluruh halaman mentor menyaring lewat tabel `batch_mentors`. Sebelum
 * penugasan ini dapat diisi, tabelnya hanya pernah ditulis penyemai demo
 * — sehingga setiap mentor membuka area kerjanya dan menemukan daftar
 * batch kosong, tanpa dapat merekam presensi maupun menilai asesmen.
 */
class PenugasanPengajarBatchTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $ganti
     * @return array<string, mixed>
     */
    private function isian(array $ganti = []): array
    {
        return [
            'training_scheme_id' => TrainingScheme::factory()->create()->id,
            'code' => 'UJI-2026-01',
            'delivery_mode' => 'offline',
            'start_date' => now()->addMonth()->toDateString(),
            'end_date' => now()->addMonth()->addDays(3)->toDateString(),
            'quota' => 20,
            'price' => 2_500_000,
            'status' => 'open',
            ...$ganti,
        ];
    }

    #[Test]
    public function pengajar_yang_ditugaskan_tersimpan_beserta_peran_dan_honornya(): void
    {
        $pengajar = User::factory()->mentor()->create();

        $this->actingAs(User::factory()->owner()->create())
            ->post(route('admin.batches.store'), $this->isian([
                'mentors' => [
                    ['user_id' => $pengajar->id, 'role' => 'lead', 'fee' => '1500000'],
                ],
            ]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('batch_mentors', [
            'user_id' => $pengajar->id,
            'role' => BatchMentorRole::Lead->value,
            'fee' => 1500000,
        ]);
    }

    /**
     * Memeriksa keberadaan id saja membuat siapa pun yang punya akun —
     * seorang peserta, misalnya — dapat ditugaskan mengajar lewat id yang
     * dikirim sendiri, lengkap dengan hak membuka daftar peserta batch
     * itu dan merekam presensi mereka.
     */
    #[Test]
    public function akun_yang_bukan_pengajar_ditolak(): void
    {
        $peserta = User::factory()->participant()->create();

        $this->actingAs(User::factory()->owner()->create())
            ->post(route('admin.batches.store'), $this->isian([
                'mentors' => [['user_id' => $peserta->id, 'role' => 'lead']],
            ]))
            ->assertSessionHasErrors('mentors.0.user_id');

        $this->assertDatabaseCount('batch_mentors', 0);
    }

    /**
     * Satu orang boleh muncul dua kali pada batch yang sama dengan peran
     * berbeda — instruktur utama yang juga asesornya. Kunci uniknya
     * memang (batch, pengajar, peran).
     */
    #[Test]
    public function satu_orang_boleh_memegang_dua_peran_pada_batch_yang_sama(): void
    {
        $pengajar = User::factory()->mentor()->create();

        $this->actingAs(User::factory()->owner()->create())
            ->post(route('admin.batches.store'), $this->isian([
                'mentors' => [
                    ['user_id' => $pengajar->id, 'role' => 'lead'],
                    ['user_id' => $pengajar->id, 'role' => 'assessor'],
                ],
            ]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('batch_mentors', 2);
    }

    /**
     * Dua baris yang persis sama adalah kekeliruan mengisi formulir.
     * Jawabannya bukan layar galat dari indeks unik yang menabrak,
     * melainkan baris kembarnya diabaikan.
     */
    #[Test]
    public function baris_kembar_tidak_menabrak_indeks_unik(): void
    {
        $pengajar = User::factory()->mentor()->create();

        $this->actingAs(User::factory()->owner()->create())
            ->post(route('admin.batches.store'), $this->isian([
                'mentors' => [
                    ['user_id' => $pengajar->id, 'role' => 'lead'],
                    ['user_id' => $pengajar->id, 'role' => 'lead'],
                ],
            ]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('batch_mentors', 1);
    }

    #[Test]
    public function baris_tanpa_pengajar_dilewati(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->post(route('admin.batches.store'), $this->isian([
                'mentors' => [['user_id' => null, 'role' => 'lead', 'fee' => null]],
            ]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('batch_mentors', 0);
    }

    /**
     * Menyunting batch tanpa menyentuh bagian pengajar tidak boleh
     * menghapus penugasannya. Formulirnya selalu mengirim ulang seluruh
     * baris, jadi yang diuji di sini adalah bahwa penulisan ulang itu
     * memulihkan keadaan yang sama.
     */
    #[Test]
    public function menyunting_batch_mempertahankan_penugasan_yang_dikirim_ulang(): void
    {
        $pengajar = User::factory()->mentor()->create();
        $batch = Batch::factory()->create();
        $batch->mentors()->attach($pengajar->id, ['role' => 'lead', 'fee' => 1_000_000]);

        $this->actingAs(User::factory()->owner()->create())
            ->put(route('admin.batches.update', $batch), $this->isian([
                'training_scheme_id' => $batch->training_scheme_id,
                'code' => $batch->code,
                'quota' => 30,
                'mentors' => [
                    ['user_id' => $pengajar->id, 'role' => 'lead', 'fee' => '1000000'],
                ],
            ]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('batch_mentors', 1);
        $this->assertDatabaseHas('batches', ['id' => $batch->id, 'quota' => 30]);
    }

    /**
     * Mentor hanya melihat batch yang ditugaskan kepadanya — inilah yang
     * membuat penugasan ini ada gunanya sama sekali.
     */
    /**
     * Lima kolom ini sudah lama diterima StoreBatchRequest tetapi tidak
     * pernah ada di formulirnya. Akibat yang paling terasa: batch
     * Daring tidak punya tempat untuk tautan meeting-nya.
     */
    #[Test]
    public function judul_tautan_meeting_peta_dan_catatan_ikut_tersimpan(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->post(route('admin.batches.store'), $this->isian([
                'title' => 'Angkatan Khusus Desember',
                'delivery_mode' => 'online',
                'maps_url' => 'https://maps.app.goo.gl/contoh',
                'online_meeting_url' => 'https://meet.google.com/abc-defg-hij',
                'notes' => 'Permintaan PT Contoh, instruktur tamu.',
            ]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('batches', [
            'code' => 'UJI-2026-01',
            'title' => 'Angkatan Khusus Desember',
            'maps_url' => 'https://maps.app.goo.gl/contoh',
            'online_meeting_url' => 'https://meet.google.com/abc-defg-hij',
            'notes' => 'Permintaan PT Contoh, instruktur tamu.',
        ]);
    }

    #[Test]
    public function tautan_yang_bukan_url_ditolak(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->post(route('admin.batches.store'), $this->isian([
                'online_meeting_url' => 'bukan-alamat',
            ]))
            ->assertSessionHasErrors('online_meeting_url');

        $this->assertDatabaseCount('batches', 0);
    }

    /**
     * `batches.company_id` ada sejak F0 dan sudah disaring
     * `publiclyVisible()`, tetapi perusahaannya tidak pernah dapat
     * dipilih — modulnya tidak boleh disentuh Scheduling sampai peta
     * ketergantungannya diperbarui.
     */
    #[Test]
    public function batch_dapat_ditandai_milik_sebuah_perusahaan(): void
    {
        $perusahaan = Company::factory()->create();

        $this->actingAs(User::factory()->owner()->create())
            ->post(route('admin.batches.store'), $this->isian([
                'company_id' => $perusahaan->id,
            ]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('batches', [
            'code' => 'UJI-2026-01',
            'company_id' => $perusahaan->id,
        ]);
    }

    /**
     * Inilah seluruh gunanya kolom itu: batch in-house tidak boleh
     * terbaca sebagai jadwal publik yang dapat didaftari siapa pun.
     */
    #[Test]
    public function batch_milik_perusahaan_hilang_dari_jadwal_publik(): void
    {
        $perusahaan = Company::factory()->create();

        $publik = Batch::factory()->create([
            'code' => 'PUBLIK-2026',
            'status' => 'open',
            'company_id' => null,
        ]);
        $privat = Batch::factory()->create([
            'code' => 'PRIVAT-2026',
            'status' => 'open',
            'company_id' => $perusahaan->id,
        ]);

        $terlihat = Batch::publiclyVisible()->pluck('code')->all();

        $this->assertContains($publik->code, $terlihat);
        $this->assertNotContains($privat->code, $terlihat);
    }

    #[Test]
    public function perusahaan_yang_tidak_ada_ditolak(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->post(route('admin.batches.store'), $this->isian([
                'company_id' => 999999,
            ]))
            ->assertSessionHasErrors('company_id');

        $this->assertDatabaseCount('batches', 0);
    }

    #[Test]
    public function mentor_hanya_melihat_batch_yang_ditugaskan_kepadanya(): void
    {
        $pengajar = User::factory()->mentor()->create();
        $miliknya = Batch::factory()->create(['code' => 'MILIK-SAYA']);
        Batch::factory()->create(['code' => 'BUKAN-MILIK-SAYA']);

        $miliknya->mentors()->attach($pengajar->id, ['role' => 'lead']);

        $this->actingAs($pengajar)
            ->get(route('mentor.batches.index'))
            ->assertOk()
            ->assertSee('MILIK-SAYA')
            ->assertDontSee('BUKAN-MILIK-SAYA');
    }
}
