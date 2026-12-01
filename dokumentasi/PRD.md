# PRD — Website PT Kompetensi Indonesia Training Academy (KITA)

|                    |                                                 |
| ------------------ | ----------------------------------------------- |
| **Produk**         | academykita.co.id                               |
| **Pemilik produk** | PT Kompetensi Indonesia Training Academy (KITA) |
| **Versi dokumen**  | 1.1                                             |
| **Tanggal**        | 1 Desember 2026                                 |
| **Status**         | Disetujui untuk pembangunan Fase 1              |
| **Lingkungan dev** | Laravel Herd — `http://academykita.test`        |

---

## 1. Ringkasan Eksekutif

KITA adalah lembaga pelatihan profesional sekaligus **Tempat Uji Kompetensi (TUK)** yang berfokus pada bidang **K3 (Keselamatan & Kesehatan Kerja)**. Saat ini seluruh proses — promosi program, pendaftaran peserta, pengumpulan berkas persyaratan sertifikasi, konfirmasi pembayaran, sampai penerbitan sertifikat — dikerjakan manual lewat WhatsApp, email, dan spreadsheet.

Produk ini adalah **platform web terpadu** yang menggabungkan tiga hal:

1. **Etalase publik** — company profile, katalog 17 skema pelatihan, jadwal batch, blog, dan event.
2. **Mesin pendaftaran & pembayaran** — pendaftaran online, upload berkas, pembayaran via Duitku/QRIS maupun transfer manual.
3. **LMS (Learning Management System)** — kelas online dengan modul, video, kuis, pelacakan progres, dan sertifikat.

### Masalah yang diselesaikan

| Masalah saat ini                                                        | Dampak                                                   | Solusi produk                                                             |
| ----------------------------------------------------------------------- | -------------------------------------------------------- | ------------------------------------------------------------------------- |
| Calon peserta tidak tahu jadwal batch terdekat                          | Kehilangan lead, helpdesk kebanjiran pertanyaan berulang | Katalog skema + jadwal batch real-time dengan sisa kuota                  |
| Berkas persyaratan (KTP, ijazah, foto, surat pengalaman) dikirim via WA | Berkas tercecer, sulit diverifikasi, berisiko bocor      | Upload terstruktur per peserta, penyimpanan privat, alur verifikasi staff |
| Konfirmasi transfer manual, dicek satu-satu                             | Lambat, rawan salah, tidak ada jejak audit               | Payment gateway otomatis + jalur manual dengan verifikasi terekam         |
| Tidak ada rekam jejak peserta & sertifikat                              | Sulit melayani permintaan cek keaslian sertifikat        | Database sertifikat + halaman verifikasi publik ber-QR                    |
| Materi pelatihan dibagikan via Google Drive                             | Tidak terukur, tidak ada progres belajar                 | LMS dengan modul, video, kuis, dan progres per peserta                    |
| Permintaan in-house corporate masuk lewat jalur tidak terstruktur       | Follow-up terlewat                                       | Form & pipeline permintaan korporat                                       |

### Metrik keberhasilan

| Metrik                                          | Baseline          | Target 6 bulan setelah rilis          |
| ----------------------------------------------- | ----------------- | ------------------------------------- |
| Pendaftaran masuk lewat website (bukan WA)      | 0%                | ≥ 60%                                 |
| Waktu verifikasi pembayaran                     | 1–24 jam (manual) | < 5 menit (gateway), < 2 jam (manual) |
| Berkas persyaratan lengkap sebelum H-3 batch    | ~50%              | ≥ 90%                                 |
| Permintaan cek sertifikat yang dilayani mandiri | 0%                | ≥ 80%                                 |
| Kunjungan organik bulanan                       | belum terukur     | ≥ 3.000                               |

---

## 2. Profil & Legalitas Perusahaan

Data berikut adalah sumber kebenaran untuk seluruh konten legal di website (footer, halaman Tentang Kami, invoice, dan sertifikat). Sumber: Company Profile KITA.

