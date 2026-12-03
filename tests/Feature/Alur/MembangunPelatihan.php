<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace Tests\Feature\Alur;

use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\PaymentProof;
use App\Modules\Catalog\Enums\DeliveryMode;
use App\Modules\Catalog\Models\CertificationBody;
use App\Modules\Catalog\Models\TrainingField;
use App\Modules\Catalog\Models\TrainingScheme;
use App\Modules\Certification\Jobs\GenerateCertificatePdf;
use App\Modules\Enrollment\Enums\DocumentType;
use App\Modules\Enrollment\Enums\EnrollmentStatus;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Enrollment\Models\EnrollmentDocument;
use App\Modules\Learning\Enums\CourseAccessType;
use App\Modules\Learning\Enums\CourseLevel;
use App\Modules\Learning\Enums\LessonType;
use App\Modules\Learning\Enums\QuestionType;
use App\Modules\Learning\Enums\QuizType;
use App\Modules\Learning\Models\Course;
use App\Modules\Learning\Models\CourseModule;
use App\Modules\Learning\Models\Lesson;
use App\Modules\Learning\Models\Question;
use App\Modules\Learning\Models\Quiz;
use App\Modules\Learning\Models\QuizAttempt;
use App\Modules\Platform\Database\Seeders\SettingSeeder;
use App\Modules\Scheduling\Enums\BatchStatus;
use App\Modules\Scheduling\Enums\SessionType;
use App\Modules\Scheduling\Models\Batch;
use App\Modules\Scheduling\Models\BatchSession;
use App\Modules\Shared\Enums\UserRole;
use App\Modules\Shared\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

/**
 * Membangun satu pelatihan yang utuh, seluruhnya lewat HTTP.
 *
 * Dipakai bersama oleh simulasi alur dan uji celahnya. Keduanya
 * membutuhkan pelatihan yang sama — bidang, lembaga, skema, batch,
 * sesi, kelas online, kuis, peserta terverifikasi — dan menuliskannya
 * dua kali berarti dua rangkaian yang perlahan berbeda, sampai uji
 * celahnya menjaga sesuatu yang tidak lagi menyerupai alur aslinya.
 *
 * Tidak ada factory di sini dengan sengaja. Factory membuat baris yang
 * bentuknya kita duga sendiri; hanya controller yang membuktikan bahwa
 * formulirnya benar-benar dapat diisi, validasinya lolos, dan hasilnya
 * tersambung ke langkah berikutnya.
 */
trait MembangunPelatihan
{
    protected User $owner;

    protected User $staf;

    protected User $mentor;

    protected User $peserta;

    /**
     * Empat peran, dan peserta yang kontaknya sudah lengkap.
     */
    protected function siapkanPeran(): void
    {
        $this->seed(SettingSeeder::class);
        Storage::fake('public');

        /*
         * Antrean dibiarkan berjalan serentak (sync), kecuali pembuatan
         * PDF sertifikat. Sebagian sambungan antarmodul justru dikirim
         * lewat job — akses kelas online dibuka oleh
         * GrantCourseAccessForEnrollment, bukan oleh controller-nya —
         * dan memalsukan seluruh antrean akan menyembunyikan tepat
         * sambungan yang hendak diuji di sini.
         */
        Queue::fake([GenerateCertificatePdf::class]);

        $this->owner = User::factory()->create(['role' => UserRole::Owner]);
        $this->staf = User::factory()->create(['role' => UserRole::Staff]);
        $this->mentor = User::factory()->create(['role' => UserRole::Mentor]);
        $this->peserta = User::factory()->create(['role' => UserRole::Participant]);

        $this->lengkapiKontakPeserta();
    }

