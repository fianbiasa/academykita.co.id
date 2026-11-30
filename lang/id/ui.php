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
