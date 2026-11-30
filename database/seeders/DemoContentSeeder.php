<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace Database\Seeders;

use App\Modules\Billing\Enums\PaymentProvider;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Models\Payment;
use App\Modules\Catalog\Enums\DeliveryMode;
use App\Modules\Catalog\Models\TrainingScheme;
use App\Modules\Certification\Enums\CertificateIssuer;
use App\Modules\Certification\Enums\CertificateStatus;
use App\Modules\Certification\Enums\CertificateType;
use App\Modules\Certification\Models\Certificate;
use App\Modules\Content\Models\Faq;
use App\Modules\Content\Models\Page;
use App\Modules\Content\Models\Partner;
use App\Modules\Content\Models\Post;
use App\Modules\Content\Models\PostCategory;
use App\Modules\Content\Models\Tag;
use App\Modules\Content\Models\Testimonial;
use App\Modules\Corporate\Models\Company;
use App\Modules\Enrollment\Enums\EnrollmentSource;
use App\Modules\Enrollment\Enums\EnrollmentStatus;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Event\Enums\EventStatus;
use App\Modules\Event\Enums\EventType;
use App\Modules\Event\Models\Event;
use App\Modules\Event\Models\EventRegistration;
use App\Modules\Learning\Enums\CourseAccessType;
use App\Modules\Learning\Enums\CourseLevel;
use App\Modules\Learning\Enums\LessonType;
use App\Modules\Learning\Enums\QuestionType;
use App\Modules\Learning\Enums\QuizType;
use App\Modules\Learning\Enums\VideoProvider;
use App\Modules\Learning\Models\Course;
use App\Modules\Learning\Models\CourseEnrollment;
use App\Modules\Learning\Models\CourseModule;
use App\Modules\Learning\Models\Lesson;
use App\Modules\Learning\Models\Question;
use App\Modules\Learning\Models\QuestionOption;
use App\Modules\Learning\Models\Quiz;
use App\Modules\Scheduling\Enums\BatchStatus;
use App\Modules\Scheduling\Models\Batch;
use App\Modules\Scheduling\Models\BatchSession;
use App\Modules\Shared\Enums\UserRole;
use App\Modules\Shared\Models\MentorProfile;
use App\Modules\Shared\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Konten contoh untuk lingkungan pengembangan.
 *
 * Seeder ini memadukan Catalog, Scheduling, Corporate, dan Content sekaligus,
 * sehingga tinggal di composition root — bukan di dalam salah satu modul.
 *
 * Seeder ini TIDAK mengarang deskripsi atau harga skema pelatihan — data itu
 * harus datang dari KITA. Yang dibuat di sini hanya batch, artikel, FAQ,
 * halaman statis, dan testimoni agar seluruh halaman publik dapat diuji.
 */
class DemoContentSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('DemoContentSeeder tidak boleh dijalankan di produksi.');
        }

        $this->seedBatches();
        $this->seedCourses();
        $this->seedMentor();
        $this->seedParticipant();
        $this->seedCertificate();
        $this->seedEvents();
        $this->seedPayments();
        $this->seedBlog();
        $this->seedFaqs();
        $this->seedPages();
        $this->seedTestimonials();
        $this->seedPartners();
    }

    /**
     * Kode batch dilewati bila sudah ada.
     *
     * Penyemai ini dijalankan berulang kali selama pengembangan — tiap kali
     * ada data contoh baru yang perlu ditambahkan. Tanpa pemeriksaan ini
     * jalannya berhenti pada indeks unik di langkah pertama, dan bagian
     * sesudahnya tidak pernah sempat berjalan.
     */
    private function seedBatches(): void
    {
        $schemes = TrainingScheme::published()->get();

        foreach ($schemes->take(8) as $index => $scheme) {
            $code = Str::upper($scheme->code).'-2026-'.str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT);

            if (Batch::where('code', $code)->exists()) {
                continue;
            }

            Batch::factory()
                ->for($scheme, 'scheme')
                ->when($index % 3 === 0, fn ($f) => $f->withEarlyBird())
                ->create(['code' => $code, 'status' => BatchStatus::Open]);
        }

        // Satu batch privat in-house: harus TIDAK tampil di jadwal publik.
        if (! Batch::where('code', 'INHOUSE-2026-01')->exists()) {
            Batch::factory()
                ->for($schemes->first(), 'scheme')
                ->create([
                    'code' => 'INHOUSE-2026-01',
                    'company_id' => Company::factory()->create()->id,
                ]);
        }
    }

    /**
     * Satu kelas online berisi, lengkap dengan kuisnya.
     *
     * Tanpa ini, seluruh permukaan F3 — penyusun kelas, pemutar pelajaran,
     * mode berurutan, pengerjaan kuis — tidak dapat dicoba sama sekali di
     * mesin pengembang: halamannya ada, isinya tidak.
     */
    private function seedCourses(): void
    {
        $scheme = TrainingScheme::published()->first();

        if ($scheme === null || Course::where('slug', 'dasar-dasar-k3')->exists()) {
            return;
        }

        $course = Course::create([
            'training_scheme_id' => $scheme->id,
            'title' => 'Dasar-Dasar K3 untuk Peserta Baru',
            'slug' => 'dasar-dasar-k3',
            'summary' => 'Pengantar keselamatan dan kesehatan kerja sebelum mengikuti pelatihan tatap muka.',
            'description' => '<p>Kelas pengantar yang membahas istilah, regulasi, dan kebiasaan dasar K3.</p>',
            'level' => CourseLevel::Dasar,
            'estimated_minutes' => 120,
            'access_type' => CourseAccessType::EnrolledOnly,
            'passing_score' => 70,
            'requires_sequential' => true,
            'is_published' => true,
        ]);

        $modules = [
            'Pengantar' => [
                ['Mengapa K3 Penting', LessonType::Text, true],
                ['Istilah dan Regulasi', LessonType::Text, false],
            ],
            'Penerapan' => [
                ['Alat Pelindung Diri', LessonType::Video, false],
                ['Identifikasi Bahaya di Lapangan', LessonType::Text, false],
            ],
        ];

        $moduleOrder = 0;

        foreach ($modules as $moduleTitle => $lessons) {
            $module = CourseModule::create([
                'course_id' => $course->id,
                'title' => $moduleTitle,
                'sort_order' => $moduleOrder++,
            ]);

            foreach ($lessons as $position => $lesson) {
                [$name, $type, $isPreview] = $lesson;

                $isVideo = $type === LessonType::Video;

                Lesson::create([
                    'course_module_id' => $module->id,
                    'title' => $name,
                    'slug' => Str::slug($name),
                    'type' => $type,
                    'content' => $isVideo ? null : '<p>Materi '.$name.' akan diisi tim KITA.</p>',
                    'video_provider' => $isVideo ? VideoProvider::Youtube : null,
                    'video_url' => $isVideo ? 'https://www.youtube.com/watch?v=dQw4w9WgXcQ' : null,
                    'duration_seconds' => $isVideo ? 480 : null,
                    'is_preview' => $isPreview,
                    'sort_order' => $position,
                ]);
            }
        }

        $quiz = Quiz::create([
            'course_id' => $course->id,
            'title' => 'Pre-Test Dasar K3',
            'type' => QuizType::PreTest,
            'description' => 'Mengukur pemahaman awal sebelum pelatihan dimulai.',
            'passing_score' => 70,
            'duration_minutes' => 15,
            'max_attempts' => 2,
            'shuffle_questions' => true,
            'show_correct_answers' => false,
            'is_published' => true,
        ]);

        $questions = [
            ['Apa kepanjangan APD?', ['Alat Pelindung Diri', 'Alat Pemadam Darurat', 'Alat Pendukung Divisi']],
            ['Warna rambu larangan pada umumnya adalah?', ['Merah', 'Hijau', 'Biru']],
        ];

        foreach ($questions as $order => [$text, $options]) {
            $question = Question::create([
                'quiz_id' => $quiz->id,
                'type' => QuestionType::SingleChoice,
                'text' => $text,
                'score' => 1,
                'sort_order' => $order,
            ]);

            foreach ($options as $index => $option) {
                QuestionOption::create([
                    'question_id' => $question->id,
                    'text' => $option,
                    'is_correct' => $index === 0,
                    'sort_order' => $index,
                ]);
            }
        }

        Question::create([
            'quiz_id' => $quiz->id,
            'type' => QuestionType::Essay,
            'text' => 'Sebutkan satu bahaya di tempat kerja Anda dan cara mengendalikannya.',
            'score' => 5,
            'sort_order' => 2,
        ]);
    }

    /**
     * Satu peserta contoh yang benar-benar terdaftar.
     *
     * Tanpa ini, seluruh sisi peserta — Kelas Saya, pemutar pelajaran,
     * pengerjaan kuis, presensi — tidak dapat dibuka sama sekali di mesin
     * pengembang: tidak ada akun yang memenuhi syarat masuk ke sana.
     * Mentor juga ditugaskan ke batch yang sama agar area mentor berisi.
     */
    private function seedParticipant(): void
    {
        $batch = Batch::whereNull('company_id')->first();
        $course = Course::first();

        if ($batch === null) {
            return;
        }

        $participant = User::updateOrCreate(
            ['email' => 'peserta@contoh.test'],
            [
                'name' => 'Peserta Contoh',
                'password' => Hash::make('KataSandi#2026'),
                'role' => UserRole::Participant,
                'is_active' => true,
            ],
        );

        $participant->markEmailAsVerified();

        $mentor = User::where('role', UserRole::Mentor)->first();

        if ($mentor !== null && ! $batch->mentors()->whereKey($mentor->id)->exists()) {
            $batch->mentors()->attach($mentor->id);
        }

        BatchSession::factory()->create([
            'batch_id' => $batch->id,
            'title' => 'Sesi 1 — Pengantar K3',
            'session_date' => now()->toDateString(),
            'mentor_id' => $mentor?->id,
        ]);

        $enrollment = Enrollment::updateOrCreate(
            ['batch_id' => $batch->id, 'user_id' => $participant->id],
            [
                'registration_number' => 'REG-'.now()->year.'-900001',
                'source' => EnrollmentSource::Public,
                'status' => EnrollmentStatus::Verified,
                'price' => $batch->price,
                'discount_amount' => 0,
                'total_amount' => $batch->price,
                'verified_at' => now(),
            ],
        );

        if ($course !== null) {
            CourseEnrollment::updateOrCreate(
                ['course_id' => $course->id, 'user_id' => $participant->id],
                ['enrollment_id' => $enrollment->id, 'progress_percent' => 0],
            );
        }
    }

    /**
     * Satu sertifikat contoh, supaya halaman "Sertifikat Saya", daftar
     * admin, dan verifikasi publik punya isi untuk ditinjau.
     */
    /**
     * Satu mentor contoh, supaya area mentor dan laporan beban mengajar
     * punya isi di mesin pengembang.
     */
    private function seedMentor(): void
    {
        if (User::where('role', UserRole::Mentor)->exists()) {
            return;
        }

        $mentor = User::updateOrCreate(
            ['email' => 'mentor@contoh.test'],
            [
                'name' => 'Ir. Dayat Hidayat, M.T.',
                'password' => Hash::make('KataSandi#2026'),
                'role' => UserRole::Mentor,
                'is_active' => true,
            ],
        );

        $mentor->markEmailAsVerified();

        MentorProfile::updateOrCreate(
            ['user_id' => $mentor->id],
            ['is_assessor' => true, 'is_published' => true],
        );
    }

    /**
     * Pembayaran lunas tersebar beberapa bulan ke belakang.
     *
     * Tanpa ini laporan keuangan dan dasbor eksekutif tampil kosong di
     * mesin pengembang, dan tidak ada yang dapat ditinjau.
     */
    private function seedPayments(): void
    {
        if (Payment::query()->exists()) {
            return;
        }

        $enrollment = Enrollment::where('registration_number', 'REG-'.now()->year.'-900001')->first();

        if ($enrollment === null) {
            return;
        }

        $nominal = [4_500_000, 6_000_000, 5_250_000, 7_000_000, 6_500_000, 5_750_000];

        foreach ($nominal as $index => $jumlah) {
            $lunas = now()->subMonths(count($nominal) - 1 - $index)->setTime(10, 0);

            Payment::create([
                'invoice_number' => 'INV-'.$lunas->year.'-'.str_pad((string) ($index + 1), 6, '0', STR_PAD_LEFT),
                'payable_type' => $enrollment->getMorphClass(),
                'payable_id' => $enrollment->id,
                'user_id' => $enrollment->user_id,
                'provider' => PaymentProvider::Manual,
                'amount' => $jumlah,
                'fee_amount' => 0,
                'total_amount' => $jumlah,
                'status' => PaymentStatus::Paid,
                'paid_at' => $lunas,
                'created_at' => $lunas->copy()->subDays(3),
            ]);
        }

        // Dua tagihan yang belum lunas, agar halaman piutang berisi.
        foreach ([3_200_000 => 20, 4_800_000 => 5] as $jumlah => $umurHari) {
            Payment::create([
                'invoice_number' => 'INV-'.now()->year.'-9'.str_pad((string) $umurHari, 5, '0', STR_PAD_LEFT),
                'payable_type' => $enrollment->getMorphClass(),
                'payable_id' => $enrollment->id,
                'user_id' => $enrollment->user_id,
                'provider' => PaymentProvider::Manual,
                'amount' => $jumlah,
                'fee_amount' => 0,
                'total_amount' => $jumlah,
                'status' => PaymentStatus::Pending,
                'expires_at' => now()->addDays(2),
                'created_at' => now()->subDays($umurHari),
            ]);
        }
    }

    private function seedCertificate(): void
    {
        $enrollment = Enrollment::where('registration_number', 'REG-'.now()->year.'-900001')->first();

        if ($enrollment === null) {
            return;
        }

        Certificate::updateOrCreate(
            ['enrollment_id' => $enrollment->id, 'type' => CertificateType::Pelatihan],
            [
                'certificate_number' => 'KITA/'.($enrollment->batch->scheme->code ?? 'UMUM').'/'.now()->year.'/000001',
                'verification_token' => Str::random(32),
                'user_id' => $enrollment->user_id,
                'training_scheme_id' => $enrollment->trainingSchemeId(),
                'issuer' => CertificateIssuer::Kita,
                'holder_name' => $enrollment->participant->name,
                'scheme_name' => $enrollment->batch->scheme->name ?? 'Pelatihan',
                'issued_at' => now()->subMonth()->toDateString(),
                'valid_until' => now()->addYears(3)->toDateString(),
                'status' => CertificateStatus::Issued,
            ],
        );
    }

    /**
     * Tiga acara contoh: satu gratis mendatang, satu berbayar daring,
     * dan satu yang sudah lewat untuk mengisi arsip.
     */
    private function seedEvents(): void
    {
        if (Event::query()->exists()) {
            return;
        }

        $free = Event::create([
            'title' => 'Seminar Nasional Budaya K3 di Tempat Kerja',
            'slug' => 'seminar-budaya-k3',
            'type' => EventType::Seminar,
            'description' => '<p>Membahas penerapan budaya keselamatan kerja di sektor konstruksi dan manufaktur, dengan studi kasus dari lapangan.</p>',
            'delivery_mode' => DeliveryMode::Offline,
            'location_name' => 'TUK KITA Banguntapan',
            'address' => 'Km 6, Jl. Wonosari, Ruko Ketandan Timur No.47, Banguntapan, Bantul',
            'starts_at' => now()->addWeeks(3)->setTime(9, 0),
            'ends_at' => now()->addWeeks(3)->setTime(15, 0),
            'registration_closes_at' => now()->addWeeks(3)->subDays(2)->setTime(23, 59),
            'quota' => 80,
            'price' => 0,
            'speakers' => [
                ['name' => 'Ir. Dayat Hidayat, M.T.', 'title' => 'Ahli K3 Umum', 'bio' => 'Praktisi K3 konstruksi dengan pengalaman 15 tahun.'],
            ],
            'status' => EventStatus::Published,
        ]);

        EventRegistration::factory()->count(12)->create(['event_id' => $free->id]);

        Event::create([
            'title' => 'Webinar Investigasi Kecelakaan Kerja',
            'slug' => 'webinar-investigasi-kecelakaan-kerja',
            'type' => EventType::Webinar,
            'description' => '<p>Teknik investigasi insiden dan penyusunan laporan yang dapat dipertanggungjawabkan.</p>',
            'delivery_mode' => DeliveryMode::Online,
            'online_url' => 'https://meet.example.test/kita-webinar',
            'starts_at' => now()->addWeeks(5)->setTime(19, 0),
            'ends_at' => now()->addWeeks(5)->setTime(21, 0),
            'quota' => null,
            'price' => 150_000,
            'status' => EventStatus::Published,
        ]);

        Event::create([
            'title' => 'Workshop Penyusunan HIRADC',
            'slug' => 'workshop-hiradc',
            'type' => EventType::Workshop,
            'description' => '<p>Praktik langsung menyusun dokumen HIRADC untuk lingkungan kerja sendiri.</p>',
            'delivery_mode' => DeliveryMode::Offline,
            'location_name' => 'TUK KITA Banguntapan',
            'starts_at' => now()->subMonths(2)->setTime(9, 0),
            'ends_at' => now()->subMonths(2)->setTime(16, 0),
            'quota' => 30,
            'price' => 350_000,
            'status' => EventStatus::Completed,
        ]);
    }

    private function seedBlog(): void
    {
        $author = User::where('role', UserRole::Staff->value)->firstOrFail();

        $categories = collect([
            'Regulasi K3' => 'Pembaruan aturan dan kebijakan keselamatan kerja.',
            'Tips Lapangan' => 'Praktik baik dari lokasi kerja nyata.',
            'Sertifikasi' => 'Panduan proses uji kompetensi dan sertifikat.',
        ])->map(fn (string $description, string $name) => PostCategory::updateOrCreate(
            ['slug' => Str::slug($name)],
            ['name' => $name, 'description' => $description],
        ));

        $tags = collect(['BNSP', 'Kemnaker', 'Scaffolding', 'Alat Berat', 'Migas'])
            ->map(fn (string $name) => Tag::updateOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name],
            ));

        Post::factory()
            ->count(9)
            ->recycle($categories)
            ->create(['author_id' => $author->id])
            ->each(fn (Post $post) => $post->tags()->sync(
                $tags->random(2)->pluck('id')->all(),
            ));

        // Artikel draf dan terjadwal: harus TIDAK tampil di blog publik.
        Post::factory()->draft()->create(['author_id' => $author->id]);
        Post::factory()->scheduled()->create(['author_id' => $author->id]);
    }

    private function seedFaqs(): void
    {
        $faqs = [
            ['pendaftaran', 'Apa saja syarat mendaftar pelatihan?', 'Persyaratan berbeda tiap skema. Umumnya dibutuhkan KTP, ijazah terakhir, pas foto, dan surat keterangan pengalaman kerja.'],
            ['pendaftaran', 'Berapa lama proses pendaftaran?', 'Pendaftaran diproses dalam 1x24 jam kerja setelah berkas dan pembayaran diverifikasi.'],
            ['pembayaran', 'Bagaimana cara pembayaran?', 'Pembayaran dapat dilakukan melalui transfer bank ke rekening resmi KITA atau kanal pembayaran daring yang tersedia.'],
            ['pembayaran', 'Apakah bisa dibayar perusahaan?', 'Bisa. Kami menerbitkan invoice atas nama perusahaan untuk pembayaran kolektif.'],
            ['pelatihan', 'Berapa persen praktik dalam pelatihan?', 'Kurikulum KITA berbasis 70% praktik lapangan nyata.'],
            ['sertifikat', 'Berapa lama sertifikat terbit?', 'Sertifikat terbit setelah peserta dinyatakan kompeten dalam uji kompetensi, umumnya 14–30 hari kerja.'],
            ['sertifikat', 'Berapa lama masa berlaku sertifikat?', 'Umumnya 3 tahun, bergantung pada ketentuan lembaga sertifikasi penerbit.'],
        ];

        foreach ($faqs as $order => [$group, $question, $answer]) {
            Faq::updateOrCreate(
                ['question' => $question],
                ['group' => $group, 'answer' => $answer, 'sort_order' => $order, 'is_published' => true],
            );
        }
    }

    private function seedPages(): void
    {
        $pages = [
            ['Kebijakan Privasi', 'kebijakan-privasi', '<p>Halaman ini menjelaskan bagaimana KITA mengumpulkan, menggunakan, dan melindungi data pribadi peserta sesuai Undang-Undang Nomor 27 Tahun 2022 tentang Pelindungan Data Pribadi.</p>'],
            ['Syarat & Ketentuan', 'syarat-ketentuan', '<p>Syarat dan ketentuan penggunaan layanan pelatihan dan uji kompetensi KITA.</p>'],
        ];

        foreach ($pages as [$title, $slug, $content]) {
            Page::updateOrCreate(
                ['slug' => $slug],
                ['title' => $title, 'content' => $content, 'status' => 'published'],
            );
        }
    }

    private function seedTestimonials(): void
    {
        $schemes = TrainingScheme::published()->take(3)->get();

        Testimonial::factory()
            ->count(6)
            ->recycle($schemes)
            ->create();
    }

    private function seedPartners(): void
    {
        $partners = [
            ['LSP Mitra K3 Nusantara', 'lsp', 'Lembaga Sertifikasi Profesi mitra penyelenggaraan uji kompetensi dan penyediaan asesor berlisensi BNSP.'],
            ['LPK Teknika Mandiri', 'lpk', 'Mitra pemanfaatan fasilitas praktikum alat berat, simulator K3, dan laboratorium teknis.'],
        ];

        foreach ($partners as $order => [$name, $type, $description]) {
            Partner::updateOrCreate(
                ['name' => $name],
                [
                    'type' => $type,
                    'description' => $description,
                    'mou_signed_at' => now()->subMonths(6),
                    'mou_expires_at' => now()->addYears(2),
                    'is_published' => true,
                    'sort_order' => $order,
                ],
            );
        }
    }
}