    /**
     * Nomor WhatsApp, kota, dan alamat peserta.
     *
     * Bukan kelengkapan formalitas. EnsureContactComplete mengalihkan
     * SETIAP permintaan di area peserta ke layar pengisian ini selama
     * ketiganya belum terisi — tanpa galat, tanpa pesan — sehingga
     * seluruh alur belajar, kuis, dan presensi berhenti diam-diam di
     * langkah pertama.
     */
    protected function lengkapiKontakPeserta(?User $peserta = null): void
    {
        $peserta ??= $this->peserta;

        $this->actingAs($peserta)
            ->put(route('peserta.kontak.update'), [
                'phone' => '0812'.str_pad((string) $peserta->getKey(), 8, '0', STR_PAD_LEFT),
                'city' => 'Jakarta Selatan',
                'address' => 'Jalan Mampang Prapatan No. 1',
            ])
            ->assertSessionHasNoErrors();

        /*
         * actingAs memakai objek yang diberikan apa adanya, tanpa
         * membacanya ulang dari basis data. Tanpa refresh di sini,
         * seluruh permintaan berikutnya berjalan sebagai peserta yang
         * kontaknya masih kosong — dan dialihkan kembali ke layar ini,
         * tanpa galat, sehingga penolakan 403 yang sedang diuji tidak
         * pernah sempat terjadi.
         */
        $peserta->refresh()->load('participantProfile');
    }

    /**
     * Lisensi asesor hanya boleh diberikan Owner.
     *
     * Layar pengajar dijaga `role:owner`, bukan `role:owner,staff`.
     * Tanda ini yang membuka hak menetapkan Kompeten — dasar terbitnya
     * sertifikat kompetensi — sehingga staf operasional sengaja tidak
     * dapat memberikannya kepada dirinya sendiri atau kepada siapa pun.
     */
    protected function berikanLisensiAsesor(): void
    {
        $this->actingAs($this->owner)
            ->put(route('admin.mentors.update', $this->mentor), [
                'headline' => 'Asesor K3 Bersertifikat',
                'is_assessor' => true,
                'assessor_license_number' => 'MET.000.012345 2026',
                'is_published' => true,
            ])
            ->assertSessionHasNoErrors();

        $this->mentor->refresh()->load('mentorProfile');

        $this->assertTrue(
            (bool) $this->mentor->mentorProfile?->is_assessor,
            'Lisensi asesor tidak tersimpan.',
        );
    }

    protected function buatBidang(): TrainingField
    {
        $this->actingAs($this->staf)
            ->post(route('admin.fields.store'), [
                'name' => 'Keselamatan Kerja',
                'slug' => 'keselamatan-kerja',
                'icon' => 'hard-hat',
                'is_published' => true,
            ])
            ->assertSessionHasNoErrors();

        return TrainingField::where('slug', 'keselamatan-kerja')->firstOrFail();
    }

    protected function buatLembaga(): CertificationBody
    {
        $this->actingAs($this->staf)
            ->post(route('admin.certification-bodies.store'), [
                'name' => 'LSP KITA Mandiri',
                'slug' => 'lsp-kita-mandiri',
                'description' => 'Lembaga sertifikasi profesi internal.',
            ])
            ->assertSessionHasNoErrors();

        return CertificationBody::where('slug', 'lsp-kita-mandiri')->firstOrFail();
    }

    protected function buatSkema(TrainingField $bidang, CertificationBody $lembaga): TrainingScheme
    {
        $this->actingAs($this->staf)
            ->post(route('admin.schemes.store'), [
                'training_field_id' => $bidang->getKey(),
                'certification_body_id' => $lembaga->getKey(),
                'code' => 'K3-UMUM',
                'name' => 'Ahli K3 Umum',
                'slug' => 'ahli-k3-umum',
                'summary' => 'Sertifikasi Ahli K3 Umum.',
                'duration_days' => 12,
                'delivery_modes' => [DeliveryMode::Offline->value],
                'certificate_validity_months' => 36,
                'base_price' => 7500000,
                'is_published' => true,
            ])
            ->assertSessionHasNoErrors();

        return TrainingScheme::where('slug', 'ahli-k3-umum')->firstOrFail();
    }

    protected function buatBatch(TrainingScheme $skema): Batch
    {
        $this->actingAs($this->staf)
            ->post(route('admin.batches.store'), [
                'training_scheme_id' => $skema->getKey(),
                'code' => 'K3U-2601',
                'delivery_mode' => DeliveryMode::Offline->value,
                'location_name' => 'Jakarta',
                'start_date' => now()->addDays(14)->toDateString(),
                'end_date' => now()->addDays(25)->toDateString(),
                'quota' => 20,
                'price' => 7500000,
                'status' => BatchStatus::Open->value,
                'mentors' => [
                    ['user_id' => $this->mentor->getKey(), 'role' => 'lead'],
                ],
            ])
            ->assertSessionHasNoErrors();

        return Batch::where('code', 'K3U-2601')->firstOrFail();
    }