| Parameter          | Nilai                                                                                                                                       |
| ------------------ | ------------------------------------------------------------------------------------------------------------------------------------------- |
| Nama kelembagaan   | KOMPETENSI INDONESIA TRAINING ACADEMY (KITA)                                                                                                |
| Badan hukum        | PT Kompetensi Indonesia Training Academy                                                                                                    |
| Status operasional | Tempat Uji Pelatihan Sertifikasi & Pengembangan SDM Profesional                                                                             |
| Pengesahan SK AHU  | AHU-A112026.AH.01.30.TAHUN 2026                                                                                                             |
| NIB                | 14082600101990001                                                                                                                           |
| NPWP Perusahaan    | 1000 0000 1074 6132                                                                                                                         |
| Alamat             | Km 6, Jl. Wonosari, Ruko Ketandan Timur No.47, Sorowajan, Banguntapan, Kec. Banguntapan, Kabupaten Bantul, Daerah Istimewa Yogyakarta 55198 |
| Email resmi        | kindoacademy@gmail.com                                                                                                                      |
| Instagram          | @kitasafetyacademy                                                                                                                          |
| Kontak tim         | Dayat (+62 813-9449-099) · Nur (+62 823-3015-6376) · Maulana (+62 831-0085-9409)                                                            |
| Rekening resmi     | Bank Rakyat Indonesia (BRI) — 663201000013569 a.n. PT. Kompetensi Indonesia Training Academy                                                |
| Layanan            | Pelatihan & Uji Kompetensi Perorangan (Public Class) dan Perusahaan (In-House Corporate Training)                                           |

### Visi & Misi

> Kompetensi Indonesia Training Academy (KITA) adalah lembaga pelatihan profesional yang berdedikasi untuk mencetak talenta-talenta unggul di Indonesia. Kami hadir sebagai solusi atas kesenjangan antara dunia pendidikan dan kebutuhan industri nyata. Dengan kurikulum yang adaptif dan berbasis praktik, KITA membantu individu serta organisasi untuk mencapai standar kompetensi tertinggi di bidangnya.

### Nilai Utama (akronim KITA)

| Huruf | Nilai      | Makna                                    |
| ----- | ---------- | ---------------------------------------- |
| **K** | Kompeten   | Mengedepankan kualitas & keahlian tinggi |
| **I** | Inovatif   | Memperbarui metode sesuai teknologi      |
| **T** | Terpercaya | Menjaga integritas proses pembelajaran   |
| **A** | Adaptif    | Menyesuaikan diri dengan pasar kerja     |

### Diferensiasi (dipakai sebagai value proposition di landing page)

- **Kurikulum aplikatif** — 70% berbasis praktik lapangan nyata.
- **Sertifikasi resmi** — pengakuan formal atas kompetensi yang diraih.
- **Mentor berpengalaman** — diajar langsung oleh praktisi.
- **Networking luas** — akses ke komunitas profesional & mitra perusahaan se-Indonesia.

---

## 3. Pengguna & Peran

Terdapat **4 peran** — tiga internal dan satu eksternal.

### 3.1 Owner (Executive Director)

**Diwakili oleh:** Muhammad Rizki Rahmat Hidayat, S.T

Penanggung jawab utama operasional, manajerial, dan koordinasi jejaring LSP serta dinas terkait.

**Kebutuhan:** melihat performa bisnis sekilas (pendapatan, pendaftaran, batch berjalan), menyetujui hal yang bersifat final (penerbitan sertifikat, pembatalan, refund), mengelola akun tim, dan mengatur konfigurasi perusahaan.

**Akses:** penuh ke seluruh sistem, termasuk laporan keuangan, audit log, dan pengaturan.

### 3.2 Staff

**Diwakili oleh:** Kepala Bidang Teknis Pelatihan (Rizki Maulana Barokah), Helpdesk & Layanan Informasi (Ade Nur Rohmad), Teknis Perhubungan/Kemitraan (Ade Surya Anggara Putra), Personalia (Elafara Safitri Widodo), Manajemen Mutu (Reza Apriyanti), Administrasi (Ria Ari Fiyanti).

