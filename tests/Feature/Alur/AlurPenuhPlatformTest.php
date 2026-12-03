<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace Tests\Feature\Alur;

use App\Modules\Certification\Enums\CertificateType;
use App\Modules\Certification\Models\Certificate;
use App\Modules\Learning\Models\CourseEnrollment;
use App\Modules\Scheduling\Models\Batch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Satu pelatihan, dari halaman kosong sampai sertifikat terbit.
 *
 * Setiap langkah ditempuh lewat permintaan HTTP sungguhan oleh peran
 * yang benar-benar melakukannya — staf, mentor, peserta — bukan lewat
 * factory. Factory membuat baris yang bentuknya kita duga sendiri;
 * hanya controller yang membuktikan bahwa formulirnya benar-benar bisa
 * diisi, validasinya lolos, dan datanya tersambung ke langkah
 * berikutnya.
 *
 * Yang dicari di sini bukan satu fungsi yang salah, melainkan sambungan
 * yang putus di antaranya: skema yang tidak bisa dipilih batch, kelas
 * yang tidak pernah sampai ke peserta, kuis yang tidak punya jalan
 * masuk, sertifikat yang terbit tanpa syaratnya terpenuhi.
 */
class AlurPenuhPlatformTest extends TestCase
{
    use MembangunPelatihan;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanPeran();
    }

    #[Test]
    public function staf_membangun_katalog_dari_bidang_sampai_jadwal(): void
    {
        $bidang = $this->buatBidang();
        $lembaga = $this->buatLembaga();
        $skema = $this->buatSkema($bidang, $lembaga);
        $batch = $this->buatBatch($skema);
        $sesi = $this->buatSesi($batch);

        $this->assertSame($bidang->getKey(), $skema->training_field_id);
        $this->assertSame($lembaga->getKey(), $skema->certification_body_id);
        $this->assertSame($skema->getKey(), $batch->training_scheme_id);
        $this->assertSame($batch->getKey(), $sesi->batch_id);

        // Jadwal yang baru dibuat benar-benar muncul di halaman publik.
        $this->get(route('batches.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('batches.data.0.code', $batch->code)
                ->etc());

        $this->get(route('schemes.show', $skema->slug))->assertOk();
    }

    #[Test]
    public function kelas_online_dan_kuisnya_dapat_disusun_lalu_dikerjakan_peserta(): void
    {
        $bidang = $this->buatBidang();
        $skema = $this->buatSkema($bidang, $this->buatLembaga());
        $batch = $this->buatBatch($skema);
        $kelas = $this->buatKelas($skema);
        $pelajaran = $this->buatPelajaran($kelas);
        $kuis = $this->buatKuis($kelas);
        $soal = $this->buatSoal($kuis);

        $pendaftaran = $this->daftarkanPeserta($batch);
        $this->verifikasi($pendaftaran);

        // Verifikasi membuka akses kelas online skema itu.
        $this->assertDatabaseHas('course_enrollments', [
            'course_id' => $kelas->getKey(),
            'user_id' => $this->peserta->getKey(),
        ]);

        $this->actingAs($this->peserta)
            ->get(route('peserta.courses.show', $kelas->slug))
            ->assertOk();

        // Pelajaran diselesaikan.
        $this->actingAs($this->peserta)
            ->post(route('peserta.lessons.progress', $pelajaran->getKey()), ['completed' => true])
            ->assertSessionHasNoErrors();

        $akses = CourseEnrollment::where('course_id', $kelas->getKey())
            ->where('user_id', $this->peserta->getKey())
            ->firstOrFail();

        $this->assertSame(100, (int) $akses->progress_percent);
        $this->assertNotNull($akses->completed_at, 'Kelas dengan satu pelajaran yang selesai harus tercatat tuntas.');

        // Kuis dikerjakan.
        $percobaan = $this->kerjakanKuis($kuis, $soal);

        $this->assertTrue((bool) $percobaan->is_passed, 'Jawaban benar seluruhnya harus lulus.');
    }

    #[Test]
    public function presensi_asesmen_dan_sertifikat_menutup_alurnya(): void
    {
        $bidang = $this->buatBidang();
        $skema = $this->buatSkema($bidang, $this->buatLembaga());
        $batch = $this->buatBatch($skema);
        $sesi = $this->buatSesi($batch);

        $pendaftaran = $this->daftarkanPeserta($batch);
        $this->verifikasi($pendaftaran);

        // Mentor merekam presensi.
        $this->actingAs($this->mentor)
            ->post(route('mentor.sessions.attendance', $sesi->getKey()), [
                'attendance' => [
                    $pendaftaran->getKey() => ['status' => 'present'],
                ],
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('attendances', [
            'enrollment_id' => $pendaftaran->getKey(),
            'batch_session_id' => $sesi->getKey(),
            'status' => 'present',
        ]);

        /*
         * Lisensi asesor diberikan staf lebih dulu. Tanpanya layar
         * asesmen menolak dengan 403 — dan karena penolakan itu bukan
         * galat validasi, formulir yang dikirim mentor lenyap tanpa
         * pesan apa pun.
         */
        $this->berikanLisensiAsesor();

        // Mentor menyatakan peserta kompeten.
        $this->actingAs($this->mentor)
            ->post(route('mentor.assessments.store', $pendaftaran->getKey()), [
                'type' => 'asesmen',
                'method' => 'tatap_muka',
                'result' => 'kompeten',
                'score' => 90,
            ])
            ->assertSessionHasNoErrors();

        // Staf menerbitkan sertifikat kompetensi.
        $this->actingAs($this->staf)
            ->post(route('admin.certificates.issue.store'), [
                'batch_id' => $batch->getKey(),
                'type' => CertificateType::Kompetensi->value,
                'issuer' => 'kita',
                'enrollment_ids' => [$pendaftaran->getKey()],
            ])
            ->assertSessionHasNoErrors();

        $sertifikat = Certificate::where('enrollment_id', $pendaftaran->getKey())->firstOrFail();

        // Sertifikat dapat diverifikasi publik tanpa login.
        $this->get(route('certificates.verify', $sertifikat->verification_token))
            ->assertOk();

        // Dan terlihat oleh pemiliknya.
        $this->actingAs($this->peserta)
            ->get(route('peserta.certificates.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('certificates.0.number', $sertifikat->certificate_number)
                ->etc());
    }
}
