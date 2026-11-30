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