**Kebutuhan:** menjalankan operasional harian — membuat & menjadwalkan batch, memverifikasi berkas dan pembayaran peserta, menjawab permintaan korporat, menerbitkan sertifikat, menulis artikel blog, mengelola event.

**Akses:** seluruh modul operasional. **Tidak** bisa mengubah pengaturan sistem, mengelola akun pengguna lain, atau melihat laporan keuangan menyeluruh.

> **Catatan:** pada Fase 1 Staff diperlakukan sebagai satu peran tunggal. Jika nanti perlu dipisah per bidang (mis. helpdesk tidak boleh menyentuh keuangan), strukturnya sudah disiapkan lewat tabel `permissions` — lihat ERD §Identity & Access.

### 3.3 Mentor / Coach

Praktisi/instruktur yang mengajar di batch tertentu, termasuk asesor kompetensi.

**Kebutuhan:** melihat batch yang ditugaskan kepadanya, mengunggah materi, mencatat kehadiran peserta, membuat & menilai kuis, dan mengisi hasil asesmen.

**Akses:** dibatasi pada batch/kelas tempat ia ditugaskan. Tidak melihat data pembayaran atau peserta di batch lain.

### 3.4 Peserta (Participant)

Individu yang mendaftar Public Class, atau karyawan yang didaftarkan perusahaan lewat In-House Training.

**Kebutuhan:** menemukan pelatihan yang cocok, mendaftar, mengunggah berkas, membayar, mengikuti kelas online, melihat progres belajar, dan mengunduh sertifikat.

**Akses:** hanya data miliknya sendiri.

### 3.5 Pengunjung (tidak login)

Calon peserta atau perwakilan perusahaan yang sedang mencari informasi. Dapat melihat seluruh konten publik, mengirim permintaan in-house, dan memverifikasi keaslian sertifikat.

---

## 4. Ruang Lingkup Produk

### 4.1 Katalog Pelatihan

Katalog disusun dua tingkat: **Bidang Unggulan** → **Skema Pelatihan**.

**Bidang 1 — K3 (Keselamatan & Kesehatan Kerja)**

- K3 Umum & Migas: Ahli K3 Umum, Operator/Petugas K3, H2S
- K3 Spesialis: K3 Bekerja di Ketinggian, Fire Safety, First Aid (P3K)

**Bidang 2 — K3 Kelistrikan & Pertambangan**

- Teknisi K3 Listrik, Ahli K3 Listrik, Sistem Manajemen K3 (SMK3) Tambang

**Bidang 3 — Alat Berat, Lifting & Scaffolding**

- Alat Berat & Lifting: Operator Excavator, Forklift, Juru Ikat Beban (Rigger)
- Perancah: Operator Scaffolding, Pengawas Scaffolding

**17 skema pelatihan & sertifikasi kompetensi yang berjalan** (khusus berpengalaman):

| No  | Skema (ID)                              | Skema (EN)                    |
| --- | --------------------------------------- | ----------------------------- |
| 1   | Operator K3 Umum                        | General OHS Operator          |
| 2   | Operator K3 Migas                       | Oil & Gas OHS Operator        |
| 3   | Petugas K3 Umum                         | General OHS Officer           |
| 4   | Ahli K3 Umum                            | General OHS Expert            |
| 5   | Petugas H2S                             | H2S Officer                   |
| 6   | Authorized Gas Tester (AGT)             | Authorized Gas Tester         |
| 7   | Teknisi K3 Bekerja di Ketinggian (TKBT) | Work-at-Height OHS Technician |
| 8   | Operator Forklift                       | Forklift Operator             |
| 9   | Operator Excavator                      | Excavator Operator            |
| 10  | Operator Scaffolding                    | Scaffolding Operator          |
| 11  | Pengawas Scaffolding                    | Scaffolding Supervisor        |
| 12  | Juru Ikat Beban                         | Rigger                        |
| 13  | Petugas First Aid (P3K)                 | First Aid Officer             |
| 14  | Petugas Fire Safety (Kebakaran)         | Fire Safety Officer           |
| 15  | SMK3 Tambang                            | Mining OHS Management System  |
| 16  | Teknisi K3 Listrik                      | Electrical OHS Technician     |
| 17  | Ahli K3 Listrik                         | Electrical OHS Expert         |

