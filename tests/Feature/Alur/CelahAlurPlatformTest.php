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
use App\Modules\Enrollment\Enums\AttendanceMethod;
use App\Modules\Enrollment\Models\Attendance;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Enrollment\Models\EnrollmentDocument;
use App\Modules\Learning\Models\CourseEnrollment;
use App\Modules\Scheduling\Models\BatchSession;
use App\Modules\Shared\Enums\UserRole;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Celah di sepanjang alur yang sama.
 *
 * AlurPenuhPlatformTest membuktikan jalurnya dapat dilalui orang yang
 * berhak. Berkas ini menempuh jalur yang sama sebagai orang yang TIDAK
 * berhak, dan sebagai orang yang berhak tetapi mencoba melangkahi
 * syaratnya.
 *
 * Setiap pengujian di sini menjaga satu hal yang, bila jebol, tidak
 * menimbulkan galat di mana pun: sertifikat yang terbit tanpa
 * kehadiran, kuis yang dikerjakan ulang setelah dikumpulkan, berkas KTP
 * yang terbaca peserta lain. Semuanya diam.
 */
class CelahAlurPlatformTest extends TestCase
{
    use MembangunPelatihan;
    use RefreshDatabase;

    private User $penyusup;

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanPeran();

        $this->penyusup = User::factory()->create(['role' => UserRole::Participant]);

