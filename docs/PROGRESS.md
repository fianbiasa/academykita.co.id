# PROGRESS — academykita.co.id

|                         |                                  |
| ----------------------- | -------------------------------- |
| **Versi**               | 1.0                              |
| **Terakhir diperbarui** | 30 November 2026                 |
| **Fase aktif**          | Selesai — F0 sampai F6 (212/214) |

¹ F3 selesai dengan satu butir parsial: penyimpanan posisi tonton hanya berlaku untuk video yang diputar sendiri. YouTube dan Vimeo menyimpan posisinya di dalam iframe masing-masing, dan membacanya menuntut pustaka JavaScript mereka — skrip pihak ketiga tambahan yang belum disetujui untuk dipasang.

² F4 selesai 22/22, tetapi dua butirnya berdiri di atas keputusan yang belum diambil KITA. **Format nomor sertifikat** masih memakai pola sementara `KITA/{KODE_SKEMA}/{TAHUN}/{URUT}`; formatnya sengaja disimpan sebagai pengaturan, bukan ditulis di kode, sehingga pola resmi dari LSP mitra cukup dimasukkan lewat halaman pengaturan tanpa deploy (hambatan #4). **Templat PDF** rapi tetapi netral — logo resolusi tinggi, tanda tangan, dan tata letak resmi belum ada (hambatan #6). Keduanya berfungsi penuh hari ini; yang kurang adalah materinya, bukan kodenya.

³ Aplikasi kini berjalan pada **Asia/Jakarta**, bukan UTC lagi. Jam yang diketik staf dan jam yang lahir dari `now()` berada pada zona yang sama, sehingga tidak ada lagi konversi di mana pun — `Platform\Support\LocalTime` yang sempat memisahkan keduanya sudah dihapus. Cap waktu yang terlanjur tersimpan sebagai UTC digeser satu kali oleh migrasi `2026_01_01_002000_shift_stored_timestamps_to_jakarta`; kolom jam dinding sengaja tidak ikut digeser. Dipagari `Platform\Tests\Feature\JamWibTest` dan `Event\Tests\Feature\EventTicketTest`.

**Legenda:** `[ ]` belum · `[~]` sedang dikerjakan · `[x]` selesai · `[!]` terblokir

> Perbarui dokumen ini setiap kali sebuah tugas berpindah status. Tanggal "terakhir diperbarui" di atas ikut diubah.

---

## Ringkasan Fase

| Fase   | Nama                     | Keluaran                                                                     | Status        | Progres       |
| ------ | ------------------------ | ---------------------------------------------------------------------------- | ------------- | ------------- |
| **F0** | Fondasi                  | Kerangka modul, peran, layout, pengaturan, seeder data perusahaan & 17 skema | **Selesai**   | 26 / 27       |
| **F1** | Web Publik               | Landing, katalog, jadwal, blog, kontak, inquiry korporat, admin dasar        | **Selesai**   | 45 / 45       |
| **F2** | Pendaftaran & Pembayaran | Enrollment, berkas, pembayaran manual, invoice & notifikasi kirim.id         | **Selesai**   | 46 / 46       |
| **F3** | LMS                      | Course, modul, pelajaran, progres, kuis, presensi                            | **Selesai** ¹ | 32 / 33       |
| **F4** | Sertifikat & Asesmen     | Asesmen, penerbitan sertifikat, verifikasi publik                            | **Selesai** ² | 22 / 22       |
| **F5** | Event & Seminar          | Event, pendaftaran, tiket QR, check-in                                       | **Selesai**   | 12 / 12       |
| **F6** | Laporan & Penyempurnaan  | Dashboard eksekutif, laporan, audit log, dwibahasa                           | **Selesai** ⁴ | 14 / 14       |
|        |                          |                                                                              | **Total**     | **212 / 214** |

⁴ **Dwibahasa ID/EN: yang tercakup dan yang sengaja tidak.** Yang dwibahasa adalah seluruh permukaan yang dilihat tamu — 24 halaman publik, 7 halaman autentikasi, kerangka menu dan kaki halaman, label dua belas enum publik, judul dan meta deskripsi untuk mesin pencari, serta pemformatan tanggal dan angka. Tiga hal sengaja tidak ikut:

1. **Area kerja (admin, mentor, peserta) tetap berbahasa Indonesia.** Stafnya berbahasa Indonesia, dan memindahkan 69 halaman lagi ke kamus hanya menambah berkas tanpa ada yang membacanya. Mekanismenya sudah ada bila suatu saat dibutuhkan.
2. **Isi panjang tetap berbahasa Indonesia** — uraian skema, prasyarat, capaian pembelajaran, artikel blog, deskripsi acara. Isinya mengacu pada regulasi Kemnaker dan skema BNSP yang memang hanya terbit dalam bahasa Indonesia; menerjemahkannya setengah-setengah lebih menyesatkan daripada membiarkannya utuh. Nama dan ringkasan skema tetap dwibahasa lewat kolom `name_en` dan `summary_en`.
3. **Email operasional tetap berbahasa Indonesia.** Peserta yang memilih bahasa Inggris akan menerimanya dengan beberapa label enum berbahasa Inggris di dalamnya, karena email disusun di dalam permintaan yang sama. Templatnya memang belum dwibahasa; memperbaikinya menuntut seluruh templat ikut diterjemahkan. **PDF sertifikat tidak mengalami ini** — render-nya dipaku ke bahasa Indonesia, karena jenis dan status yang tercetak di lembarannya harus sama dengan yang tercatat saat diterbitkan.

Pilihan bahasa disimpan di **sesi**, bukan di ruas URL. Akibatnya versi Inggris tidak dapat diindeks mesin pencari — satu alamat hanya punya satu versi di mata Google. Itu disengaja: URL berbahasa Indonesia adalah keputusan SEO lokal sejak F1, dan menduakan setiap alamat demi pembaca berbahasa Inggris akan merugikan pembaca yang justru menjadi mayoritas. Versi Inggris ditujukan untuk manusia — klien korporat dan peserta asing — bukan untuk mesin pencari.

---

## Status Awal Proyek

Sudah tersedia dari Laravel React Starter Kit:

- [x] Laravel 13.44.1 + PHP 8.4.28
- [x] Inertia v3 + React 19 + TypeScript
- [x] Tailwind CSS 4 + komponen UI Radix
- [x] Fortify: login, registrasi, verifikasi email, reset kata sandi, 2FA, passkey
- [x] Wayfinder (route bertipe)
- [x] Layout dashboard + layout auth + halaman pengaturan
- [x] Mode gelap — **dicabut di F6** atas keputusan pemilik proyek; lihat FITUR.md §F4
- [x] Pint, Larastan, PHPUnit terkonfigurasi
- [x] Model `User` (belum punya kolom peran)

Sudah dikerjakan dalam sesi perencanaan:

- [x] Path aset diubah dari `build/assets/*` menjadi `{APP_URL}/assets/*` — `vite.config.ts`, `AppServiceProvider`, `.gitignore`. Terverifikasi lewat build sungguhan.
- [x] Spike verifikasi modular monolith: autoload `App\Modules\*`, pendaftaran route lewat ServiceProvider modul, dan kompatibilitas Wayfinder. Ketiganya berjalan. Spike sudah dibersihkan.

- [x] Repo git diinisialisasi, identitas `fianbiasa <fianbiasa@gmail.com>` diset tingkat repo, remote `github.com/fianbiasa/academykita.co.id` (privat) terpasang
- [x] Atribusi Jowtech: header hak cipta di 35 berkas via Pint, metadata `composer.json`/`package.json`, `public/humans.txt`, `<meta name="author">`
- [x] Berkas Laravel berlisensi MIT (`config/`, `bootstrap/`, `public/index.php`, migrasi bawaan) dikecualikan dari header — relisensi proprietary atas kode MIT tidak sah
- [x] 42 tes bawaan tetap lolos setelah seluruh perubahan

Belum ada: kerangka modul, model domain, migrasi domain, halaman publik, logika bisnis.

---

## F0 — Fondasi

**Tujuan:** kerangka modul, peran, tata letak, dan data acuan siap dipakai fase berikutnya.

### Kerangka Modular Monolith

- [x] Buat 10 direktori modul di `app/Modules/` (Shared, Catalog, Scheduling, Enrollment, Billing, Learning, Certification, Corporate, Content, Platform)
- [x] `ModuleServiceProvider` yang memuat seluruh ServiceProvider modul
- [x] ServiceProvider per modul: `loadMigrationsFrom()`, pemuatan route, pendaftaran policy, binding contract
- [x] `phpunit.xml` mendaftarkan `app/Modules/*/Tests` sebagai suite
- [x] `routes/web.php` diringkas jadi pemuat + route beranda
- [x] **Architecture test:** batas ketergantungan antar modul ditegakkan
- [x] **Architecture test:** modul lain hanya menyentuh `Contracts/`, bukan `Models/` tetangga
- [x] Dokumentasikan konvensi `php artisan make:* --path=...` di README modul
- [ ] Pertimbangkan perintah `make:module-model` dkk. bila gesekan generator terasa mengganggu

### Peran & Otorisasi

- [x] Enum `UserRole` (owner, staff, mentor, participant)
- [x] Migrasi: tambah `role`, `phone`, `job_title`, `avatar_path`, `is_active`, `last_login_at`, `deleted_at` ke `users`
- [x] Middleware `EnsureUserHasRole` + alias `role`
- [x] Helper peran di model `User` (`isOwner()`, `isStaff()`, `isMentor()`, `isParticipant()`)
- [x] Pengalihan dashboard berdasarkan peran setelah login
- [x] Tes: setiap peran hanya bisa masuk areanya sendiri

### Profil Peran

- [x] Migrasi + model `ParticipantProfile`
- [x] Migrasi + model `MentorProfile`
- [x] Factory untuk keduanya

### Pengaturan Sistem

- [x] Migrasi + model `Setting` dengan cache
- [x] Helper `setting('key', $default)`
- [x] Halaman pengaturan admin (khusus Owner)
- [x] `SettingSeeder` berisi data perusahaan dari company profile (SK AHU, NIB, NPWP, alamat, kontak, rekening BRI)

### Data Acuan

- [x] Migrasi + model + seeder `TrainingField` (3 bidang unggulan)
- [x] Migrasi + model + seeder `TrainingScheme` (17 skema)
- [x] `UserSeeder` — akun untuk 7 personil KITA sesuai company profile

### Tata Letak & Desain

- [x] Token warna KITA di `resources/css/app.css` (`@theme`)
- [x] `public-layout.tsx` — header navigasi + footer dengan data legalitas

---

## F1 — Web Publik

**Tujuan:** website siap dipakai menjaring calon peserta, plus admin minimal untuk mengelola isinya.

### Halaman Publik

- [x] Beranda — hero, statistik, bidang, skema unggulan, jadwal terdekat, keunggulan, nilai KITA, testimoni, mitra, artikel
- [x] Tentang Kami — profil, visi misi, nilai, personil, tabel legalitas
- [x] Katalog skema + filter + pencarian + pengurutan
- [x] Detail skema (lengkap sesuai FITUR §A4)
- [x] Jadwal pelatihan (daftar + kalender)
- [x] Detail batch
- [x] Daftar mentor + detail mentor
- [x] Mitra & kerja sama
- [x] Pelatihan perusahaan + form inquiry
- [x] Kontak + peta + tombol WhatsApp
- [x] FAQ
- [x] Halaman statis (kebijakan privasi, syarat & ketentuan)

### Blog

- [x] Migrasi + model `PostCategory`, `Post`, `Tag`, `post_tag`
- [x] Daftar artikel + filter kategori/tag + pencarian
- [x] Detail artikel + artikel terkait + penghitung kunjungan
- [x] RSS feed

### Model & Migrasi Pendukung

- [x] `SchemeUnit`
- [x] `Batch` + `BatchSession` + `batch_mentors`
- [x] `Company` + `CorporateInquiry`
- [x] `Testimonial`
- [x] `Partner`
- [x] `Faq`
- [x] `Page`
- [x] `ContactMessage`
- [x] Factory + seeder konten demo untuk lingkungan lokal

### Admin Dasar

- [x] Dashboard operasional Staff
- [x] CRUD bidang pelatihan
- [x] CRUD skema pelatihan (termasuk unit kompetensi, unggah thumbnail & brosur)
- [x] CRUD batch + penyusun sesi + penugasan mentor
- [x] CRUD artikel blog + kategori + tag
- [x] CRUD testimoni, mitra, FAQ, halaman statis
- [x] Pipeline permintaan korporat
- [x] Kotak masuk pesan kontak
- [x] Manajemen pengguna (khusus Owner)

### SEO & Performa

- [x] Meta tag dinamis per halaman, **dirender server** — 14 halaman publik, masing-masing judul, deskripsi, dan canonical sendiri
- [x] Open Graph + Twitter Card, juga dari server, agar pratinjau tautan muncul di WhatsApp dan media sosial yang tidak menjalankan JavaScript
- [x] `sitemap.xml` dinamis + `robots.txt`
- [x] Structured data: `EducationalOrganization`, `Course`, `Article`, `Person`, `FAQPage`, `BreadcrumbList`
- [x] Cache katalog + invalidasi saat data berubah
- [x] Optimasi gambar & lazy loading (unggahan + komponen MediaImage)

### Pengujian

- [x] Tes feature halaman publik (status 200, props benar)
- [x] Tes: skema `is_published = false` tidak muncul publik
- [x] Tes: batch privat (`company_id` terisi) tidak muncul di jadwal publik
- [x] Tes CRUD admin + otorisasi peran
- [x] Tes rate limit form kontak & inquiry

---

## F2 — Pendaftaran & Pembayaran

**Tujuan:** peserta bisa mendaftar, mengunggah berkas, dan membayar tanpa campur tangan manual.

### Pendaftaran

- [x] Enum `EnrollmentStatus`, `EnrollmentSource`, `DocumentType`, `ReviewStatus`
- [x] Migrasi + model `Enrollment`
- [x] Migrasi + model `EnrollmentDocument`
- [x] Action `CreateEnrollment` dengan penguncian kuota dalam transaksi
- [x] Alur pendaftaran 5 langkah di sisi peserta
- [x] Penomoran pendaftaran otomatis (`REG-YYYY-NNNNNN`)
- [x] Validasi persyaratan skema terhadap berkas yang diunggah
- [x] Policy: peserta hanya bisa mengakses pendaftaran miliknya

### Penanganan Berkas

- [x] Konfigurasi disk `private`
- [x] `PrivateFileService` + controller penyaji berkas dengan URL bertanda tangan
- [x] `EnrollmentDocumentPolicy`
- [x] Unggah dengan validasi MIME sebenarnya + nama diacak
- [x] Antrean verifikasi berkas untuk Staff (setujui/tolak + alasan)

### Pembayaran

- [x] Enum `PaymentProvider`, `PaymentStatus`, `CallbackStatus`
- [x] Migrasi + model `Payment`, `PaymentProof`, `PaymentCallback`
- [x] Interface `PaymentGateway` + `PaymentGatewayManager`
- [x] `ManualTransferGateway` — instruksi transfer BRI + unggah bukti
- [x] Diputuskan tanpa dependensi: `duitkupg/duitku-php` tidak punya versi rilis bertag dan mematikan verifikasi sertifikat TLS, jadi kliennya ditulis sendiri di atas HTTP client Laravel
- [x] `DuitkuGateway` — createInvoice (tanda tangan SHA-256 di header) dan transactionStatus; invoice tidak diterbitkan ulang saat halaman tagihan dimuat lagi
- [x] Controller callback Duitku + verifikasi signature MD5 dengan `hash_equals`; kode merchant asing ditolak
- [x] Idempotensi callback lewat `payment_callbacks` — baris tagihan dikunci, callback yang sudah lunas dicatat sebagai duplikat
- [x] Pencocokan nominal terhadap `total_amount` (`Payment::amountMatches`, dipakai di antrean verifikasi staf)
- [x] Job `SyncPaymentStatus` untuk rekonsiliasi pembayaran yang callback-nya gagal (tiap 15 menit, hanya menaikkan status menjadi lunas)
- [x] Halaman verifikasi pembayaran untuk Staff
- [x] Penomoran invoice otomatis (`INV-YYYY-NNNNNN`)
- [x] Invoice resmi kirim.id terbit otomatis saat tagihan dibuat, ditandai lunas saat staf memverifikasi, tautan PDF tampil di halaman peserta
- [x] Kedaluwarsa pembayaran otomatis (job terjadwal tiap jam; tagihan yang menunggu verifikasi dikecualikan)

### Dashboard Peserta

- [x] Dashboard peserta (ringkasan tugas & jadwal)
- [x] Halaman "Pelatihan Saya"
- [x] Halaman "Berkas Saya"
- [x] Halaman "Pembayaran & Invoice"

### Admin

- [x] Daftar & detail pendaftaran dengan filter
- [x] Pendaftaran manual oleh staff (akun peserta dibuatkan otomatis; boleh melebihi kuota dan setelah pendaftaran ditutup)
- [x] Impor peserta massal via CSV (pemisah titik koma dan BOM dari Excel diterima; baris gagal dilaporkan tanpa membatalkan yang lain)
- [x] Manajemen perusahaan (CRUD, pencarian, penghapusan ditolak bila masih menaungi pendaftaran)
- [x] Ekspor daftar peserta per batch (CSV); daftar hadir menyusul di F3

### Notifikasi

- [x] Notifikasi pendaftaran dibuat, berkas ditinjau, pembayaran diterima
- [x] Pelacakan status pengiriman email lewat webhook kirim.id; pantulan dan laporan spam muncul sebagai peringatan di detail pendaftaran
- [x] Pengingat batas pembayaran (H-1) & jadwal batch (H-3), masing-masing sekali per tagihan/pendaftaran
- [x] Pelacakan konversi kirim.id: Owner cukup menempel kode `kt_…` di halaman integrasi; pelunasan dilaporkan dari peramban dan dari server dengan nomor invoice sebagai penanda pesanan

### Pengujian

- [x] **Tes konkurensi:** kursi terakhir hanya direbut satu pendaftar. SQLite mengabaikan `lockForUpdate`, sehingga penguncian barisnya dijaga ConcurrencyGuardTest pada sumbernya
- [x] **Tes idempotensi:** callback ganda → pendaftaran hanya berubah sekali (diuji-mutasi: menghapus penjagaannya membuat tesnya gagal)
- [x] **Tes keamanan:** bukti transfer dengan nominal tidak cocok ditandai staf
- [x] **Tes keamanan:** peserta A tidak bisa membuka berkas peserta B (403)
- [x] **Tes keamanan:** URL berkas tanpa tanda tangan, kedaluwarsa, atau diakses tamu ditolak
- [x] Tes transisi status pendaftaran yang tidak sah ditolak

---

## F3 — LMS / Kelas Online

### Struktur Kelas

- [x] Enum `CourseAccessType`, `CourseLevel`, `LessonType`, `VideoProvider`, `LessonProgressStatus`, `QuizType`, `QuestionType`
- [x] Migrasi + model `Course`, `CourseModule`, `Lesson` beserta factory-nya
- [x] Migrasi + model `CourseEnrollment`, `LessonProgress`
- [x] Admin: penyusun course dengan urutan seret-dan-lepas (HTML5 bawaan peramban, berpendamping tombol naik/turun — tanpa dependensi baru)
- [x] Penautan course ke skema pelatihan (CRUD kelas di admin; kelas boleh berdiri sendiri tanpa skema)
- [x] Pemberian akses otomatis saat pendaftaran diverifikasi (lewat antrean; aman diulang, progres yang berjalan tidak tergeser)

### Pengalaman Belajar

- [x] Katalog kelas online publik + pelajaran pratinjau (ikut sitemap dan structured data `Course`)
- [x] Pemutar pelajaran (video tersemat, teks, PDF, tautan, sesi langsung)
- [x] Pelacakan progres per pelajaran dan persentase kelas
- [~] Penyimpanan posisi tonton — berlaku untuk video yang diputar sendiri; YouTube dan Vimeo menyimpan posisinya di dalam iframe masing-masing dan menuntut pustaka JavaScript mereka, skrip pihak ketiga yang belum dipasang
- [x] Mode berurutan (pelajaran terkunci)
- [x] Action `RecalculateCourseProgress` (baris akses dikunci; sekali selesai tetap selesai meski materi bertambah)
- [x] Catatan pribadi per pelajaran (satu lembar per pelajaran, hanya terlihat pemiliknya)

### Kuis

- [x] Migrasi + model `Quiz`, `Question`, `QuestionOption`, `QuizAttempt`, `QuizAnswer`
- [x] Penyusun kuis untuk mentor (termasuk soal bergambar); kewenangannya ditelusuri kuis → kelas → skema → batch yang diampu
- [x] Pengerjaan kuis: pewaktu ditegakkan server, pengacakan deterministik per percobaan, batas percobaan
- [x] Penilaian otomatis soal objektif (pilihan jamak dinilai utuh, bukan sebagian)
- [x] Antrean penilaian esai untuk mentor + umpan balik
- [x] Halaman hasil + pembahasan + riwayat percobaan (kunci hanya tampil bila kuisnya mengizinkan)

### Presensi

- [x] Enum `AttendanceStatus` dan `AttendanceMethod`
- [x] Migrasi + model `Attendance` (satu catatan per peserta per sesi)
- [x] Pencatatan presensi oleh mentor (massal per sesi; id dari batch lain ditolak)
- [x] Check-in QR (SVG dari bacon/bacon-qr-code yang sudah terpasang; tautan bertanda tangan, kedaluwarsa di penghujung hari sesi)
- [x] Rekap kehadiran per peserta (izin tidak menurunkan persentase)

### Area Mentor

- [x] Dashboard mentor (sesi sepekan, jumlah batch, kuis menunggu penilaian)
- [x] Halaman "Batch Saya" (hanya batch yang ditugaskan; data pembayaran tidak dikirim)
- [x] Unggah materi per sesi (penyimpanan privat, beserta agenda dan tautan meeting)
- [x] `BatchPolicy` — mentor hanya bisa menyentuh batch tugasnya

### Pengujian

- [x] **Tes keamanan:** mentor tidak bisa membuka batch yang bukan tugasnya (403)
- [x] **Tes keamanan:** peserta tidak bisa mengakses course yang tidak diikutinya
- [x] Tes: batas percobaan kuis ditegakkan
- [x] Tes: perhitungan nilai & kelulusan benar
- [x] Tes: progres course terhitung akurat

---

## F4 — Sertifikat & Asesmen

### Asesmen

- [x] Enum `AssessmentResult`, `AssessmentMethod`, `AssessmentType`, `CertificateType`, `CertificateStatus`, `CertificateIssuer`
- [x] Migrasi + model `Assessment` beserta factory
- [x] Form pengisian asesmen untuk asesor
- [x] Policy: hanya mentor dengan `is_assessor = true`, **dan** ditugaskan pada batch peserta itu

### Sertifikat

- [x] Enum `CertificateType`, `CertificateStatus`
- [x] Migrasi + model `Certificate` — nama pemegang dan nama skema disalin saat terbit, bukan dirujuk; indeks unik `(enrollment_id, type)` menjadi penjaga sebenarnya atas penerbitan ganda
- [x] `CertificateNumberGenerator` dengan format yang dapat dikonfigurasi — urutan dibaca dari nomor tertinggi tahun berjalan, bukan dari jumlah baris, karena sertifikat yang dicabut tetap memakai nomornya ²
- [x] Pustaka PDF: `barryvdh/laravel-dompdf` 3.1 — disetujui pemilik proyek
- [x] Templat PDF sertifikat + QR verifikasi — QR digambar sebagai PNG, bukan SVG: dukungan SVG dompdf hanya sebagian, dan QR yang tergambar setengah tetap terlihat seperti QR ²
- [x] Job `GenerateCertificatePdf`
- [x] Penentuan kelayakan terbit (lulus asesmen + kehadiran + kelas online) — fakta dikumpulkan di composition root, aturannya tinggal di `CertificateEligibility`
- [x] Penerbitan satuan & massal per batch — kelayakan dihitung ulang di server saat menyimpan, bukan dipercaya dari formulir
- [x] Pencabutan sertifikat (khusus Owner) + alasan
- [x] Penandaan kadaluarsa otomatis (job terjadwal) — `MarkExpiredCertificates`, harian 01:00
- [x] Halaman "Sertifikat Saya" untuk peserta

### Verifikasi Publik

- [x] Halaman verifikasi + form pencarian nomor — halaman hasilnya ditandai `noindex`: isinya memuat nama pemegang, dan terindeks mesin pencari, nama setiap alumni beserta pelatihan yang diikutinya menjadi dapat dicari siapa pun
- [x] Verifikasi lewat token QR — token acak 32 karakter, bukan id berurutan, agar korpus sertifikat tidak dapat ditelusuri satu per satu
- [x] Rate limit pencarian (10/menit)

### Pengujian

- [x] **Tes keamanan:** Staff tidak bisa mencabut sertifikat (403)
- [x] Tes: sertifikat dicabut tampil sebagai tidak berlaku di halaman publik
- [x] Tes: nomor sertifikat unik dan berurutan
- [x] Tes: data pemegang tersalin dan tidak ikut berubah saat profil user diedit

---

## F5 — Event & Seminar

Dikerjakan sebagai **modul tersendiri** (`app/Modules/Event/`), bukan di dalam `Content` seperti rancangan awal — alasannya di ARSITEKTUR.md §3.

- [x] Enum `EventType`, `EventStatus`, `EventRegistrationStatus`
- [x] Migrasi + model `Event`, `EventRegistration` — indeks unik `(event_id, email)` menjadi penjaga sebenarnya atas pendaftaran ganda
- [x] Halaman publik daftar event + detail + arsip
- [x] Form pendaftaran event (tamu & pengguna terdaftar) — tamu tidak dipaksa membuat akun untuk acara gratis
- [x] Event berbayar lewat `Payment` polimorfik — lewat `Billing\Contracts\PaymentCreator`; Billing tetap tidak tahu apa pun soal event
- [x] Penerbitan e-tiket + kode QR — QR memuat URL presensi, sehingga petugas cukup memindainya dengan kamera ponsel
- [x] Check-in QR di lokasi — terbuka untuk mentor juga, merekalah yang menjaga meja registrasi
- [x] Admin CRUD event
- [x] Manajemen pendaftar + ekspor CSV daftar hadir
- [x] Pengumuman massal ke pendaftar — yang sudah membatalkan tidak ikut dikirimi
- [x] Structured data schema.org `Event` ³
- [x] Tes: kuota event tidak bisa kelebihan, email tidak bisa daftar dua kali

---

## F6 — Laporan & Penyempurnaan

### Laporan

- [x] Dashboard eksekutif Owner (pendapatan, konversi, keterisian batch)
- [x] Laporan keuangan per periode/skema/batch/metode
- [x] Daftar piutang & riwayat refund
- [x] Laporan operasional (kelulusan, kehadiran, beban mengajar mentor) — beban mentor dihitung dari sisi Scheduling, bukan Enrollment, agar grafik modulnya tidak melingkar
- [x] Ekspor Excel/CSV seluruh laporan

### Audit & Keamanan

- [x] Migrasi + model `ActivityLog`
- [x] Pencatatan otomatis tindakan sensitif — kegagalan pencatatan ditangkap dan dicatat sebagai peringatan; tindakan yang diaudit tidak boleh ikut gagal hanya karena jejaknya gagal ditulis
- [x] Halaman audit log dengan filter
- [x] 2FA & passkey untuk Owner & Staff — **opsional, bukan wajib.** Pemaksaannya sempat dipasang lalu dicabut atas keputusan pemilik proyek (30 Nov 2026); fiturnya tetap tersedia di `/settings/security`. Dijaga `Shared\Tests\Feature\DuaFaktorOpsionalTest` agar pemaksaannya tidak terpasang kembali tanpa sengaja
- [x] Enkripsi `participant_profiles.nik` saat disimpan

### Penyempurnaan

- [x] Pencarian global (publik + admin) — kata kunci di-escape sebelum masuk LIKE, sehingga `%` yang diketik pengunjung tidak menyapu seluruh tabel
- [x] Dwibahasa ID/EN penuh ⁴
- [x] Audit aksesibilitas WCAG 2.1 AA — Lighthouse beranda 92 → 100, nol kegagalan
- [x] Audit performa (target LCP < 2,5 detik) — muatan JS beranda 219 KB → 179 KB terkompresi

---

## Hal yang Memblokir

| #   | Butir                                                                                                                                                                                                                                     | Menunggu                         | Memblokir                               |
| --- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | -------------------------------- | --------------------------------------- |
| 17  | Kunci API kirim.id dan kode situs notifikasi — domain pengirim kini dipilih dari daftar akun, tidak diketik manual                                                                                                                        | Akun kirim.id milik KITA         | Email & notifikasi benar-benar terkirim |
| 18  | Domain pengirim email perlu diverifikasi di kirim.id (status `active`)                                                                                                                                                                    | Pengaturan DNS academykita.co.id | Email keluar                            |
| 19  | Kode pelacakan konversi `kt_…` — fitur Pelacakan Konversi perlu diaktifkan dulu di panel kirim.id                                                                                                                                         | Akun kirim.id milik KITA         | Laporan konversi kampanye               |
| 3   | Kredensial sandbox Duitku — kodenya sudah lengkap dan teruji dengan `Http::fake`, tetapi rumusnya belum pernah diadu dengan server Duitku yang sebenarnya                                                                                 | Pendaftaran merchant             | Sebelum pembayaran online dinyalakan    |
| 4   | Format resmi nomor sertifikat — **tidak lagi menahan pekerjaan**: formatnya disimpan sebagai pengaturan, pola resminya cukup dimasukkan lewat halaman pengaturan tanpa deploy. Pola sementara saat ini `KITA/{KODE_SKEMA}/{TAHUN}/{URUT}` | Konfirmasi dari LSP mitra        | Sebelum sertifikat pertama dicetak      |
| 5   | Keputusan hosting produksi                                                                                                                                                                                                                | Keputusan pemilik proyek         | Sebelum rilis                           |
| 6   | Aset merek (logo resolusi tinggi, foto fasilitas, foto personil, tanda tangan untuk sertifikat)                                                                                                                                           | Materi dari KITA                 | F1 — konten halaman · F4 — templat PDF  |
| 7   | Harga resmi per skema                                                                                                                                                                                                                     | Data dari KITA                   | F1 — katalog                            |
| 8   | Isi lengkap deskripsi & silabus 17 skema                                                                                                                                                                                                  | Materi dari KITA                 | F1 — detail skema                       |
| 11  | Footer kredit "Dikembangkan oleh Jowtech" + backlink belum disepakati dengan KITA                                                                                                                                                         | Persetujuan klien                | F1 — `public-layout.tsx`                |
| 13  | Email 7 personil memakai pola sementara `{nama}@academykita.co.id`                                                                                                                                                                        | Konfirmasi alamat asli dari KITA | Sebelum dipakai di produksi             |
| 14  | Deskripsi, silabus, durasi, dan harga 17 skema belum terisi — seeder sengaja mengosongkannya                                                                                                                                              | Materi dari KITA                 | F1 — detail skema                       |
| 15  | Halaman detail skema menampilkan keadaan kosong sampai materi §14 masuk                                                                                                                                                                   | Materi dari KITA                 | Sebelum rilis                           |
| 16  | Gambar sampul skema, artikel, dan logo mitra belum ada — mekanisme unggahnya sudah siap                                                                                                                                                   | Aset dari KITA                   | Sebelum rilis                           |

---

## Catatan Perubahan

| Tanggal    | Perubahan                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                       |
| ---------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| 2026-11-30 | **Hambatan #12 ditutup — email dibebaskan saat akun dihapus.** Baris yang di-soft delete tetap menempati indeks unik `users.email`, sehingga peserta yang menghapus akunnya tidak pernah bisa mendaftar lagi dengan alamat yang sama; pendaftarannya ditolak oleh baris yang bahkan tidak terlihat lagi olehnya. Emailnya kini diganti `dihapus-{id}-{acak}@dihapus.invalid` — domain `.invalid` dicadangkan RFC 2606 dan tidak akan pernah teresolusi, jadi tidak ada kemungkinan surat nyasar. Alamat aslinya **tidak disimpan di mana pun**: anonimisasi yang dapat dibalik bukan anonimisasi. Dipasang sebagai peristiwa model `deleting`, bukan di controller — hari ini hanya ada satu jalan penghapusan, dan begitu penghapusan dari panel admin ditambahkan, jalan itu ikut terlindungi tanpa ada yang perlu mengingatnya.                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                              |
| 2026-11-30 | **2FA tidak lagi diwajibkan — keputusan pemilik proyek.** `RequireTwoFactorForStaff` dicabut beserta pendaftarannya di `bootstrap/app.php`, dan `UserFactory::role()` tidak lagi memasang 2FA otomatis untuk Owner dan Staf. Fiturnya **tetap tersedia** di `/settings/security` bersama passkey; yang hilang hanya paksaannya. `WajibDuaFaktorTest` digantikan `DuaFaktorOpsionalTest`, bukan sekadar dihapus: tanpa penggantinya tidak ada apa pun yang menahan pemaksaan itu terpasang kembali tanpa sengaja, dan akibatnya baru terasa di produksi ketika staf yang belum memasang autentikator tiba-tiba terkunci di luar pekerjaannya. Konsekuensi yang diterima: satu kata sandi Owner yang bocor kini cukup untuk melunasi tagihan, mencabut sertifikat, dan membaca berkas identitas peserta.                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                          |
| 2026-11-30 | **F6 selesai (14/14) — proyek 212/214.** Dwibahasa ID/EN dibangun tanpa paket i18n baru: berkas `lang/{id,en}/ui.php` menjadi satu-satunya sumber teks, dikirim ke peramban sebagai **once prop** Inertia v3 sehingga kamus utuh tidak menempel di setiap respons. Kunci Inggris yang belum ada jatuh ke kalimat Indonesianya — tanpa itu, setiap teks baru merusak versi Inggrisnya sampai seseorang ingat menerjemahkannya. Empat hal ketahuan saat mengerjakannya: (1) `url()->previous()` jatuh ke header Referer, sehingga pengalih bahasa adalah **pengalih terbuka** sampai hostnya diperiksa; (2) `config/app.php` memberi `'en'` sebagai bawaan `APP_LOCALE`, sehingga `.env` produksi yang kehilangan baris itu menyajikan seluruh situs dalam bahasa Inggris diam-diam; (3) **halaman autentikasi tidak pernah diterjemahkan sama sekali** — login, daftar, dan lima lainnya masih persis bawaan starter kit, dan halaman masuk masih memasang **lambang Laravel**; (4) `CertificatePdfRenderer` dipanggil langsung oleh controller saat peserta menekan unduh, sehingga begitu label enum mengikuti bahasa aktif, sertifikatnya akan tercetak "Competency Certificate" — render-nya kini dipaku ke bahasa Indonesia. Lihat catatan kaki ⁴ untuk yang sengaja tidak ikut diterjemahkan. 671 tes lolos.                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                               |
| 2026-11-30 | **F5 selesai (12/12) — seminar & event dari halaman publik sampai presensi di lokasi.** Dikerjakan sebagai **modul ke-11 tersendiri**, menyimpang dari rancangan yang menempatkannya di `Content`: hampir seluruh isinya — kuota, pembayaran, tiket, check-in, ekspor, pengumuman — bukan pekerjaan redaksional, dan menaruhnya di `Content` berarti memberi Post, Page, serta Faq izin permanen mengimpor `Billing`, karena penjagaan batas modul berlaku per modul, bukan per kelas. Kuota dijaga baris event terkunci di dalam transaksi, dan pendaftaran ganda dijaga indeks unik `(event_id, email)` — pemeriksaan di action hanya untuk pesannya, karena dua formulir yang berangkat bersamaan sama-sama lolos pemeriksaan itu. Pendaftar yang membatalkan lalu kembali memakai baris yang sama dengan kode tiket baru; tiket lama sudah beredar dan pernah dinyatakan batal, menghidupkannya kembali berarti dua lembar sah untuk satu kursi. Tamu boleh mendaftar acara gratis tanpa akun. QR tiket memuat URL presensi, bukan kode telanjang, sehingga petugas cukup memindainya dengan kamera ponsel; pemindaian kedua tidak menimpa jam kedatangan pertama. Tautan ruang daring tidak pernah sampai ke halaman publik — hanya ke e-tiket pendaftar. **Satu cacat lintas aplikasi ikut ketahuan:** aplikasi berjalan pada UTC sementara seluruh penggunanya di WIB, dan `routes/console.php` sudah terlanjur mengklaim Asia/Jakarta di komentarnya — artinya pengingat "pelatihan Anda besok pagi" menyala pukul 15:00, bukan 08:00. Seluruh pekerjaan terjadwal berjam kini menyebut zonanya sendiri, dan pembedaan antara jam dinding yang diketik staf dengan cap waktu mesin dikumpulkan di `Platform\Support\LocalTime`, dipagari pengujian yang diuji-mutasi. 584 tes lolos (37 baru). Seluruh alur diperiksa di peramban sungguhan: daftar acara, pendaftaran tamu, e-tiket ber-QR, sampai presensi.                                                                                                                                                                                                                                                                           |
| 2026-11-30 | **F4 selesai (22/22) — sertifikat dari penerbitan sampai verifikasi publik.** Kelayakan terbit menyentuh empat modul sekaligus (status pendaftaran, kehadiran, penyelesaian kelas online, hasil asesmen), jadi pengumpulan faktanya ditaruh di composition root sementara aturannya tinggal di `CertificateEligibility` — dapat diuji tanpa basis data. Kelayakan dihitung **ulang di server** saat menyimpan: daftar yang dikirim peramban dapat disunting, dan daftar yang dilihat staf bisa sudah basi sejak halaman dibuka. Nama pemegang dan nama skema disalin saat terbit, bukan dirujuk — sertifikat adalah dokumen hukum dan isinya tidak boleh ikut berubah ketika data induknya disunting. Penjaga sebenarnya atas penerbitan ganda adalah indeks unik `(enrollment_id, type)`; pemeriksaan di action hanya untuk pesannya. QR digambar sendiri dari matriksnya dengan GD menjadi PNG: dompdf mengenal SVG lewat pustaka yang hanya memahami sebagiannya, dan QR yang tergambar setengah tetap terlihat seperti QR — hanya tidak bisa dipindai. Halaman verifikasi terbuka tanpa login (10 permintaan/menit) dan hasilnya `noindex`, karena memuat nama pemegangnya. Sertifikat yang dicabut **tetap ditemukan** dan dinyatakan tidak berlaku beserta alasannya — menyembunyikannya membuat pemeriksa menyimpulkan "nomor palsu", padahal yang benar adalah "pernah terbit, lalu dicabut". Tiga cacat lama ikut ketahuan: (1) `Certificate::issuer()` berbenturan dengan kolom enum `issuer` — Eloquent mendahulukan atribut atas relasi, sehingga relasinya akan diam-diam mengembalikan enum tanpa satu pun galat; (2) `SettingStore::set()` **selalu gagal** untuk kunci yang belum pernah ada karena kolom `type` NOT NULL tidak pernah diisi — selama ini lolos hanya karena seluruh kunci sudah disemai lebih dulu, artinya pengaturan baru apa pun akan 500 saat disimpan; (3) `DemoContentSeeder` berhenti di indeks unik langkah pertama bila dijalankan dua kali. 547 tes lolos (34 baru: 33 di modul Certification, 1 memagari cacat `SettingStore`). Tata letak PDF dan seluruh halaman baru diperiksa di peramban sungguhan. Hambatan #2 (pilihan pustaka PDF) ditutup. |
| 2026-11-29 | **Penyusun isi kelas.** Modul dan pelajaran beserta pengurutannya, tanpa dependensi baru: seret-dan-lepas HTML5 bawaan peramban, berpendamping tombol naik/turun yang juga menutupi layar sentuh — di sana HTML5 drag tidak berlaku. Urutan modul dan pelajaran disimpan satu permintaan, karena memindahkan pelajaran antar modul mengubah induk dan posisinya sekaligus; dipisah dua permintaan, kegagalan di tengah meninggalkan susunan separuh tersimpan. Seluruh id yang dikirim diperiksa kepemilikannya — tanpa itu susunan yang sah secara bentuk dapat menarik modul atau pelajaran milik kelas lain. Slug pelajaran divalidasi unik se-course, bukan se-modul, sesuai alasan di migrasinya.                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                          |
| 2026-11-29 | **CRUD kelas online di admin, dan satu cacat lama yang ikut ketahuan.** Checkbox yang tidak dicentang tidak disertakan peramban dalam pengiriman form, sehingga kuncinya hilang dari `$request->validated()` dan nilai lama bertahan: mematikan "Terbit" pada skema, artikel, atau akun tidak pernah tersimpan, tanpa galat apa pun. `CheckboxField` kini ikut mengirim keadaan tak tercentang lewat kolom tersembunyi, dan seluruh pemakaian `<Checkbox>` mentah di halaman admin dipindahkan ke sana. Dijaga `FormBooleanGuardTest` pada sumbernya — tes HTTP tidak dapat menangkapnya karena mereka menyusun payload sendiri, bukan payload yang dibuat peramban.                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                            |
| 2026-11-29 | **Pemeriksaan menyeluruh sebelum F4 — empat cacat ditemukan.** (1) `/jadwal?bulan=…` membalas **500 di produksi** selama berminggu-minggu: penyaringnya memakai `strftime`, fungsi yang hanya ada di SQLite, sehingga halamannya 200 di mesin pengembang. (2) Penyusun kelas kehilangan perpindahan urutan ketika dua tombol ditekan beruntun — `setOrder` membaca nilai dari closure render, bukan keadaan sebelumnya. (3) JSON-LD di komponen Seo tidak meloloskan `</script>` pada jalur React; aman di Blade, bocor saat SSR aktif. (4) Dashboard mentor menghitung seluruh kuis yang menunggu penilaian di sistem, bukan hanya kelas yang diampunya. Ditambahkan: SmokeTest yang menelusuri daftar route sendiri, PortableSqlGuardTest, `Model::preventLazyLoading` di luar produksi, serta data contoh LMS dan satu peserta contoh — tanpanya seluruh permukaan F3 tidak dapat dicoba di mesin pengembang. 506 tes lolos.                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                 |
| 2026-11-29 | **F3 selesai (32/33) — kuis dari ujung ke ujung.** Penyusun kuis untuk mentor beserta soal bergambar, pengerjaan dengan pewaktu dan pengacakan, antrean penilaian esai, dan halaman hasil. Kewenangan mentor ditelusuri kuis → kelas → skema → batch yang diampu, karena mentor tidak ditautkan langsung ke kelas online; penelusuran itu menyentuh dua modul sekaligus sehingga tempatnya di composition root. Batas waktu ditegakkan server — pewaktu di peramban dapat dihentikan siapa pun yang membuka alat pengembang. Pengacakan soal deterministik per percobaan, supaya menyegarkan halaman tidak mengubah urutannya. Kunci jawaban tidak pernah dikirim selama pengerjaan. 494 tes lolos.                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                             |
| 2026-11-29 | **Akses kelas dibuka otomatis saat pendaftaran diverifikasi.** Learning mendengarkan `EnrollmentVerified` dan mengantre pembukaannya, bukan mengerjakannya di dalam permintaan verifikasi: status pendaftaran sudah tersimpan sebelum itu, sehingga kegagalan di tengah akan menampilkan galat 500 atas pendaftaran yang sebenarnya sudah terverifikasi — dan percobaan ulangnya ditolak transisi status. Aman dijalankan berulang; diuji-mutasi. Ditambahkan `Enrollment::trainingSchemeId()` agar Learning tidak menelusuri `$enrollment->batch` sendiri — penelusuran itu membuatnya bergantung pada bentuk data Scheduling tanpa terlihat sebagai impor, sehingga lolos dari penjagaan batas modul.                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                         |
| 2026-11-29 | **F3 dimulai — fondasi data LMS.** Tujuh enum, lima tabel (`courses`, `course_modules`, `lessons`, `course_enrollments`, `lesson_progress`), modelnya beserta factory. Peta ketergantungan modul diperluas: `Learning ← Enrollment`, karena akses kelas lahir dari pendaftaran batch dan `course_enrollments.enrollment_id` menyimpan asalnya; arahnya tetap satu sehingga grafiknya tidak melingkar. Slug pelajaran sengaja hanya dijamin unik per modul di basis data — menjamin keunikan per course menuntut salinan `course_id` di `lessons` yang bisa melenceng saat modul dipindahkan, jadi tingkat course ditegakkan validasi. 389 tes lolos.                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                            |
| 2026-11-29 | **SEO dipindahkan ke server — koreksi klaim F1.** Baris SEO di fase ini sebelumnya dicentang padahal tagnya hanya ditulis Inertia dari sisi klien, sehingga HTML yang diterima crawler cuma berisi empat meta tag dan satu judul yang sama di setiap halaman. WhatsApp, Facebook, LinkedIn, dan X tidak menjalankan JavaScript, jadi setiap tautan yang dibagikan tampil polos. Metadata kini dibangun `PageMeta` di server, dirender Blade dengan atribut `data-inertia`, lalu diadopsi komponen `Seo` lewat `head-key` yang cocok — tanpa penggandaan dan tanpa proses Node untuk SSR. Cacat lain yang ikut diperbaiki: hanya 4 dari 14 halaman yang punya metadata, `BreadcrumbList` dicentang padahal tidak pernah ada, dan canonical dibangun dari `window.location.href` sehingga tautan ber-`?utm_source` melestarikan parameter pelacakannya sendiri. 382 tes lolos.                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                    |
| 2026-11-29 | **Snippet notifikasi dorong dipasang otomatis.** Kode situs sebelumnya hanya dipakai memanggil API, padahal kirim.id juga menuntut snippet di setiap halaman. Snippet kini dirender template akar begitu kode situsnya terisi. Berkas `kirim-push-sw.js` sengaja TIDAK dibuatkan — isinya tidak didokumentasikan kirim.id dan wajib diunduh dari dasbor; halaman integrasi melaporkan apakah berkasnya sudah ada di `public/`, karena tanpa itu snippet-nya tidak berguna.                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                      |
| 2026-11-29 | **Domain pengirim dipilih dari daftar, bukan diketik.** Sebelumnya Owner harus mencari sendiri ID numeriknya lewat API — pekerjaan yang bukan porsinya. Daftarnya kini diambil dari `GET /v1/account`, bukan `GET /domains`: keduanya ada, tetapi hanya yang pertama bentuk responsnya didokumentasikan, sehingga yang kedua berarti menebak nama kolom. Diambil sebagai deferred prop agar halaman tetap terbuka seketika meski kirim.id lambat, dengan kolom ID manual sebagai jalan mundur bila daftarnya gagal dimuat. Domain yang belum aktif tetap ditampilkan beserta statusnya — Owner memang perlu memilihnya lebih dulu agar pengiriman jalan begitu verifikasi DNS selesai.                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                          |
| 2026-11-29 | **F2 selesai (46/46) — integrasi Duitku.** Hambatan #1 ditutup dengan menolak dependensinya: `duitkupg/duitku-php` tidak punya versi rilis bertag dan menyetel `CURLOPT_SSL_VERIFYPEER` ke FALSE pada jalur yang membawa kunci API, jadi kliennya ditulis sendiri di atas HTTP client Laravel. Kontraknya diambil dari kode SDK resmi karena docs.duitku.com menolak akses otomatis. Callback diverifikasi dengan `hash_equals` (SDK-nya memakai `==`), kode merchant asing ditolak, nominal dicocokkan, dan pelunasan dijalankan dengan baris tagihan terkunci. `SyncPaymentStatus` menutup callback yang hilang tiap 15 menit dan hanya boleh menaikkan status. 362 tes lolos.                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                |
| 2026-11-29 | **Pelacakan konversi kirim.id.** Kode `kt_…` diisi lewat /admin/integrasi dan aplikasi yang menyusun sendiri tag skripnya, sehingga kolom pengaturan tidak bisa dipakai menyuntikkan skrip lain. Pelunasan dilaporkan dua jalur — peramban (akurat, membawa ID pesan yang diklik) dan server lewat `PaymentSucceeded` (jaring untuk transfer manual yang baru diverifikasi staf berjam-jam kemudian) — dengan nomor invoice sebagai `order_id` agar tidak terhitung dua kali. Dicatat: email aplikasi ini `transactional` dan menurut dokumentasi kirim.id memang tidak dilacak, jadi yang terukur adalah kampanye pemasaran dari panel kirim.id. 348 tes lolos.                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                |
| 2026-11-29 | Dokumen dibuat. Lingkup Fase 1 disetujui: web publik + katalog + pendaftaran + blog. Diputuskan: Peserta sebagai peran ke-4, pembayaran Duitku/QRIS + transfer manual, LMS penuh.                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                               |
| 2026-11-29 | Struktur kode diubah dari layered menjadi **modular monolith pragmatis** (10 modul di `app/Modules/`). ARSITEKTUR.md §3 ditulis ulang. F0 bertambah 9 tugas kerangka modul.                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                     |
| 2026-11-29 | Path aset build diubah menjadi `{APP_URL}/assets/*`. Terverifikasi.                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                             |
| 2026-11-29 | **Integrasi kirim.id.** Email operasional, kontrak invoice, notifikasi dorong, webhook bertanda tangan HMAC, dan halaman pengaturan integrasi khusus Owner. Kunci API dienkripsi dan dikecualikan dari cache. Aplikasi tetap berjalan penuh tanpa kunci. 257 tes lolos.                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                         |
| 2026-11-29 | **F1 selesai (42/42).** Lima sisa dituntaskan: kalender jadwal, CRUD bidang pelatihan, CRUD testimoni/mitra/FAQ/halaman/kategori/tag, halaman detail pengajar, serta unggahan gambar + komponen MediaImage ber-lazy-load. Platform ditetapkan sebagai modul infrastruktur yang boleh diakses semua modul lewat Contracts. 163 tes lolos.                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                        |
| 2026-11-29 | **F1 — 37/42.** 12 halaman publik, blog + RSS, 4 modul data baru (Scheduling, Corporate, Content), admin: dashboard operasional, CRUD skema & batch & artikel, pipeline korporat, kotak masuk, manajemen akun. SEO: sitemap dinamis, robots, Open Graph, structured data. 130 tes lolos. Aturan batas modul diperlunak: Models boleh lintas modul (relasi Eloquent), Actions/Services tetap lewat Contracts.                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                    |
| 2026-11-29 | **F0 selesai (26/27).** Kerangka 10 modul + 4 architecture test, peran & middleware, profil peserta/mentor (NIK terenkripsi), pengaturan sistem + halaman Owner, seeder 3 bidang & 17 skema & 7 personil, token warna KITA, layout publik. Locale ID + terjemahan validasi. 69 tes lolos, PHPStan bersih.                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                       |
| 2026-11-29 | **LICENSE proprietary ditulis** (hambatan #10 selesai). Hak cipta tetap di Jowtech; KITA memperoleh lisensi abadi dan eksklusif, bebas memodifikasi serta menunjuk pengembang lain. Jowtech boleh memakai ulang komponen umum, tetapi tidak data, merek, maupun materi KITA. Komponen MIT dinyatakan tegas tetap tunduk pada lisensinya sendiri.                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                |
| 2026-11-29 | Hambatan #9 (locale) ditutup — `.env.example` sudah `APP_LOCALE=id` dan `APP_FAKER_LOCALE=id_ID` sejak terjemahan validasi dipasang; barisnya tertinggal di daftar hambatan.                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                    |
| 2026-11-29 | Repo git dibuat + atribusi Jowtech dipasang (hak cipta dipegang Jowtech, dilisensikan ke KITA). Berkas Laravel MIT dikecualikan dari header.                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                    |