### 4.2 Alur Utama

**A. Pendaftaran Public Class**

```
Pengunjung → Katalog skema → Detail skema → Pilih batch (lihat sisa kuota)
  → Isi data diri → Kode WhatsApp → Bayar (kanal Duitku pilihan admin,
                                            atau transfer manual berkode unik)
  → Unggah berkas persyaratan  ← diminta SETELAH bayar
  → Staff verifikasi berkas & pembayaran → Status "Terverifikasi"
  → Akses kelas online terbuka → Ikut pelatihan → Asesmen
  → Sertifikat terbit → Peserta unduh
```

Peserta yang sudah punya akun dan datanya sudah terverifikasi langsung melompat dari "Pilih batch" ke "Bayar".

Alur ini **diubah pada 1 Desember 2026**. Yang lama menaruh "Daftar/Login" dan "Upload berkas" sebelum pembayaran — lima halaman terpisah, dengan kata sandi yang harus dibuat dan pindaian ijazah yang harus ada di ponsel saat itu juga. Lihat keputusan produk #7 dan #8.

**B. Permintaan In-House Corporate Training**

```
Pengunjung perusahaan → Form permintaan (skema, jumlah peserta, tanggal diinginkan)
  → Staff terima & follow-up → Kirim penawaran → Deal
  → Staff buat batch privat → Daftarkan peserta massal (impor)
  → Invoice perusahaan → Pelaksanaan → Sertifikat kolektif
```

**C. Kelas Online (LMS)**

```
Peserta terverifikasi → Dashboard → Kelas saya → Modul → Pelajaran (video/teks/PDF)
  → Progres tercatat otomatis → Pre-test / Kuis / Post-test
  → Lulus nilai minimum → Syarat sertifikat terpenuhi
```

**D. Program Afiliasi**

```
Afiliat bagikan tautan ber-kode → Pengunjung masuk lewat tautan (klik dicatat)
  → Mendaftar pelatihan atau acara → Atribusi dikunci
  → Pembayaran lunas → Komisi lahir berstatus "pending"
  → Masa tahan lewat → "matured" → Afiliat minta pencairan
  → Owner setujui & tandai lunas
```

**E. Verifikasi Sertifikat (publik)**

```
Siapa pun → /verifikasi → Masukkan nomor sertifikat atau pindai QR
  → Tampil: nama pemegang, skema, tanggal terbit, masa berlaku, status (aktif/kadaluarsa/dicabut)
```

### 4.3 Di Luar Lingkup (saat ini)

Hal-hal berikut **tidak** dibangun, dan dicatat agar tidak muncul sebagai asumsi diam-diam:

- Aplikasi mobile native (web dibuat responsif, itu cukup).
- Integrasi API langsung ke sistem BNSP/LSP. Rekomendasi sertifikat BNSP tetap lewat proses LSP mitra; sistem hanya mencatat hasilnya.
- Live streaming kelas built-in. Kelas daring memakai tautan Zoom/Google Meet yang disimpan per sesi.
- Proctoring ujian otomatis / deteksi kecurangan.
- Marketplace multi-lembaga. Platform ini milik dan untuk KITA saja.
- Payroll/HRIS internal, akuntansi penuh. Laporan keuangan terbatas pada pendapatan pelatihan.

---

## 5. Persyaratan Non-Fungsional

### 5.1 Keamanan & Privasi Data

Ini bagian paling kritis. Sistem menyimpan **data pribadi sensitif**: NIK, hasil pindai KTP, ijazah, foto, dan surat pengalaman kerja.