        /*
         * Kontaknya dilengkapi juga. Peserta yang datanya belum lengkap
         * dialihkan EnsureContactComplete sebelum otorisasi sempat
         * berjalan — dan pengalihan 302 itu akan terbaca seolah
         * penjagaannya bekerja, padahal belum teruji sama sekali.
         */
        $this->lengkapiKontakPeserta($this->penyusup);
    }

    #[Test]
    public function peserta_lain_tidak_dapat_membuka_kelas_online_yang_bukan_haknya(): void
    {
        ['kelas' => $kelas, 'pelajaran' => $pelajaran] = $this->pelatihanDenganKelas();

        $this->actingAs($this->penyusup)
            ->get(route('peserta.courses.show', $kelas->slug))
            ->assertForbidden();

        $this->actingAs($this->penyusup)
            ->post(route('peserta.lessons.progress', $pelajaran->getKey()), ['completed' => true])
            ->assertForbidden();

        $this->assertDatabaseMissing('course_enrollments', [
            'course_id' => $kelas->getKey(),
            'user_id' => $this->penyusup->getKey(),
        ]);
    }

    #[Test]
    public function kuis_tidak_dapat_dimulai_oleh_orang_di_luar_kelasnya(): void
    {
        ['kuis' => $kuis] = $this->pelatihanDenganKelas();

        $this->actingAs($this->penyusup)
            ->get(route('peserta.quizzes.show', $kuis->getKey()))
            ->assertForbidden();

        $this->actingAs($this->penyusup)
            ->post(route('peserta.quizzes.start', $kuis->getKey()))
            ->assertForbidden();

        $this->assertDatabaseCount('quiz_attempts', 0);
    }

    #[Test]
    public function percobaan_kuis_milik_orang_lain_tertutup_rapat(): void
    {
        ['batch' => $batch, 'kuis' => $kuis, 'soal' => $soal] = $this->pelatihanDenganKelas();

        $percobaan = $this->kerjakanKuis($kuis, $soal);

        /*
         * Yang mengintip adalah TEMAN SEKELAS, bukan orang luar.
         *
         * Orang luar sudah tertahan jauh lebih awal, di pemeriksaan
         * akses kelasnya — menguji dengan orang luar membuat pengujian
         * ini tetap hijau meski penjaga kepemilikan percobaan dihapus
         * seluruhnya. Peserta yang berhak membuka kuis yang sama adalah
         * satu-satunya yang benar-benar menguji pagar itu.
         */
        $temanSekelas = User::factory()->create(['role' => UserRole::Participant]);
        $this->lengkapiKontakPeserta($temanSekelas);
        $this->verifikasi($this->daftarkanPeserta($batch, $temanSekelas));

        $this->actingAs($temanSekelas)
            ->get(route('peserta.quizzes.show', $kuis->getKey()))
            ->assertOk();

        foreach ([
            route('peserta.quizzes.take', $percobaan->getKey()),
            route('peserta.quizzes.result', $percobaan->getKey()),
        ] as $alamat) {
            $this->actingAs($temanSekelas)->get($alamat)->assertForbidden();
        }

        $this->actingAs($temanSekelas)
            ->post(route('peserta.quizzes.submit', $percobaan->getKey()), ['answers' => []])
            ->assertForbidden();

        // Dan orang luar tetap tidak punya jalan masuk sama sekali.
        $this->actingAs($this->penyusup)
            ->get(route('peserta.quizzes.take', $percobaan->getKey()))
            ->assertForbidden();
    }

    #[Test]
    public function percobaan_yang_sudah_dikumpulkan_tidak_dapat_dikirim_ulang(): void
    {
        ['kuis' => $kuis, 'soal' => $soal] = $this->pelatihanDenganKelas();

        $percobaan = $this->kerjakanKuis($kuis, $soal);
        $nilaiAwal = $percobaan->score;

        /*
         * Pengiriman kedua atas percobaan yang sama. Tanpa penjagaan,
         * peserta yang gagal cukup menekan kirim sekali lagi dengan
         * jawaban yang sudah diperbaiki — nilai pertamanya tertimpa, dan
         * riwayatnya tidak menyisakan jejak bahwa itu pernah terjadi.
         */
        $this->actingAs($this->peserta)
            ->post(route('peserta.quizzes.submit', $percobaan->getKey()), ['answers' => []])
            ->assertNotFound();

        $this->assertSame($nilaiAwal, $percobaan->refresh()->score);
    }

    #[Test]
    public function mentor_yang_tidak_ditugaskan_tidak_dapat_merekam_presensi(): void
    {
        ['sesi' => $sesi, 'pendaftaran' => $pendaftaran] = $this->pelatihanDenganPeserta();

        $mentorLain = User::factory()->create(['role' => UserRole::Mentor]);

        $this->actingAs($mentorLain)
            ->post(route('mentor.sessions.attendance', $sesi->getKey()), [
                'attendance' => [$pendaftaran->getKey() => ['status' => 'present']],
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('attendances', 0);
    }

    #[Test]
    public function mentor_tanpa_lisensi_asesor_tidak_dapat_menetapkan_kompeten(): void
    {
        ['pendaftaran' => $pendaftaran] = $this->pelatihanDenganPeserta();

        // Mentor batch ini, tetapi lisensi asesornya belum diberikan Owner.
        $this->actingAs($this->mentor)
            ->post(route('mentor.assessments.store', $pendaftaran->getKey()), [
                'type' => 'asesmen',
                'method' => 'tatap_muka',
                'result' => 'kompeten',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('assessments', 0);
    }

    #[Test]
    public function sertifikat_kompetensi_tidak_terbit_tanpa_asesmen_kompeten(): void
    {
        ['batch' => $batch, 'sesi' => $sesi, 'pendaftaran' => $pendaftaran] = $this->pelatihanDenganPeserta();

        $this->rekamPresensi($sesi, $pendaftaran, 'present');

        $this->actingAs($this->staf)
            ->post(route('admin.certificates.issue.store'), [
                'batch_id' => $batch->getKey(),
                'type' => CertificateType::Kompetensi->value,
                'issuer' => 'kita',
                'enrollment_ids' => [$pendaftaran->getKey()],
            ])
            ->assertSessionHasErrors('enrollment_ids');

        $this->assertDatabaseCount('certificates', 0);
    }

    #[Test]
    public function sertifikat_pelatihan_tidak_terbit_tanpa_satu_pun_presensi(): void
    {
        ['batch' => $batch, 'pendaftaran' => $pendaftaran] = $this->pelatihanDenganPeserta();

        $this->actingAs($this->staf)
            ->post(route('admin.certificates.issue.store'), [
                'batch_id' => $batch->getKey(),
                'type' => CertificateType::Pelatihan->value,
                'issuer' => 'kita',
                'enrollment_ids' => [$pendaftaran->getKey()],
            ])
            ->assertSessionHasErrors('enrollment_ids');

        $this->assertDatabaseCount('certificates', 0);
    }

    #[Test]
    public function sertifikat_yang_sama_tidak_terbit_dua_kali(): void
    {
        ['batch' => $batch, 'sesi' => $sesi, 'pendaftaran' => $pendaftaran] = $this->pelatihanDenganPeserta();

        $this->rekamPresensi($sesi, $pendaftaran, 'present');

        $kirim = fn () => $this->actingAs($this->staf)
            ->post(route('admin.certificates.issue.store'), [
                'batch_id' => $batch->getKey(),
                'type' => CertificateType::Pelatihan->value,
                'issuer' => 'kita',
                'enrollment_ids' => [$pendaftaran->getKey()],
            ]);

        $kirim()->assertSessionHasNoErrors();
        $this->assertDatabaseCount('certificates', 1);

        $kirim()->assertSessionHasErrors('enrollment_ids');
        $this->assertDatabaseCount('certificates', 1);
    }

    #[Test]
    public function peserta_tidak_dapat_menerbitkan_sertifikat_untuk_dirinya_sendiri(): void
    {
        ['batch' => $batch, 'pendaftaran' => $pendaftaran] = $this->pelatihanDenganPeserta();

        $this->actingAs($this->peserta)
            ->post(route('admin.certificates.issue.store'), [
                'batch_id' => $batch->getKey(),
                'type' => CertificateType::Pelatihan->value,
                'issuer' => 'kita',
                'enrollment_ids' => [$pendaftaran->getKey()],
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('certificates', 0);
    }

    #[Test]
    public function sertifikat_dan_berkas_pribadi_tidak_terbaca_peserta_lain(): void
    {
        ['batch' => $batch, 'sesi' => $sesi, 'pendaftaran' => $pendaftaran] = $this->pelatihanDenganPeserta();

        $this->rekamPresensi($sesi, $pendaftaran, 'present');

        $this->actingAs($this->staf)
            ->post(route('admin.certificates.issue.store'), [
                'batch_id' => $batch->getKey(),
                'type' => CertificateType::Pelatihan->value,
                'issuer' => 'kita',
                'enrollment_ids' => [$pendaftaran->getKey()],
            ])
            ->assertSessionHasNoErrors();

        $sertifikat = Certificate::where('enrollment_id', $pendaftaran->getKey())->firstOrFail();
        $berkas = EnrollmentDocument::where('enrollment_id', $pendaftaran->getKey())->firstOrFail();

        $this->actingAs($this->penyusup)
            ->get(route('peserta.certificates.download', $sertifikat->getKey()))
            ->assertForbidden();

        $this->actingAs($this->penyusup)
            ->get(route('documents.show', $berkas))
            ->assertForbidden();

        $this->actingAs($this->penyusup)
            ->get(route('peserta.enrollments.show', $pendaftaran))
            ->assertForbidden();
    }

    #[Test]
    public function pendaftaran_tanpa_berkas_disetujui_tidak_dapat_diverifikasi(): void
    {
        $skema = $this->buatSkema($this->buatBidang(), $this->buatLembaga());
        $batch = $this->buatBatch($skema);
        $pendaftaran = $this->daftarkanPeserta($batch);

        $this->bayar($pendaftaran);

        /*
         * Lunas, tetapi berkasnya belum ditinjau siapa pun. Inilah
         * pagar terakhir sebelum peserta dianggap sah — dan satu-satunya
         * yang menahan sertifikat terbit atas nama orang yang KTP-nya
         * tidak pernah diperiksa.
         */
        $this->actingAs($this->staf)
            ->post(route('admin.enrollments.verify', $pendaftaran))
            ->assertSessionHasErrors('verify');

        $this->assertNull($pendaftaran->refresh()->verified_at);
    }

    #[Test]
    public function kelas_online_tidak_terbuka_bagi_pendaftaran_yang_belum_diverifikasi(): void
    {
        $skema = $this->buatSkema($this->buatBidang(), $this->buatLembaga());
        $batch = $this->buatBatch($skema);
        $kelas = $this->buatKelas($skema);
        $pendaftaran = $this->daftarkanPeserta($batch);

        $this->assertDatabaseCount('course_enrollments', 0);

        $this->actingAs($this->peserta)
            ->get(route('peserta.courses.show', $kelas->slug))
            ->assertForbidden();

        $this->assertSame(0, CourseEnrollment::count());
        $this->assertNotNull($pendaftaran->getKey());
    }

    #[Test]
    public function presensi_mandiri_menolak_tautan_tanpa_tanda_tangan(): void
    {
        ['sesi' => $sesi] = $this->pelatihanDenganPeserta();

        $this->actingAs($this->peserta)
            ->get('/peserta/presensi/'.$sesi->getKey())
            ->assertRedirect()
            ->assertSessionHasErrors();

        $this->assertDatabaseCount('attendances', 0);
    }

    #[Test]
    public function presensi_mandiri_menolak_tanda_tangan_yang_sudah_kedaluwarsa(): void
    {
        ['sesi' => $sesi] = $this->pelatihanDenganPeserta();

        /*
         * Foto QR yang beredar di grup WhatsApp setelah pelatihan usai.
         * Tanda tangannya mati di penghujung hari sesi; tanpa batas itu
         * satu tangkapan layar cukup untuk menitipkan absen kapan saja.
         */
        $tautan = URL::temporarySignedRoute(
            'peserta.sessions.checkin',
            now()->subMinute(),
            ['session' => $sesi->getKey()],
        );

        $this->actingAs($this->peserta)
            ->get($tautan)
            ->assertRedirect()
            ->assertSessionHasErrors();

        $this->assertDatabaseCount('attendances', 0);
    }

    #[Test]
    public function qr_presensi_tidak_dapat_dipakai_orang_yang_bukan_peserta_batch_itu(): void
    {
        ['sesi' => $sesi] = $this->pelatihanDenganPeserta();

        $tautan = $this->tautanPresensi($sesi);

        /*
         * Tanda tangan QR hanya membuktikan QR-nya asli, bukan siapa
         * yang memegangnya. Penyusup yang memindai QR yang sama harus
         * tetap ditolak — di sinilah pemeriksaan pendaftarannya bekerja.
         */
        $this->actingAs($this->penyusup)
            ->get($tautan)
            ->assertRedirect(route('peserta.enrollments.index'))
            ->assertSessionHasErrors('checkin');

        $this->assertDatabaseCount('attendances', 0);
    }

    #[Test]
    public function presensi_mandiri_tidak_menimpa_catatan_manual_mentor(): void
    {
        ['sesi' => $sesi, 'pendaftaran' => $pendaftaran] = $this->pelatihanDenganPeserta();

        // Mentor menandainya izin, dengan alasan yang dicatat.
        $this->actingAs($this->mentor)
            ->post(route('mentor.sessions.attendance', $sesi->getKey()), [
                'attendance' => [
                    $pendaftaran->getKey() => ['status' => 'excused', 'note' => 'Sakit, ada surat dokter.'],
                ],
            ])
            ->assertSessionHasNoErrors();

        /*
         * Lalu peserta yang sama memindai QR-nya. Keputusan mentor yang
         * ditulis tangan tidak boleh tergeser oleh pemindaian — kalau
         * tergeser, "izin" berubah menjadi "hadir" tanpa seorang pun
         * memutuskannya.
         */
        $this->actingAs($this->peserta)->get($this->tautanPresensi($sesi));

        $kehadiran = Attendance::where('batch_session_id', $sesi->getKey())->firstOrFail();

        $this->assertSame(AttendanceMethod::Manual, $kehadiran->method);
        $this->assertSame('Sakit, ada surat dokter.', $kehadiran->note);
    }

    #[Test]
    public function sertifikat_yang_dicabut_tidak_lagi_dinyatakan_sah(): void
    {
        ['batch' => $batch, 'sesi' => $sesi, 'pendaftaran' => $pendaftaran] = $this->pelatihanDenganPeserta();

        $this->rekamPresensi($sesi, $pendaftaran, 'present');

        $this->actingAs($this->staf)
            ->post(route('admin.certificates.issue.store'), [
                'batch_id' => $batch->getKey(),
                'type' => CertificateType::Pelatihan->value,
                'issuer' => 'kita',
                'enrollment_ids' => [$pendaftaran->getKey()],
            ])
            ->assertSessionHasNoErrors();

        $sertifikat = Certificate::where('enrollment_id', $pendaftaran->getKey())->firstOrFail();

        $this->get(route('certificates.verify', $sertifikat->verification_token))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('certificate.is_valid', true)->etc());

        /*
         * Pencabutan hanya hak Owner. Staf yang mencobanya ditolak 403,
         * dan karena itu bukan galat validasi, formulirnya lenyap tanpa
         * pesan — sertifikatnya tetap sah dan tidak ada yang tahu.
         */
        $this->actingAs($this->staf)
            ->post(route('admin.certificates.revoke', $sertifikat->getKey()), [
                'reason' => 'Terbit atas data presensi yang keliru.',
            ])
            ->assertForbidden();

        $this->assertTrue($sertifikat->fresh()->isValid());

        $this->actingAs($this->owner)
            ->post(route('admin.certificates.revoke', $sertifikat->getKey()), [
                'reason' => 'Terbit atas data presensi yang keliru.',
            ])
            ->assertSessionHasNoErrors();

        /*
         * Halaman verifikasi tetap menjawab — penting, karena pemeriksa
         * harus tahu nomor itu pernah ada dan kini dicabut. Yang tidak
         * boleh adalah ia masih dinyatakan sah.
         */
        $this->get(route('certificates.verify', $sertifikat->verification_token))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('certificate.is_valid', false)->etc());
    }

    private function tautanPresensi(BatchSession $sesi): string
    {
        return URL::temporarySignedRoute(
            'peserta.sessions.checkin',
            $sesi->session_date->endOfDay(),
            ['session' => $sesi->getKey()],
        );
    }

    // ---------------------------------------------------------------
    // Penyusun keadaan awal, seringan mungkin untuk tiap pengujian.
    // ---------------------------------------------------------------

    /**
     * @return array<string, mixed>
     */
    private function pelatihanDenganKelas(): array
    {
        $skema = $this->buatSkema($this->buatBidang(), $this->buatLembaga());
        $batch = $this->buatBatch($skema);
        $kelas = $this->buatKelas($skema);
        $pelajaran = $this->buatPelajaran($kelas);
        $kuis = $this->buatKuis($kelas);
        $soal = $this->buatSoal($kuis);

        $pendaftaran = $this->daftarkanPeserta($batch);
        $this->verifikasi($pendaftaran);

        return compact('skema', 'batch', 'kelas', 'pelajaran', 'kuis', 'soal', 'pendaftaran');
    }

    /**
     * @return array<string, mixed>
     */
    private function pelatihanDenganPeserta(): array
    {
        $skema = $this->buatSkema($this->buatBidang(), $this->buatLembaga());
        $batch = $this->buatBatch($skema);
        $sesi = $this->buatSesi($batch);

        $pendaftaran = $this->daftarkanPeserta($batch);
        $this->verifikasi($pendaftaran);

        return compact('skema', 'batch', 'sesi', 'pendaftaran');
    }

    private function rekamPresensi(object $sesi, Enrollment $pendaftaran, string $status): void
    {
        $this->actingAs($this->mentor)
            ->post(route('mentor.sessions.attendance', $sesi->getKey()), [
                'attendance' => [$pendaftaran->getKey() => ['status' => $status]],
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(1, Attendance::count());
    }
}