    protected function buatSesi(Batch $batch): BatchSession
    {
        $this->actingAs($this->staf)
            ->post(route('admin.sessions.store', $batch->getKey()), [
                'title' => 'Pembukaan dan Dasar K3',
                'session_date' => $batch->start_date->toDateString(),
                'start_time' => '08:00',
                'end_time' => '12:00',
                'type' => SessionType::Pembukaan->value,
                'mentor_id' => $this->mentor->getKey(),
                'room' => 'Ruang A',
            ])
            ->assertSessionHasNoErrors();

        return BatchSession::where('batch_id', $batch->getKey())->firstOrFail();
    }

    protected function buatKelas(TrainingScheme $skema): Course
    {
        $this->actingAs($this->staf)
            ->post(route('admin.courses.store'), [
                'training_scheme_id' => $skema->getKey(),
                'title' => 'Materi Daring Ahli K3 Umum',
                'slug' => 'materi-daring-k3u',
                'level' => CourseLevel::Dasar->value,
                'access_type' => CourseAccessType::EnrolledOnly->value,
                'estimated_minutes' => 120,
                'is_published' => true,
            ])
            ->assertSessionHasNoErrors();

        return Course::where('slug', 'materi-daring-k3u')->firstOrFail();
    }

    protected function buatPelajaran(Course $kelas): Lesson
    {
        $this->actingAs($this->staf)
            ->post(route('admin.modules.store', $kelas->getKey()), [
                'title' => 'Modul 1 — Dasar K3',
            ])
            ->assertSessionHasNoErrors();

        $modul = CourseModule::where('course_id', $kelas->getKey())->firstOrFail();

        $this->actingAs($this->staf)
            ->post(route('admin.lessons.store', $modul->getKey()), [
                'title' => 'Pengantar K3',
                'slug' => 'pengantar-k3',
                'type' => LessonType::Text->value,
                'content' => '<p>Materi pengantar.</p>',
            ])
            ->assertSessionHasNoErrors();

        return Lesson::where('course_module_id', $modul->getKey())->firstOrFail();
    }

    protected function buatKuis(Course $kelas): Quiz
    {
        $this->actingAs($this->mentor)
            ->post(route('mentor.quizzes.store'), [
                'course_id' => $kelas->getKey(),
                'title' => 'Post Test Dasar K3',
                'type' => QuizType::PostTest->value,
                'passing_score' => 70,
                'is_published' => true,
            ])
            ->assertSessionHasNoErrors();

        return Quiz::where('course_id', $kelas->getKey())->firstOrFail();
    }

    protected function buatSoal(Quiz $kuis): Question
    {
        $this->actingAs($this->mentor)
            ->post(route('mentor.questions.store', $kuis->getKey()), [
                'type' => QuestionType::SingleChoice->value,
                'text' => 'Apa kepanjangan K3?',
                'score' => 100,
                'options' => [
                    ['text' => 'Keselamatan dan Kesehatan Kerja', 'is_correct' => true],
                    ['text' => 'Kerja Keras Kita', 'is_correct' => false],
                ],
            ])
            ->assertSessionHasNoErrors();

        return Question::where('quiz_id', $kuis->getKey())->with('options')->firstOrFail();
    }

    protected function daftarkanPeserta(Batch $batch, ?User $peserta = null): Enrollment
    {
        $peserta ??= $this->peserta;

        $this->actingAs($this->staf)
            ->post(route('admin.enrollments.manual.store'), [
                'batch_id' => $batch->getKey(),
                'name' => $peserta->name,
                'email' => $peserta->email,
                'price' => 7500000,
            ])
            ->assertSessionHasNoErrors();

        return Enrollment::where('batch_id', $batch->getKey())
            ->where('user_id', $peserta->getKey())
            ->firstOrFail();
    }