| Persyaratan                                               | Implementasi                                                                                                                                        |
| --------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------- |
| Berkas peserta tidak boleh bisa diakses lewat URL tebakan | Simpan di `storage/app/private`, **bukan** `public/`. Sajikan lewat route bertanda tangan (signed URL) yang dilindungi Policy.                      |
| Hanya pemilik berkas + Staff/Owner yang bisa melihat      | `EnrollmentDocumentPolicy` dicek di setiap akses                                                                                                    |
| Jejak audit untuk tindakan sensitif                       | Tabel `activity_logs` mencatat verifikasi berkas, penerbitan & pencabutan sertifikat, perubahan pembayaran                                          |
| Callback pembayaran tidak bisa dipalsukan                 | Verifikasi signature Duitku + idempotensi berdasarkan `merchantOrderId` + log mentah di `payment_callbacks`                                         |
| Kredensial gateway tidak masuk repo                       | Seluruhnya lewat `.env`                                                                                                                             |
| Proteksi akun                                             | Fortify sudah menyediakan 2FA & passkey; **opsional untuk semua peran** atas keputusan pemilik proyek (30 Nov 2026)                                 |
| Kepatuhan                                                 | Mengacu pada UU No. 27/2022 tentang Pelindungan Data Pribadi (PDP): persetujuan eksplisit saat unggah berkas, kebijakan privasi, dan retensi berkas |

### 5.2 Performa

- Halaman publik tampil penuh < 2,5 detik pada koneksi 4G (LCP).
- Daftar katalog & jadwal di-cache; invalidasi saat batch diubah.
- Video pelatihan tidak di-host sendiri pada Fase 1 (pakai YouTube unlisted/Vimeo) untuk menghindari biaya bandwidth.

### 5.3 SEO

Website ini juga kanal akuisisi utama. Wajib: meta title/description per halaman, URL bermakna (`/pelatihan/ahli-k3-umum`), sitemap.xml, robots.txt, Open Graph, dan structured data `Course` + `Event` + `Organization` (schema.org).

### 5.4 Bahasa

Bahasa Indonesia sebagai default. Struktur konten menyediakan kolom `_en` untuk nama & ringkasan skema sejak awal (company profile sudah bilingual), tetapi antarmuka dwibahasa penuh baru diaktifkan di fase lanjut.

### 5.5 Aksesibilitas

Kontras warna memenuhi WCAG 2.1 AA, navigasi keyboard berfungsi, form punya label eksplisit.

---

## 6. Keputusan Produk yang Sudah Ditetapkan

