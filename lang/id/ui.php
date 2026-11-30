<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

/*
 * Teks antarmuka berbahasa Indonesia.
 *
 * Seluruh grup ini dikirim ke peramban sebagai satu kamus; React
 * membacanya lewat hook useTranslation(). Padanan bahasa Inggrisnya ada
 * di lang/en/ui.php, dan kunci yang belum diterjemahkan di sana jatuh
 * kembali ke kalimat Indonesia di berkas ini.
 */

return [

    /*
     * Dipakai helper pemformat di resources/js/lib/format.ts. Teksnya
     * tinggal di sini, bukan di berkas TypeScript-nya, supaya tidak ada
     * kalimat antarmuka yang hidup di luar kamus.
     */
    'format' => [
        'price_on_request' => 'Hubungi kami',
        'seats_full' => 'Kuota penuh',
        'seats_left' => 'Sisa :count kursi',
        'seats_available' => ':left dari :total kursi tersedia',
    ],

    'calendar' => [
        'previous_month' => 'Bulan sebelumnya',
        'next_month' => 'Bulan berikutnya',
        'empty' => 'Tidak ada jadwal pada :month.',
    ],

    'common' => [
        'detail' => 'Lihat Detail',
        'register' => 'Daftar',
        'from_price' => 'Mulai dari',
        'days' => ':count hari',
        'online' => 'Daring',
        'date' => 'Tanggal',
        'location' => 'Lokasi',
        'certification_body' => 'Lembaga sertifikasi',
        'duration' => 'Durasi',
        'open_batches' => ':count jadwal dibuka',
        'scheme_illustration' => 'Ilustrasi program :name',
        'pagination' => 'Paginasi',
        'reading_minutes' => ':count menit baca',
    ],

    'home' => [
        'badge' => 'Tempat Uji Kompetensi & Lembaga Pelatihan',
        'headline' => 'Tingkatkan Kompetensi K3 Anda bersama',
        'headline_accent' => 'KITA',
        'lead' => 'Lembaga pelatihan profesional dan Tempat Uji Kompetensi bidang K3. Kurikulum berbasis praktik, diajar praktisi lapangan, diakhiri uji kompetensi bersertifikat nasional.',
        'cta_programs' => 'Jelajahi Program',
        'cta_schedule' => 'Lihat Jadwal',
        'stat_schemes' => 'Skema sertifikasi',
        'stat_fields' => 'Bidang unggulan',
        'stat_open_batches' => 'Jadwal dibuka',
        'card_schemes_value' => ':count Skema',
        'card_schemes_label' => 'Sertifikasi kompetensi',
        'card_audience_label' => 'Perorangan dan perusahaan',
        'card_recognised_label' => 'Sertifikat diakui nasional',
        'fields_title' => 'Jelajahi Bidang',
        'fields_accent' => 'Pelatihan Unggulan',
        'fields_subtitle' => 'Tiga bidang keahlian yang menjadi fokus KITA, masing-masing dengan skema sertifikasi yang diakui nasional.',
        'field_caption' => ':count skema pelatihan',
        'why_title' => 'Mengapa Belajar bersama',
        'why_accent' => 'KITA?',
        'why_card_practice_value' => '70% Praktik',
        'why_card_practice_label' => 'Berbasis lapangan nyata',
        'why_card_mentor_value' => 'Praktisi',
        'why_card_mentor_label' => 'Pengajar berpengalaman',
        'why_card_tuk_value' => 'TUK Resmi',
        'why_card_tuk_label' => 'Tempat uji kompetensi',
        'why_card_partner_value' => 'Mitra LSP',
        'why_card_partner_label' => 'MoU lembaga sertifikasi',
        'advantage_1' => 'Kurikulum 70% berbasis praktik lapangan nyata',
        'advantage_2' => 'Diajar langsung oleh praktisi berpengalaman',
        'advantage_3' => 'Sertifikasi resmi BNSP, Kemnaker, dan Migas',
        'advantage_4' => 'Tempat Uji Kompetensi (TUK) dengan fasilitas lengkap',
        'advantage_5' => 'Melayani perorangan maupun in-house perusahaan',
        'cta_corporate' => 'Pelatihan untuk Perusahaan',
        'featured_title' => 'Program',
        'featured_accent' => 'Unggulan',
        'featured_subtitle' => 'Skema pelatihan yang paling banyak diikuti peserta.',
        'featured_all' => 'Lihat Semua Program →',
        'batches_title' => 'Jadwal',
        'batches_accent' => 'Terdekat',
        'batches_subtitle' => 'Kuota terbatas. Pendaftaran ditutup beberapa hari sebelum pelaksanaan.',
        'batches_all' => 'Semua Jadwal →',
        'batches_empty_title' => 'Belum ada jadwal yang dibuka',
        'batches_empty_description' => 'Jadwal batch terdekat akan diumumkan di halaman ini.',
        'testimonials_title' => 'Kata',
        'testimonials_accent' => 'Alumni',
        'posts_title' => 'Artikel',
        'posts_accent' => 'Terbaru',
        'posts_all' => 'Semua Artikel →',
        'cta_title' => 'Mulai Tingkatkan Kompetensi Anda Hari Ini',
        'cta_lead' => 'Buat akun gratis, pilih jadwal, dan lengkapi berkas pendaftaran secara daring.',
        'cta_register' => 'Buat Akun Gratis →',
    ],

    'faq' => [
        'heading' => 'Pertanyaan Umum',
        'empty_title' => 'Belum ada pertanyaan terdaftar',
        'empty_description' => 'Hubungi tim KITA untuk pertanyaan apa pun seputar pelatihan dan sertifikasi.',
        'groups' => [
            'umum' => 'Umum',
            'pendaftaran' => 'Pendaftaran',
            'pembayaran' => 'Pembayaran',
            'pelatihan' => 'Pelaksanaan Pelatihan',
            'sertifikat' => 'Sertifikat',
        ],
    ],

    'page' => [
        'updated_at' => 'Terakhir diperbarui :date',
    ],

    'verify' => [
        'heading' => 'Verifikasi Sertifikat',
        'lead' => 'Periksa keaslian dan masa berlaku sertifikat yang diterbitkan :company.',
        'number_label' => 'Nomor sertifikat',
        'submit' => 'Periksa Sertifikat',
        'qr_hint' => 'Setiap sertifikat KITA memuat kode QR. Memindainya membuka halaman hasil verifikasi secara langsung tanpa perlu mengetik nomornya.',
    ],

    'mentors' => [
        'heading' => 'Pengajar & Asesor',
        'lead' => 'Pelatihan diajar langsung oleh praktisi yang sudah bertahun-tahun bekerja di bidangnya, termasuk asesor kompetensi berlisensi.',
        'assessor' => 'Asesor',
        'assessor_title' => 'Asesor kompetensi berlisensi',
        'empty_title' => 'Profil pengajar sedang disiapkan',
        'empty_description' => 'Daftar pengajar dan asesor akan segera ditampilkan di halaman ini.',
    ],

    'search' => [
        'heading' => 'Pencarian',
        'head_title' => 'Pencarian: :keyword',
        'input_label' => 'Kata kunci pencarian',
        'placeholder' => 'Cari pelatihan, jadwal, kelas, seminar, atau artikel',
        'submit' => 'Cari',
        'prompt' => 'Ketik kata kunci untuk mulai mencari.',
        'empty_title' => 'Tidak ada hasil untuk ":keyword"',
        'empty_description' => 'Coba kata kunci yang lebih umum, misalnya nama bidang pelatihan atau kode skema.',
        'total' => ':count hasil untuk',
        'group_schemes' => 'Skema Pelatihan',
        'group_batches' => 'Jadwal Batch',
        'group_courses' => 'Kelas Online',
        'group_events' => 'Seminar & Event',
        'group_posts' => 'Artikel',
    ],

    'about' => [
        'heading' => 'Tentang KITA',
        'lead' => ':company adalah lembaga pelatihan profesional yang berdedikasi untuk mencetak talenta-talenta unggul di Indonesia. Kami hadir sebagai solusi atas kesenjangan antara dunia pendidikan dan kebutuhan industri nyata. Dengan kurikulum yang adaptif dan berbasis praktik, KITA membantu individu serta organisasi mencapai standar kompetensi tertinggi di bidangnya.',
        'values_title' => 'Nilai-Nilai Utama',
        'legality_title' => 'Data Profil & Legalitas',
        'legality_description' => 'Seluruh kegiatan pelatihan dan uji kompetensi KITA diselenggarakan di bawah badan hukum yang terdaftar resmi.',
        'legality' => [
            'name' => 'Nama kelembagaan',
            'legal_name' => 'Badan hukum',
            'operational_status' => 'Status operasional',
            'ahu' => 'Pengesahan SK AHU',
            'nib' => 'Nomor Induk Berusaha (NIB)',
            'npwp' => 'NPWP perusahaan',
            'address' => 'Alamat sarana uji & kantor',
        ],
        'personnel_title' => 'Personil',
        'personnel_description' => 'Struktur manajemen dan verifikator yang bertanggung jawab atas kelancaran operasional pelatihan serta pelaksanaan uji kompetensi.',
        'core_values' => [
            'kompeten' => 'Mengedepankan kualitas dan keahlian tinggi.',
            'inovatif' => 'Memperbarui metode sesuai perkembangan teknologi.',
            'terpercaya' => 'Menjaga integritas seluruh proses pembelajaran.',
            'adaptif' => 'Menyesuaikan diri dengan kebutuhan pasar kerja.',
        ],
        'core_value_titles' => [
            'kompeten' => 'Kompeten',
            'inovatif' => 'Inovatif',
            'terpercaya' => 'Terpercaya',
            'adaptif' => 'Adaptif',
        ],
    ],

    'partners' => [
        'heading' => 'Mitra & Kerja Sama',
        'lead' => 'KITA membangun sinergi dan kemitraan resmi melalui Nota Kesepahaman (MoU) bersama lembaga sertifikasi dan pelatihan terpercaya.',
        'scope_title' => 'Ruang Lingkup Kerja Sama',
        'list_title' => 'Mitra Kami',
        'logo_alt' => 'Logo :name',
        'mou_since' => 'MoU sejak :date',
        'empty_title' => 'Daftar mitra sedang disiapkan',
        'empty_description' => 'Informasi mitra LSP dan LPK akan segera ditampilkan di halaman ini.',
        'types' => [
            'lsp' => 'Lembaga Sertifikasi Profesi',
            'lpk' => 'Lembaga Pelatihan Kerja',
            'corporate' => 'Mitra Korporat',
            'instansi' => 'Instansi',
        ],
        'scopes' => [
            'tuk' => 'Penunjukan lokasi TUK Sewaktu & Tempat Kerja resmi',
            'assessor' => 'Penyediaan Asesor Kompetensi terlisensi BNSP',
            'quality' => 'Pengawasan mutu ujian dan rekomendasi penerbitan Sertifikat Kompetensi',
            'facility' => 'Pemanfaatan bersama fasilitas praktikum alat berat, simulator K3, dan laboratorium teknis',
            'preassessment' => 'Penyelenggaraan Pra-Asesmen bagi peserta pelatihan',
            'equipment' => 'Penyediaan, verifikasi, dan pemeliharaan alat uji kompetensi',
            'remote' => 'Sertifikasi Jarak Jauh (SJJ) / Paperless Assessment System',
        ],
    ],

    'courses' => [
        'heading' => 'Kelas',
        'heading_accent' => 'Online',
        'subtitle' => 'Materi K3 yang dapat dipelajari kapan saja. Pelajaran bertanda pratinjau bisa dicoba tanpa mendaftar.',
        'search_placeholder' => 'Cari kelas',
        'empty_title' => 'Belum ada kelas online',
        'empty_description' => 'Kelas online KITA sedang disiapkan. Sementara itu, lihat katalog pelatihan tatap muka kami.',
        'thumbnail_fallback' => 'Kelas Online',
        'modules' => ':count modul',
        'minutes' => '±:count menit',
    ],

    /*
     * Label enum yang terbaca pengunjung. Hanya enum yang benar-benar muncul
     * di halaman publik yang dipindahkan ke sini; enum area kerja tetap
     * menulis labelnya di kelasnya sendiri karena stafnya berbahasa
     * Indonesia.
     *
     * Kunci daunnya adalah nilai enum itu sendiri, sehingga label() cukup
     * menyusun satu kunci dan tidak perlu match() kedua yang bisa
     * tertinggal saat sebuah case ditambahkan.
     */
    'enums' => [
        'certification_body' => [
            'bnsp' => 'BNSP',
            'kemnaker' => 'Kemnaker RI',
            'migas' => 'Kementerian ESDM (Migas)',
            'internal' => 'Sertifikat KITA',
        ],
        'delivery_mode' => [
            'offline' => 'Tatap Muka',
            'online' => 'Daring',
            'hybrid' => 'Hibrida',
        ],
        'batch_status' => [
            'draft' => 'Draf',
            'open' => 'Pendaftaran Dibuka',
            'closed' => 'Pendaftaran Ditutup',
            'running' => 'Sedang Berjalan',
            'completed' => 'Selesai',
            'cancelled' => 'Dibatalkan',
        ],
        'course_level' => [
            'dasar' => 'Dasar',
            'menengah' => 'Menengah',
            'lanjut' => 'Lanjut',
        ],
        'course_access_type' => [
            'enrolled_only' => 'Peserta Batch',
            'purchasable' => 'Dapat Dibeli',
            'free' => 'Gratis',
        ],
        'lesson_type' => [
            'video' => 'Video',
            'text' => 'Teks',
            'pdf' => 'PDF',
            'link' => 'Tautan',
            'live' => 'Sesi Langsung',
        ],
        'event_type' => [
            'seminar' => 'Seminar',
            'workshop' => 'Workshop',
            'webinar' => 'Webinar',
            'gathering' => 'Gathering',
        ],
        'event_status' => [
            'draft' => 'Draf',
            'published' => 'Terbit',
            'closed' => 'Pendaftaran Ditutup',
            'completed' => 'Selesai',
            'cancelled' => 'Dibatalkan',
        ],
        'event_registration_status' => [
            'registered' => 'Terdaftar',
            'confirmed' => 'Terkonfirmasi',
            'attended' => 'Hadir',
            'cancelled' => 'Dibatalkan',
        ],
        'certificate_type' => [
            'pelatihan' => 'Sertifikat Pelatihan',
            'kompetensi' => 'Sertifikat Kompetensi',
        ],
        'certificate_status' => [
            'draft' => 'Draf',
            'issued' => 'Terbit',
            'revoked' => 'Dicabut',
            'expired' => 'Kedaluwarsa',
        ],
        'certificate_issuer' => [
            'kita' => 'KITA',
            'lsp' => 'LSP Mitra',
            'kemnaker' => 'Kemnaker RI',
            'migas' => 'Kementerian ESDM (Migas)',
        ],
    ],

    'schemes' => [
        'heading' => 'Program Pelatihan',
        'lead' => 'Skema pelatihan dan sertifikasi kompetensi yang diselenggarakan KITA. Seluruhnya berbasis praktik dan diakhiri uji kompetensi.',
        'search_label' => 'Cari program',
        'search_placeholder' => 'Nama atau kode skema',
        'filter_field' => 'Bidang',
        'filter_body' => 'Lembaga sertifikasi',
        'filter_sort' => 'Urutkan',
        'filter_mode' => 'Metode pelaksanaan',
        'all_fields' => 'Semua bidang',
        'all_modes' => 'Semua metode',
        'all_bodies' => 'Semua lembaga',
        'sort_relevant' => 'Paling relevan',
        'sort_name' => 'Nama A–Z',
        'sort_price' => 'Harga terendah',
        'sort_newest' => 'Terbaru',
        'showing' => 'Menampilkan :from–:to dari :total program',
        'empty_title' => 'Program tidak ditemukan',
        'empty_description' => 'Coba ubah kata kunci atau hapus sebagian filter yang aktif.',
    ],

    'batches' => [
        'heading' => 'Jadwal Pelatihan',
        'lead' => 'Seluruh batch yang dibuka. Kuota terbatas dan pendaftaran ditutup beberapa hari sebelum pelaksanaan.',
        'filter_field' => 'Bidang',
        'filter_mode' => 'Metode',
        'filter_month' => 'Bulan',
        'all_months' => 'Semua bulan',
        'found' => ':count jadwal ditemukan',
        'view_group' => 'Pilih tampilan',
        'view_list' => 'Daftar',
        'view_calendar' => 'Kalender',
        'empty_title' => 'Belum ada jadwal pada filter ini',
        'empty_description' => 'Coba pilih bulan atau bidang lain. Anda juga dapat mengajukan jadwal khusus untuk tim perusahaan.',
    ],

    'blog' => [
        'heading' => 'Blog',
        'lead' => 'Wawasan seputar keselamatan kerja, regulasi, dan sertifikasi kompetensi.',
        'cover_alt' => 'Sampul artikel :title',
        'search_placeholder' => 'Cari artikel',
        'categories' => 'Kategori',
        'tags' => 'Tag',
        'empty_title' => 'Belum ada artikel',
        'empty_description' => 'Artikel akan segera terbit. Coba hapus filter yang aktif.',
    ],

    'post' => [
        'breadcrumb' => 'Breadcrumb',
        'related' => 'Artikel Terkait',
    ],

    'preview' => [
        'breadcrumb_label' => 'Pratinjau',
        'lesson_caption' => 'Pelajaran pratinjau · :type',
        'open_external' => 'Buka :type',
        'cta_title' => 'Ini baru cuplikannya.',
        'cta_lead' => 'Daftar pelatihan KITA untuk membuka seluruh pelajaran di kelas ini.',
    ],

    'verify_result' => [
        'heading' => 'Hasil Verifikasi',
        'not_found_title' => 'Sertifikat tidak ditemukan',
        'not_found_description' => 'Tautan ini tidak cocok dengan sertifikat mana pun yang kami terbitkan. Periksa kembali kode QR atau nomornya.',
        'valid' => 'Sertifikat sah dan berlaku',
        'invalid' => 'Sertifikat tidak berlaku — :status',
        'number' => 'Nomor sertifikat',
        'holder' => 'Pemegang',
        'scheme' => 'Program',
        'type' => 'Jenis',
        'issuer' => 'Penerbit',
        'issued_at' => 'Tanggal terbit',
        'valid_until' => 'Berlaku sampai',
        'no_expiry' => 'Tanpa batas masa berlaku',
        'check_another' => 'Periksa sertifikat lain',
    ],

    'contact' => [
        'heading' => 'Hubungi Kami',
        'lead' => 'Tim helpdesk KITA siap membantu pertanyaan seputar program, jadwal, dan persyaratan sertifikasi.',
        'address_title' => 'Alamat Kantor & Sarana Uji',
        'email_title' => 'Email',
        'team_title' => 'Kontak Tim Kami',
        'service_title' => 'Layanan',
        'service_description' => 'Melayani Pelatihan & Uji Kompetensi perorangan (Public Class) maupun perusahaan (In-House Corporate Training).',
        'form_title' => 'Kirim Pesan',
        'name' => 'Nama lengkap',
        'email' => 'Email',
        'phone' => 'Nomor telepon',
        'subject' => 'Subjek',
        'message' => 'Pesan',
        'submit' => 'Kirim Pesan',
        'flash_success' => 'Pesan Anda sudah kami terima. Tim KITA akan menghubungi Anda.',
    ],

    'corporate' => [
        'eyebrow' => 'In-House Corporate Training',
        'heading' => 'Pelatihan K3 untuk tim Anda, di lokasi dan jadwal Anda',
        'lead' => 'Materi disusun mengikuti risiko dan proses kerja nyata di perusahaan Anda, diakhiri uji kompetensi bersama LSP mitra.',
        'benefits_title' => 'Keunggulan In-House',
        'form_title' => 'Ajukan Permintaan Penawaran',
        'form_lead' => 'Tim KITA akan menghubungi Anda dalam 1x24 jam kerja.',
        'company_name' => 'Nama perusahaan',
        'contact_name' => 'Nama penanggung jawab',
        'contact_position' => 'Jabatan',
        'contact_email' => 'Email',
        'contact_phone' => 'Nomor telepon',
        'scheme' => 'Skema pelatihan yang diminati',
        'undecided' => 'Belum menentukan',
        'participant_count' => 'Jumlah peserta',
        'preferred_start_date' => 'Tanggal yang diinginkan',
        'delivery_mode' => 'Metode pelaksanaan',
        'preferred_location' => 'Lokasi pelaksanaan',
        'message' => 'Kebutuhan tambahan',
        'submit' => 'Kirim Permintaan',
        'flash_success' => 'Permintaan Anda sudah kami terima. Tim KITA akan menghubungi dalam 1x24 jam kerja.',
        'benefits' => [
            'tailored' => ['title' => 'Materi disesuaikan', 'description' => 'Kurikulum dirancang mengikuti risiko dan proses kerja di lokasi Anda.'],
            'onsite' => ['title' => 'Di lokasi Anda', 'description' => 'Pelatihan dapat diselenggarakan di site, kantor, atau di TUK KITA.'],
            'flexible' => ['title' => 'Jadwal fleksibel', 'description' => 'Waktu pelaksanaan menyesuaikan shift dan jadwal operasional perusahaan.'],
            'certified' => ['title' => 'Sertifikasi resmi', 'description' => 'Uji kompetensi bersama LSP mitra, sertifikat diakui secara nasional.'],
        ],
    ],

    'mentor' => [
        'assessor_badge' => 'Asesor Kompetensi',
        'license_number' => 'Nomor lisensi asesor: :number',
        'profile' => 'Profil',
        'expertise' => 'Bidang Keahlian',
        'certifications' => 'Sertifikasi',
        'schemes' => 'Program yang Diampu',
        'schemes_empty_title' => 'Belum ada penugasan tercatat',
        'schemes_empty_description' => 'Program yang diampu pengajar ini akan muncul setelah ditugaskan ke batch.',
        'upcoming' => 'Jadwal Mendatang',
        'default_job_title' => 'Pengajar',
    ],

    'batch' => [
        'info_title' => 'Informasi Pelaksanaan',
        'quota' => 'Kuota',
        'registration_closes' => 'Pendaftaran ditutup',
        'sessions_title' => 'Rangkaian Sesi',
        'mentors_title' => 'Pengajar',
        'price_label' => 'Biaya pelatihan',
        'early_bird' => 'Harga early bird berlaku sampai :date',
        'enroll' => 'Daftar Sekarang',
        'login_to_enroll' => 'Masuk untuk Mendaftar',
        'full' => 'Kuota batch ini sudah penuh',
        'closed' => 'Pendaftaran batch ini sudah ditutup',
        'see_scheme' => 'Lihat detail program →',
    ],

    'scheme' => [
        'validity' => 'Masa berlaku',
        'validity_years' => ':count tahun',
        'duration_hours' => ':count JP',
        'price' => 'Biaya',
        'about' => 'Tentang Program',
        'audience' => 'Sasaran Peserta',
        'requirements' => 'Persyaratan',
        'outcomes' => 'Capaian Pembelajaran',
        'facilities' => 'Fasilitas',
        'detail_empty_title' => 'Rincian program sedang disiapkan',
        'detail_empty_description' => 'Deskripsi lengkap, persyaratan, dan silabus program ini akan segera tersedia. Hubungi tim KITA untuk informasi detail.',
        'units' => 'Unit Kompetensi',
        'batches' => 'Jadwal Tersedia',
        'batches_empty_title' => 'Belum ada jadwal yang dibuka',
        'batches_empty_description' => 'Jadwal batch berikutnya untuk program ini belum diumumkan. Ajukan permintaan jadwal khusus untuk tim perusahaan Anda.',
        'batches_empty_action' => 'Ajukan Jadwal Khusus',
        'testimonials' => 'Kata Alumni',
        'faqs' => 'Pertanyaan Umum',
        'price_from' => 'Biaya mulai dari',
        'cta_batches' => 'Lihat Jadwal & Daftar',
        'cta_check' => 'Cek Ketersediaan',
        'cta_corporate' => 'Untuk Perusahaan',
        'brochure' => 'Unduh brosur',
        'batches_available' => ':count jadwal tersedia',
        'related' => 'Program Terkait',
    ],

    'course' => [
        'counts' => ':modules modul · :lessons pelajaran',
        'accompanies' => 'Menyertai pelatihan',
        'content_title' => 'Isi',
        'content_accent' => 'Kelas',
        'sequential_note' => 'Pelajaran terbuka berurutan setelah Anda terdaftar.',
        'preview_badge' => 'Pratinjau',
        'benefit_any_device' => 'Akses dari perangkat apa pun',
        'benefit_progress' => 'Progres belajar tersimpan',
        'cta' => 'Daftar untuk Mengikuti',
        'cta_note' => 'Kelas terbuka otomatis setelah pendaftaran pelatihan Anda diverifikasi.',
    ],

    'event' => [
        'heading' => 'Seminar & Event',
        'archive_heading' => 'Arsip Seminar & Event',
        'head_archive' => 'Arsip Event',
        'lead' => 'Seminar, workshop, webinar, dan gathering K3 yang diselenggarakan :company.',
        'filter_type' => 'Saring berdasarkan jenis acara',
        'all_types' => 'Semua jenis',
        'upcoming' => 'Mendatang',
        'archive' => 'Arsip',
        'empty_title' => 'Belum ada acara terjadwal',
        'empty_archive_title' => 'Belum ada acara di arsip',
        'empty_description' => 'Ikuti kanal resmi KITA untuk kabar seminar dan workshop berikutnya.',
        'free' => 'Gratis',
        'time' => 'Waktu',
        'quota' => 'Kuota',
        'seats_unlimited' => 'Kuota tidak dibatasi',
        'back' => '← Seminar & Event',
        'speakers' => 'Pembicara',
        'online_location' => 'Daring — tautan dikirim bersama e-tiket',
        'open_map' => 'Buka di peta',
        'registration_closes_label' => 'Penutupan pendaftaran',
        'registration_closes' => 'Pendaftaran ditutup :time WIB',
        'form_title' => 'Formulir Pendaftaran',
        'form_name' => 'Nama lengkap',
        'form_email' => 'Email',
        'form_phone' => 'Nomor WhatsApp',
        'form_company' => 'Instansi / perusahaan',
        'form_job_title' => 'Jabatan',
        'submit_free' => 'Daftar Sekarang',
        'submit_paid' => 'Daftar & Bayar',
        'note_free' => 'E-tiket beserta kode QR dikirim ke email yang Anda isi.',
        'note_paid' => 'Kursi Anda ditahan setelah formulir dikirim. E-tiket beserta kode QR menyusul begitu pembayaran dikonfirmasi.',
        'closed' => 'Pendaftaran untuk acara ini sudah ditutup.',
    ],

    'ticket' => [
        'head_title' => 'E-tiket :event',
        'eyebrow' => 'E-tiket :type',
        'checked_in' => 'Sudah check-in pada :time WIB',
        'qr_alt' => 'Kode QR tiket :code',
        'show_at_desk' => 'Tunjukkan kode ini di meja registrasi.',
        'qr_hidden' => 'Kode QR tidak ditampilkan untuk tiket yang tidak berlaku.',
        'holder' => 'Atas nama',
        'enter_online' => 'Masuk ruang daring',
        'see_event' => 'Lihat detail acara',
    ],

    /*
     * Halaman autentikasi. Sebelumnya masih bawaan starter kit dan
     * berbahasa Inggris, sehingga situs berbahasa Indonesia mengirim
     * pengunjungnya ke formulir login berbahasa Inggris.
     */
    'auth' => [
        'brand_tagline' => 'Tempat Uji Kompetensi & Lembaga Pelatihan K3',
        'brand_point_1' => 'Kurikulum 70% praktik lapangan nyata',
        'brand_point_2' => 'Sertifikasi resmi BNSP, Kemnaker, dan Migas',
        'brand_point_3' => 'Berkas pendaftaran diurus sepenuhnya daring',
        'back_to_site' => '← Kembali ke situs',
        'login_head' => 'Masuk',
        'login_title' => 'Masuk ke akun Anda',
        'login_description' => 'Masukkan email dan kata sandi Anda untuk masuk.',
        'email' => 'Alamat email',
        'password' => 'Kata sandi',
        'forgot_password' => 'Lupa kata sandi?',
        'remember_me' => 'Ingat saya',
        'login_submit' => 'Masuk',
        'no_account' => 'Belum punya akun?',
        'sign_up' => 'Daftar',

        'register_head' => 'Daftar',
        'register_title' => 'Buat akun baru',
        'register_description' => 'Isi data Anda di bawah ini untuk membuat akun.',
        'name' => 'Nama',
        'name_placeholder' => 'Nama lengkap',
        'confirm_password' => 'Ulangi kata sandi',
        'register_submit' => 'Buat Akun',
        'have_account' => 'Sudah punya akun?',

        'forgot_head' => 'Lupa kata sandi',
        'forgot_title' => 'Lupa kata sandi',
        'forgot_description' => 'Masukkan email Anda untuk menerima tautan penyetelan ulang kata sandi.',
        'forgot_submit' => 'Kirim Tautan Penyetelan Ulang',
        'or_return_to' => 'Atau kembali ke',
        'login_lowercase' => 'halaman masuk',

        'reset_head' => 'Setel ulang kata sandi',
        'reset_title' => 'Setel ulang kata sandi',
        'reset_description' => 'Masukkan kata sandi baru Anda di bawah ini.',
        'reset_submit' => 'Setel Ulang Kata Sandi',

        'verify_head' => 'Verifikasi email',
        'verify_title' => 'Verifikasi email',
        'verify_description' => 'Mohon verifikasi alamat email Anda dengan menekan tautan yang baru kami kirimkan.',
        'verify_sent' => 'Tautan verifikasi baru sudah dikirim ke alamat email yang Anda isi saat mendaftar.',
        'verify_resend' => 'Kirim Ulang Email Verifikasi',
        'logout' => 'Keluar',

        'confirm_head' => 'Konfirmasi kata sandi',
        'confirm_title' => 'Konfirmasi kata sandi',
        'confirm_description' => 'Ini area aman. Mohon konfirmasi kata sandi Anda sebelum melanjutkan.',
        'confirm_submit' => 'Konfirmasi Kata Sandi',
        'passkey_confirm' => 'Konfirmasi dengan passkey',
        'passkey_confirming' => 'Mengonfirmasi…',
        'passkey_or_password' => 'Atau konfirmasi dengan kata sandi',
        'passkey_sign_in' => 'Masuk dengan passkey',
        'passkey_authenticating' => 'Memverifikasi…',
        'passkey_or_email' => 'Atau lanjutkan dengan email',

        'two_factor_head' => 'Autentikasi dua faktor',
        'two_factor_code_title' => 'Kode autentikasi',
        'two_factor_code_description' => 'Masukkan kode autentikasi dari aplikasi authenticator Anda.',
        'two_factor_code_toggle' => 'masuk memakai kode pemulihan',
        'two_factor_recovery_title' => 'Kode pemulihan',
        'two_factor_recovery_description' => 'Konfirmasi akses ke akun Anda dengan memasukkan salah satu kode pemulihan darurat.',
        'two_factor_recovery_toggle' => 'masuk memakai kode autentikasi',
        'two_factor_recovery_placeholder' => 'Masukkan kode pemulihan',
        'two_factor_continue' => 'Lanjutkan',
        'two_factor_or' => 'atau Anda dapat ',
    ],

    'nav' => [
        'home' => 'Beranda',
        'schemes' => 'Pelatihan',
        'batches' => 'Jadwal',
        'courses' => 'Kelas Online',
        'mentors' => 'Pengajar',
        'partners' => 'Mitra',
        'blog' => 'Blog',
        'about' => 'Tentang',
        'contact' => 'Kontak',
        'corporate' => 'Pelatihan Perusahaan',
        'search' => 'Cari di situs KITA',
        'dashboard' => 'Dashboard',
        'login' => 'Masuk',
        'register' => 'Daftar Sekarang',
        'open_menu' => 'Buka menu',
        'close_menu' => 'Tutup menu',
        'follow_us' => 'Ikuti kami:',
        'language' => 'Pilih bahasa',
        'faq' => 'FAQ',
        'search_label' => 'Pencarian',
    ],

    /*
     * Judul dan deskripsi halaman untuk <title>, meta description, dan
     * remah roti. Dibaca di sisi server dengan __('ui.seo...'), bukan di
     * React, karena mesin pencari membacanya dari HTML yang dikirim.
     */
    'seo' => [
        'schemes' => [
            'title' => 'Program Pelatihan & Sertifikasi',
            'description' => 'Katalog skema pelatihan dan uji kompetensi K3 bersertifikat, dikelompokkan menurut bidangnya.',
        ],
        'batches' => [
            'title' => 'Jadwal Pelatihan',
            'description' => 'Jadwal batch pelatihan dan uji kompetensi K3 terdekat, lengkap dengan lokasi, biaya, dan sisa kursi.',
        ],
        'courses' => [
            'title' => 'Kelas Online',
            'description' => 'Kelas online K3 yang dapat diikuti mandiri, lengkap dengan pelajaran pratinjau yang bisa dicoba tanpa mendaftar.',
            'preview_suffix' => ':lesson — Pratinjau',
        ],
        'blog' => [
            'title' => 'Blog & Artikel K3',
            'description' => 'Artikel, regulasi, dan panduan praktis seputar keselamatan dan kesehatan kerja.',
        ],
        'faq' => [
            'title' => 'Pertanyaan yang Sering Diajukan',
            'description' => 'Jawaban atas pertanyaan seputar pendaftaran, pembayaran, pelaksanaan pelatihan, dan sertifikat.',
        ],
        'about' => [
            'title' => 'Tentang Kami',
            'description' => 'Profil, legalitas, dan rekam jejak :company sebagai lembaga pelatihan dan Tempat Uji Kompetensi K3.',
        ],
        'contact' => [
            'title' => 'Kontak',
            'description' => 'Alamat, telepon, WhatsApp, dan email :company.',
        ],
        'partners' => [
            'title' => 'Mitra & Kerja Sama',
            'description' => 'Lembaga sertifikasi, perusahaan, dan institusi yang bekerja sama dengan :company.',
        ],
        'mentors' => [
            'title' => 'Pengajar & Asesor',
            'description' => 'Praktisi dan asesor kompetensi yang mengampu pelatihan di :company.',
            'profile_description' => 'Profil pengajar :name di :company.',
        ],
        'corporate' => [
            'title' => 'In-House Corporate Training',
            'description' => 'Pelatihan K3 di lokasi perusahaan Anda, dengan jadwal dan materi yang disesuaikan kebutuhan operasional.',
        ],
        'search' => [
            'title' => 'Pencarian',
            'title_with_keyword' => 'Hasil pencarian: :keyword',
            'description' => 'Cari skema pelatihan, jadwal batch, kelas online, seminar, dan artikel KITA.',
        ],
        'events' => [
            'title' => 'Seminar & Event',
            'archive_title' => 'Arsip Seminar & Event',
            'description' => 'Seminar, workshop, webinar, dan gathering K3 yang diselenggarakan :company.',
        ],
        'ticket' => [
            'title' => 'E-tiket :event',
            'description' => 'E-tiket untuk :event.',
        ],
    ],

    'footer' => [
        'quick_links' => 'Tautan Cepat',
        'information' => 'Informasi',
        'about_us' => 'Tentang Kami',
        'events' => 'Seminar & Event',
        'mentors' => 'Pengajar & Asesor',
        'partners' => 'Mitra & Kerja Sama',
        'verify' => 'Verifikasi Sertifikat',
        'faq' => 'Pertanyaan Umum',
        'contact_us' => 'Hubungi Kami',
        'contact_blurb' => 'Konsultasi gratis seputar program pelatihan dan uji kompetensi.',
        'whatsapp' => 'Chat via WhatsApp',
        'whatsapp_aria' => 'Hubungi kami lewat WhatsApp',
        'rights' => 'Hak cipta dilindungi.',
        'privacy' => 'Kebijakan Privasi',
        'terms' => 'Syarat & Ketentuan',
        'developed_by' => 'Dikembangkan oleh Jowtech',
    ],

];