    /**
     * Berkas wajib diunggah peserta, lalu ditinjau staf.
     *
     * Bukan langkah administratif yang bisa dilewati: verifikasi
     * pendaftaran menolak selama satu berkas wajib belum disetujui, dan
     * tanpa verifikasi tidak ada akses kelas, tidak ada presensi yang
     * dihitung, dan tidak ada sertifikat.
     */
    protected function lengkapiBerkas(Enrollment $pendaftaran): void
    {
        $peserta = User::findOrFail($pendaftaran->user_id);

        foreach (DocumentType::required() as $jenis) {
            $this->actingAs($peserta)
                ->post(route('peserta.documents.store', $pendaftaran), [
                    'type' => $jenis->value,
                    'file' => UploadedFile::fake()->image("{$jenis->value}.jpg"),
                ])
                ->assertSessionHasNoErrors();
        }

        $this->assertSame(
            count(DocumentType::required()),
            EnrollmentDocument::where('enrollment_id', $pendaftaran->getKey())->count(),
            'Unggahan berkas peserta tidak tersimpan.',
        );

        foreach (EnrollmentDocument::where('enrollment_id', $pendaftaran->getKey())->get() as $berkas) {
            $this->actingAs($this->staf)
                ->post(route('admin.documents.approve', $berkas->getKey()))
                ->assertSessionHasNoErrors();
        }
    }

    /**
     * Tagihan dibuat, ditransfer, lalu buktinya disetujui staf.
     *
     * Verifikasi pendaftaran hanya boleh berangkat dari status Paid.
     * Tanpa langkah ini pendaftaran terhenti di pending_documents, dan
     * tombol verifikasi menolak dengan pesan transisi yang tidak
     * menyebut pembayaran sama sekali.
     */
    protected function bayar(Enrollment $pendaftaran): void
    {
        $peserta = User::findOrFail($pendaftaran->user_id);

        $this->actingAs($peserta)
            ->post(route('peserta.enrollments.proceed', $pendaftaran))
            ->assertSessionHasNoErrors();

        $tagihan = Payment::where('payable_type', $pendaftaran->getMorphClass())
            ->where('payable_id', $pendaftaran->getKey())
            ->firstOrFail();

        $this->actingAs($peserta)
            ->post(route('peserta.payments.provider', $tagihan), ['provider' => 'manual'])
            ->assertSessionHasNoErrors();

        $this->actingAs($peserta)
            ->post(route('peserta.payments.proof.store', $tagihan), [
                'sender_name' => $peserta->name,
                'sender_bank' => 'BCA',
                'amount' => $tagihan->total_amount,
                'file' => UploadedFile::fake()->image('bukti.jpg'),
            ])
            ->assertSessionHasNoErrors();

        $bukti = PaymentProof::where('payment_id', $tagihan->getKey())->firstOrFail();

        $this->actingAs($this->staf)
            ->post(route('admin.payments.approve', $bukti->getKey()))
            ->assertSessionHasNoErrors();

        $this->assertSame(
            EnrollmentStatus::Paid,
            $pendaftaran->refresh()->status,
            'Bukti transfer yang disetujui harus menandai pendaftaran lunas.',
        );
    }

    protected function verifikasi(Enrollment $pendaftaran): void
    {
        $this->lengkapiBerkas($pendaftaran);
        $this->bayar($pendaftaran);

        $this->actingAs($this->staf)
            ->post(route('admin.enrollments.verify', $pendaftaran))
            ->assertSessionHasNoErrors();

        $this->assertSame(
            EnrollmentStatus::Verified,
            $pendaftaran->refresh()->status,
        );
    }

    protected function kerjakanKuis(Quiz $kuis, Question $soal, ?User $peserta = null): QuizAttempt
    {
        $peserta ??= $this->peserta;

        $this->actingAs($peserta)
            ->post(route('peserta.quizzes.start', $kuis->getKey()))
            ->assertSessionHasNoErrors();

        $percobaan = QuizAttempt::where('quiz_id', $kuis->getKey())
            ->where('user_id', $peserta->getKey())
            ->firstOrFail();

        $benar = $soal->options->firstWhere('is_correct', true);

        $this->actingAs($peserta)
            ->post(route('peserta.quizzes.submit', $percobaan->getKey()), [
                'answers' => [
                    $soal->getKey() => ['options' => [$benar->getKey()]],
                ],
            ])
            ->assertSessionHasNoErrors();

        return $percobaan->refresh();
    }
}