| #   | Keputusan                                                                            | Alasan                                                                                                                                                                                          |
| --- | ------------------------------------------------------------------------------------ | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| 1   | Peserta adalah peran penuh dengan akun login                                         | Dibutuhkan untuk akses LMS, unduh sertifikat, dan riwayat pelatihan                                                                                                                             |
| 2   | Pembayaran: **Duitku/QRIS** sebagai jalur utama, transfer manual BRI tetap tersedia  | Gateway mempercepat verifikasi; manual tetap diperlukan untuk klien korporat yang membayar lewat invoice                                                                                        |
| 3   | LMS penuh (modul, video, kuis, progres, sertifikat)                                  | Online Class adalah produk tersendiri, bukan sekadar tautan Zoom                                                                                                                                |
| 4   | Fase 1 = web publik + katalog + pendaftaran + blog                                   | Mendahulukan yang langsung menghasilkan lead                                                                                                                                                    |
| 5   | Halaman verifikasi sertifikat publik masuk lingkup                                   | Biaya pembangunan kecil, nilai kepercayaan besar bagi lembaga sertifikasi                                                                                                                       |
| 6   | Satu tabel `users` dengan kolom `role`                                               | 4 peran saja, belum butuh sistem izin granular                                                                                                                                                  |
| 7   | **Peserta tidak punya kata sandi** — masuk dengan kode WhatsApp 6 angka              | Peserta membuka akunnya beberapa kali seumur hidup; kata sandi sejarang itu selalu lupa, dan jalur reset lewat email adalah tempat alur pendaftaran paling banyak kehilangan orang (1 Des 2026) |
| 8   | **Berkas persyaratan diminta setelah pembayaran**, bukan sebelum                     | Meminta pindaian KTP dan ijazah di tengah jalan menghentikan orang yang berkasnya tidak ada di ponsel saat itu — dan yang berhenti di sana jarang kembali (1 Des 2026)                          |
| 9   | **Notifikasi WhatsApp dipakai**, lewat WaSend, berdampingan dengan email             | Menutup pertanyaan terbuka #6. Peserta di Indonesia jauh lebih responsif di WA (1 Des 2026)                                                                                                     |
| 10  | **Kanal pembayaran Duitku ditentukan admin**, dipilih peserta sebelum keluar situs   | Satu akun merchant mengaktifkan lusinan kanal; menyodorkan semuanya membuat peserta memilih di antara pilihan yang tidak dimengertinya, sebagian berbiaya lebih mahal bagi lembaga (1 Des 2026) |
| 11  | **Program afiliasi masuk lingkup**, dengan masa tahan sebelum komisi dapat dicairkan | Pembayaran dapat dikembalikan berminggu-minggu setelah lunas; komisi yang langsung cair berarti uang keluar untuk pendaftaran yang kemudian batal (30 Nov 2026)                                 |
| 12  | **Lembaga sertifikasi dikelola sebagai data**, bukan enum di kode                    | Setiap kemitraan LSP baru tidak boleh menuntut deploy (30 Nov 2026)                                                                                                                             |
| 13  | **Satu tampilan saja** — mode terang/gelap dicabut                                   | KITA punya satu identitas visual; dua tema berarti dua rangkaian keputusan warna yang harus dijaga kontrasnya masing-masing (30 Nov 2026)                                                       |
| 14  | **Kredensial pihak luar disimpan di pengaturan**, bukan `.env`                       | Mengganti kunci API Duitku atau kirim.id tidak boleh menuntut akses SSH ke server                                                                                                               |

## 7. Pertanyaan Terbuka

Hal-hal berikut belum diputuskan dan **tidak memblokir** Fase 1, tapi perlu jawaban sebelum fase terkait dibangun:

| #   | Pertanyaan                                                                                          | Dibutuhkan sebelum |
| --- | --------------------------------------------------------------------------------------------------- | ------------------ |
| 3   | Apakah peserta In-House perlu akun individual, atau cukup didaftarkan kolektif oleh PIC perusahaan? | Fase 2             |
| 4   | Nomor sertifikat — format resmi dari LSP, atau penomoran internal KITA?                             | Fase 4             |

### Yang sudah terjawab

| #   | Pertanyaan                     | Jawaban                                                                                                                                       |
| --- | ------------------------------ | --------------------------------------------------------------------------------------------------------------------------------------------- |
| 1   | Pustaka pembuat PDF sertifikat | **dompdf** (`barryvdh/laravel-dompdf`). Tanpa Chromium, jadi dapat berjalan di shared hosting                                                 |
| 2   | Harga per skema atau per batch | Keduanya: `training_schemes.base_price` sebagai acuan, `batches.price` menimpanya, plus early bird                                            |
| 5   | Hosting produksi               | Shared hosting DirectAdmin. Konsekuensinya nyata: `open_basedir` membatasi berkas sementara dompdf, dan host memblokir `PUT`/`PATCH`/`DELETE` |
| 6   | Notifikasi WhatsApp            | **Ya**, lewat WaSend — lihat keputusan #9                                                                                                     |

---

## 8. Dokumen Terkait

- [ERD.md](ERD.md) — rancangan basis data
- [ARSITEKTUR.md](ARSITEKTUR.md) — tumpukan teknologi & struktur kode
- [FITUR.md](FITUR.md) — rincian fitur per peran
- [PROGRESS.md](PROGRESS.md) — status pembangunan per fase
- `Company_Profile_KITA_.pdf` — sumber data legalitas & program
