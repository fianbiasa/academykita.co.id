# ERD — Rancangan Basis Data academykita.co.id

|              |                                                                                                                                                                                                       |
| ------------ | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Versi**    | 1.1                                                                                                                                                                                                   |
| **Tanggal**  | 1 Desember 2026                                                                                                                                                                                       |
| **DBMS**     | SQLite (pengembangan lokal) → MySQL 8 (produksi)                                                                                                                                                      |
| **Konvensi** | Nama tabel jamak snake_case · PK `id` (bigint unsigned auto-increment) · FK `{tabel_tunggal}_id` · `created_at`/`updated_at` di semua tabel · `deleted_at` hanya di tabel yang ditandai _soft delete_ |

---

## Daftar Isi

1. [Peta Domain](#1-peta-domain)
2. [Identitas & Akses](#2-identitas--akses)
3. [Katalog Pelatihan](#3-katalog-pelatihan)
4. [Penjadwalan Batch](#4-penjadwalan-batch)
5. [Pendaftaran & Berkas](#5-pendaftaran--berkas)
6. [Korporat](#6-korporat)
7. [Pembayaran](#7-pembayaran)
8. [LMS / Kelas Online](#8-lms--kelas-online)
9. [Kehadiran & Asesmen](#9-kehadiran--asesmen)
10. [Sertifikat](#10-sertifikat)
11. [Konten & Pemasaran](#11-konten--pemasaran)
12. [Program Afiliasi](#12-program-afiliasi)
13. [Sistem](#13-sistem)
14. [Daftar Enum](#14-daftar-enum)
15. [Catatan Desain](#15-catatan-desain)

---

## 1. Peta Domain

```
                            ┌──────────┐
                            │  users   │ role: owner|staff|mentor|participant
                            └────┬─────┘
          ┌──────────────────────┼──────────────────────┬────────────────┐
          │                      │                      │                │
  participant_profiles    mentor_profiles         enrollments      lesson_progress
                                                        │
  training_fields                                       │
       │ 1:N                                            │
  training_schemes ──1:N──► batches ──────1:N───────────┘
       │ 1:N                   │ 1:N                    │ 1:N
  scheme_units            batch_sessions         enrollment_documents
                               │ N:M                    │ 1:1
                          batch_mentors            payments ──1:N──► payment_proofs
                               │                         │  1:N
                          attendances              payment_callbacks

  training_schemes ──1:1──► courses ──1:N──► course_modules ──1:N──► lessons
                               │ 1:N                 │ 1:N
                      course_enrollments          quizzes ──1:N──► questions
                                                      │ 1:N          │ 1:N
                                                 quiz_attempts   question_options
                                                      │ 1:N
                                                 quiz_answers

  enrollments ──1:N──► assessments        enrollments ──1:1──► certificates
  companies   ──1:N──► corporate_inquiries

  posts ──N:1── post_categories      events ──1:N──► event_registrations
    │ N:M
   tags

  affiliates ──1:N──► affiliate_referrals ──1:1──► affiliate_commissions
       │ 1:N                                              │ N:1
  affiliate_clicks                                 affiliate_payouts
       │ 1:N
  affiliate_commission_rates

  training_schemes ──N:1──► certification_bodies
```

**Catatan peta.** `affiliate_referrals.referrable` dan `affiliate_commissions.commissionable` bersifat polimorfik: yang direferensikan dapat berupa `Enrollment` maupun `EventRegistration`, sebagaimana `payments.payable`.

---

## 2. Identitas & Akses

### `users`

Satu tabel untuk keempat peran. Tabel bawaan starter kit, diperluas.

| Kolom                     | Tipe                 | Keterangan                                                           |
| ------------------------- | -------------------- | -------------------------------------------------------------------- |
| id                        | bigint PK            |                                                                      |
| name                      | string(150)          | Nama lengkap                                                         |
| email                     | string(180) unique   |                                                                      |
| phone                     | string(25) nullable  | Format E.164, mis. `+628139449099`                                   |
| phone_verified_at         | timestamp nullable   | Diisi setelah kode WhatsApp pertama diverifikasi                     |
| password                  | string **nullable**  | Hashed. Kosong untuk peserta — lihat catatan di bawah                |
| role                      | enum                 | `owner` · `staff` · `mentor` · `participant` — default `participant` |
| job_title                 | string(120) nullable | Jabatan, untuk staff/mentor (mis. "Kepala Bidang Teknis Pelatihan")  |
| avatar_path               | string nullable      |                                                                      |
| is_active                 | boolean              | Default `true`. Nonaktifkan alih-alih menghapus                      |
| last_login_at             | timestamp nullable   |                                                                      |
| email_verified_at         | timestamp nullable   | Bawaan Fortify                                                       |
| two_factor_secret         | text nullable        | Bawaan Fortify                                                       |
| two_factor_recovery_codes | text nullable        | Bawaan Fortify                                                       |
| two_factor_confirmed_at   | timestamp nullable   | Bawaan Fortify                                                       |
| remember_token            | string(100) nullable |                                                                      |
| created_at / updated_at   | timestamp            |                                                                      |
| deleted_at                | timestamp nullable   | _soft delete_                                                        |

**Indeks:** `role`, `is_active`, `email` (unique)

**Mengapa `password` boleh kosong.** Peserta tidak punya kata sandi sama sekali: mereka masuk dengan kode sekali pakai yang dikirim ke WhatsApp. Kolomnya tetap ada karena Owner, Staf, dan Mentor masih memakainya. Akun tanpa kata sandi tidak dapat melewati jalur masuk biasa — `password` yang `null` membuat `Hash::check` selalu gagal — sehingga satu-satunya pintu bagi peserta adalah kode WhatsApp. Lihat ARSITEKTUR.md §4b.

**`phone_verified_at` menggantikan `email_verified_at` bagi peserta.** Yang dibuktikan saat mendaftar adalah penguasaan atas nomor WhatsApp, bukan atas kotak surat; nomor itulah yang dipakai tim KITA menghubungi peserta pada hari pelatihan.

### `participant_profiles`

Data tambahan peserta. Dipisah dari `users` karena hanya relevan untuk satu peran, dan berisi **data pribadi sensitif** yang perlu kontrol akses lebih ketat.

| Kolom                   | Tipe                 | Keterangan                                                            |
| ----------------------- | -------------------- | --------------------------------------------------------------------- |
| id                      | bigint PK            |                                                                       |
| user_id                 | FK users unique      | 1:1, cascade delete                                                   |
| nik                     | string(16) nullable  | **Sensitif**, cast `encrypted` — tersimpan terenkripsi                |
| birth_place             | string(100) nullable |                                                                       |
| birth_date              | date nullable        |                                                                       |
| gender                  | enum nullable        | `male` · `female`                                                     |
| address                 | text nullable        |                                                                       |
| city                    | string(100) nullable |                                                                       |
| province                | string(100) nullable |                                                                       |
| postal_code             | string(10) nullable  |                                                                       |
| last_education          | enum nullable        | `sd` · `smp` · `sma_smk` · `d1` · `d2` · `d3` · `d4_s1` · `s2` · `s3` |
| company_name            | string(150) nullable | Tempat kerja saat ini                                                 |
| job_title               | string(120) nullable |                                                                       |
| work_experience_years   | tinyint nullable     | Relevan: beberapa skema khusus yang berpengalaman                     |
| emergency_contact_name  | string(120) nullable | Wajib untuk pelatihan praktik alat berat                              |
| emergency_contact_phone | string(25) nullable  |                                                                       |
| created_at / updated_at | timestamp            |                                                                       |

### `mentor_profiles`

| Kolom                   | Tipe                 | Keterangan                                         |
| ----------------------- | -------------------- | -------------------------------------------------- |
| id                      | bigint PK            |                                                    |
| user_id                 | FK users unique      | 1:1, cascade delete                                |
| academic_title          | string(50) nullable  | Gelar, mis. "S.T", "S.Si"                          |
| headline                | string(180) nullable | Mis. "Praktisi K3 Migas 12 tahun"                  |
| bio                     | text nullable        |                                                    |
| expertise               | json nullable        | Array string bidang keahlian                       |
| certifications          | json nullable        | Array objek `{name, issuer, number, year}`         |
| is_assessor             | boolean              | Default `false`. Asesor kompetensi berlisensi BNSP |
| assessor_license_number | string(80) nullable  |                                                    |
| linkedin_url            | string nullable      |                                                    |
| is_published            | boolean              | Tampil di halaman publik "Mentor Kami"             |
| created_at / updated_at | timestamp            |                                                    |

### `permissions` + `role_permissions` _(dirancang, tidak dibuat)_

> **Belum ada di basis data.** Dua tabel ini direncanakan untuk saat Staf perlu dipisah per bidang, tetapi migrasinya tidak pernah ditulis dan seluruh aplikasi sampai hari ini memakai `users.role` saja. Rancangannya disimpan di sini sebagai titik tolak, bukan sebagai keterangan tentang basis data yang berjalan.

| `permissions` | Tipe                                      |
| ------------- | ----------------------------------------- |
| id            | bigint PK                                 |
| key           | string(80) unique — mis. `payment.verify` |
| label         | string(150)                               |
| group         | string(50)                                |

| `role_permissions` | Tipe                            |
| ------------------ | ------------------------------- |
| role               | enum (sama dengan `users.role`) |
| permission_id      | FK permissions                  |

_PK gabungan `(role, permission_id)`_

---

## 3. Katalog Pelatihan

### `training_fields`

Bidang unggulan — 3 baris sesuai company profile.

| Kolom                   | Tipe                 | Keterangan                                       |
| ----------------------- | -------------------- | ------------------------------------------------ |
| id                      | bigint PK            |                                                  |
| name                    | string(150)          | Mis. "Bidang K3 (Keselamatan & Kesehatan Kerja)" |
| name_en                 | string(150) nullable |                                                  |
| slug                    | string(160) unique   |                                                  |
| description             | text nullable        |                                                  |
| icon                    | string(60) nullable  | Nama ikon Lucide                                 |
| sort_order              | smallint             | Default 0                                        |
| is_published            | boolean              | Default `true`                                   |
| created_at / updated_at | timestamp            |                                                  |

### `training_schemes`

Skema pelatihan & sertifikasi — 17 baris awal. **Inti katalog.**

| Kolom                       | Tipe                             | Keterangan                                                                                   |
| --------------------------- | -------------------------------- | -------------------------------------------------------------------------------------------- |
| id                          | bigint PK                        |                                                                                              |
| training_field_id           | FK training_fields               | restrict on delete                                                                           |
| code                        | string(30) unique                | Kode internal, mis. `AK3U`, `TKBT`, `AGT`                                                    |
| name                        | string(180)                      | Mis. "Ahli K3 Umum"                                                                          |
| name_en                     | string(180) nullable             | Mis. "General OHS Expert"                                                                    |
| slug                        | string(200) unique               | Dipakai di URL `/pelatihan/{slug}`                                                           |
| summary                     | string(300) nullable             | Satu kalimat untuk kartu katalog                                                             |
| summary_en                  | string(300) nullable             |                                                                                              |
| description                 | longtext nullable                | HTML dari editor                                                                             |
| target_audience             | text nullable                    | Siapa yang cocok ikut                                                                        |
| requirements                | json nullable                    | Array string prasyarat — mis. `["Pendidikan min. SMA/SMK", "Pengalaman kerja min. 2 tahun"]` |
| learning_outcomes           | json nullable                    | Array string capaian pembelajaran — menjadi lampiran kurikulum di sertifikat                 |
| learning_outcomes_en        | json nullable                    | Terjemahan `learning_outcomes`, dipasangkan **menurut urutan**                               |
| facilities                  | json nullable                    | Array string — modul, konsumsi, APD, sertifikat                                              |
| duration_days               | tinyint nullable                 |                                                                                              |
| duration_hours              | smallint nullable                | Total jam pelajaran                                                                          |
| delivery_modes              | json                             | Array dari `offline` · `online` · `hybrid`                                                   |
| certification_body_id       | FK certification_bodies nullable | Menggantikan enum `certification_body` yang lama                                             |
| certificate_validity_months | smallint nullable                | `null` = berlaku selamanya                                                                   |
| base_price                  | decimal(12,2) nullable           | Harga acuan; batch boleh menimpa                                                             |
| thumbnail_path              | string nullable                  |                                                                                              |
| brochure_path               | string nullable                  | PDF brosur yang bisa diunduh                                                                 |
| is_featured                 | boolean                          | Tampil di landing page                                                                       |
| is_published                | boolean                          |                                                                                              |
| sort_order                  | smallint                         |                                                                                              |
| meta_title                  | string(180) nullable             | SEO                                                                                          |
| meta_description            | string(300) nullable             | SEO                                                                                          |
| created_at / updated_at     | timestamp                        |                                                                                              |
| deleted_at                  | timestamp nullable               | _soft delete_                                                                                |

**Indeks:** `training_field_id`, `is_published`, `is_featured`, `slug` (unique), `code` (unique)

**`requirements` dan `learning_outcomes` diisi dari halaman admin,** bukan hanya dari penyemai. Keduanya adalah baris yang dapat ditambah dan dihapus di formulir skema; baris kosong dibuang sebelum validasi. Pasangan Inggrisnya dicocokkan **menurut indeks**, bukan menurut isi, sehingga menghapus satu baris Indonesia tidak menggeser terjemahan baris-baris di bawahnya.

### `certification_bodies`

Lembaga penerbit sertifikat — BNSP, Kemnaker, Migas, atau KITA sendiri.

| Kolom                   | Tipe            | Keterangan                                |
| ----------------------- | --------------- | ----------------------------------------- |
| id                      | bigint PK       |                                           |
| name                    | string          | Mis. "Badan Nasional Sertifikasi Profesi" |
| name_en                 | string nullable |                                           |
| slug                    | string          | Mis. `bnsp`                               |
| description             | string nullable |                                           |
| sort_order              | integer         | Default 0                                 |
| created_at / updated_at | timestamp       |                                           |

**Dahulu sebuah enum PHP.** Empat nilai yang ditulis di kode berarti menambah lembaga kelima — yang terjadi setiap kali KITA bermitra dengan LSP baru — menuntut deploy. Kini sebuah tabel yang dikelola dari `/admin/lembaga-sertifikasi`.

### `scheme_units`

Unit kompetensi (SKKNI) per skema. Dipakai untuk lampiran sertifikat dan formulir APL-02.

| Kolom              | Tipe                | Keterangan             |
| ------------------ | ------------------- | ---------------------- |
| id                 | bigint PK           |                        |
| training_scheme_id | FK training_schemes | cascade delete         |
| code               | string(40)          | Mis. `M.71KKK01.001.1` |
| title              | string(250)         |                        |
| element_count      | tinyint nullable    |                        |
| sort_order         | smallint            |                        |

---

## 4. Penjadwalan Batch

### `batches`

Satu penyelenggaraan konkret dari sebuah skema. **Objek yang benar-benar didaftari peserta.**

| Kolom                   | Tipe                   | Keterangan                                                          |
| ----------------------- | ---------------------- | ------------------------------------------------------------------- |
| id                      | bigint PK              |                                                                     |
| training_scheme_id      | FK training_schemes    | restrict on delete                                                  |
| company_id              | FK companies nullable  | Terisi → batch privat in-house, tidak tampil publik                 |
| code                    | string(40) unique      | Mis. `AK3U-2026-01`                                                 |
| title                   | string(200) nullable   | Opsional, default mengikuti nama skema                              |
| delivery_mode           | enum                   | `offline` · `online` · `hybrid`                                     |
| location_name           | string(180) nullable   | Mis. "TUK KITA Banguntapan"                                         |
| address                 | text nullable          |                                                                     |
| maps_url                | string nullable        |                                                                     |
| online_meeting_url      | string nullable        | Zoom/Meet tingkat batch (sesi bisa menimpa)                         |
| start_date              | date                   |                                                                     |
| end_date                | date                   |                                                                     |
| registration_opens_at   | datetime nullable      |                                                                     |
| registration_closes_at  | datetime nullable      |                                                                     |
| quota                   | smallint               | Kapasitas peserta                                                   |
| min_participants        | smallint nullable      | Ambang batas agar batch tetap jalan                                 |
| price                   | decimal(12,2)          | Harga berlaku untuk batch ini                                       |
| early_bird_price        | decimal(12,2) nullable |                                                                     |
| early_bird_until        | date nullable          |                                                                     |
| status                  | enum                   | `draft` · `open` · `closed` · `running` · `completed` · `cancelled` |
| notes                   | text nullable          | Catatan internal                                                    |
| created_by              | FK users nullable      |                                                                     |
| created_at / updated_at | timestamp              |                                                                     |
| deleted_at              | timestamp nullable     | _soft delete_                                                       |

**Indeks:** `training_scheme_id`, `status`, `start_date`, `company_id`

**Terhitung (bukan kolom):** `seats_taken` = jumlah `enrollments` dengan status aktif; `seats_left` = `quota - seats_taken`.

> **Catatan konkurensi:** pengecekan kuota saat pendaftaran harus dibungkus transaksi dengan `lockForUpdate()` pada baris batch, supaya dua pendaftar tidak merebut kursi terakhir yang sama.

### `batch_sessions`

Rincian sesi harian.

| Kolom              | Tipe                 | Keterangan                                                  |
| ------------------ | -------------------- | ----------------------------------------------------------- |
| id                 | bigint PK            |                                                             |
| batch_id           | FK batches           | cascade delete                                              |
| title              | string(200)          | Mis. "Hari 1 — Dasar-dasar K3"                              |
| session_date       | date                 |                                                             |
| start_time         | time                 |                                                             |
| end_time           | time                 |                                                             |
| type               | enum                 | `teori` · `praktik` · `asesmen` · `pembukaan` · `penutupan` |
| mentor_id          | FK users nullable    | Pengajar sesi ini                                           |
| room               | string(120) nullable |                                                             |
| online_meeting_url | string nullable      | Menimpa URL batch                                           |
| material_path      | string nullable      | Materi yang diunggah mentor                                 |
| description        | text nullable        |                                                             |
| sort_order         | smallint             |                                                             |

### `batch_mentors`

Pivot penugasan mentor ke batch.

| Kolom    | Tipe                   | Keterangan                        |
| -------- | ---------------------- | --------------------------------- |
| id       | bigint PK              |                                   |
| batch_id | FK batches             | cascade delete                    |
| user_id  | FK users               | Harus `role = mentor`             |
| role     | enum                   | `lead` · `assistant` · `assessor` |
| fee      | decimal(12,2) nullable | Honor; hanya terlihat oleh Owner  |

_Unique gabungan `(batch_id, user_id, role)`_

---

## 5. Pendaftaran & Berkas

### `enrollments`

Pendaftaran seorang peserta ke sebuah batch. **Tabel transaksional paling penting.**

| Kolom                   | Tipe                  | Keterangan                                                                                                                                  |
| ----------------------- | --------------------- | ------------------------------------------------------------------------------------------------------------------------------------------- |
| id                      | bigint PK             |                                                                                                                                             |
| registration_number     | string(40) unique     | Mis. `REG-2026-000123`                                                                                                                      |
| batch_id                | FK batches            | restrict on delete                                                                                                                          |
| user_id                 | FK users              | Peserta                                                                                                                                     |
| company_id              | FK companies nullable | Terisi bila didaftarkan perusahaan                                                                                                          |
| source                  | enum                  | `public` · `corporate` · `manual` (dibuat staff)                                                                                            |
| status                  | enum                  | `draft` · `pending_documents` · `pending_payment` · `paid` · `verified` · `active` · `completed` · `cancelled` · `refunded`                 |
| price                   | decimal(12,2)         | Harga saat mendaftar (disalin dari batch — **jangan** ikut berubah bila harga batch diubah)                                                 |
| discount_amount         | decimal(12,2)         | Default 0                                                                                                                                   |
| total_amount            | decimal(12,2)         | `price - discount_amount`                                                                                                                   |
| discount_note           | string(180) nullable  | Mis. "Early bird", "Grup 5 orang"                                                                                                           |
| notes                   | text nullable         | Catatan internal staff                                                                                                                      |
| verified_by             | FK users nullable     | Staff yang memverifikasi                                                                                                                    |
| verified_at             | timestamp nullable    |                                                                                                                                             |
| cancelled_at            | timestamp nullable    |                                                                                                                                             |
| cancellation_reason     | string(250) nullable  |                                                                                                                                             |
| completed_at            | timestamp nullable    |                                                                                                                                             |
| doc_reminder_count      | tinyint               | Berapa kali pengingat berkas sudah dikirim                                                                                                  |
| doc_reminder_at         | datetime nullable     | Pengingat berkas terakhir                                                                                                                   |
| batch_reminder_sent_at  | datetime nullable     | Pengingat H-3 lewat email — memberi waktu mengurus izin kerja dan perjalanan                                                                |
| wa_reminder_sent_at     | datetime nullable     | Pengingat H-1 lewat WhatsApp. Maksudnya berbeda dari yang H-3, dan kolomnya terpisah agar satu kanal yang gagal tidak membungkam kanal lain |
| created_at / updated_at | timestamp             |                                                                                                                                             |

_Unique gabungan `(batch_id, user_id)`_ — satu peserta tidak bisa mendaftar dua kali di batch yang sama.

**Indeks:** `status`, `batch_id`, `user_id`, `company_id`, `registration_number` (unique)

**Transisi status yang sah:**

```
draft → pending_documents → pending_payment → paid → verified → active → completed
                    ↓               ↓            ↓        ↓         ↓
                cancelled       cancelled    refunded  cancelled  (akhir)
```

### `enrollment_documents`

Berkas persyaratan. **Berisi data pribadi — disimpan di penyimpanan privat.**

| Kolom                   | Tipe                 | Keterangan                                                                                                                         |
| ----------------------- | -------------------- | ---------------------------------------------------------------------------------------------------------------------------------- |
| id                      | bigint PK            |                                                                                                                                    |
| enrollment_id           | FK enrollments       | cascade delete                                                                                                                     |
| type                    | enum                 | `ktp` · `ijazah` · `pas_foto` · `cv` · `surat_pengalaman` · `surat_keterangan_sehat` · `npwp` · `sertifikat_pendukung` · `lainnya` |
| label                   | string(150) nullable | Untuk tipe `lainnya`                                                                                                               |
| file_path               | string               | Relatif terhadap disk `private`                                                                                                    |
| original_name           | string(255)          |                                                                                                                                    |
| mime_type               | string(100)          |                                                                                                                                    |
| size_bytes              | integer              |                                                                                                                                    |
| status                  | enum                 | `pending` · `approved` · `rejected`                                                                                                |
| rejection_reason        | string(250) nullable |                                                                                                                                    |
| reviewed_by             | FK users nullable    |                                                                                                                                    |
| reviewed_at             | timestamp nullable   |                                                                                                                                    |
| created_at / updated_at | timestamp            |                                                                                                                                    |

**Indeks:** `enrollment_id`, `status`

---

## 6. Korporat

### `companies`

| Kolom                   | Tipe                 | Keterangan                       |
| ----------------------- | -------------------- | -------------------------------- |
| id                      | bigint PK            |                                  |
| name                    | string(200)          |                                  |
| slug                    | string(210) unique   |                                  |
| legal_name              | string(220) nullable | Nama sesuai akta                 |
| npwp                    | string(30) nullable  |                                  |
| industry                | string(120) nullable |                                  |
| address                 | text nullable        |                                  |
| city                    | string(100) nullable |                                  |
| phone                   | string(25) nullable  |                                  |
| email                   | string(180) nullable |                                  |
| website                 | string nullable      |                                  |
| pic_name                | string(150) nullable | Penanggung jawab                 |
| pic_position            | string(120) nullable |                                  |
| pic_phone               | string(25) nullable  |                                  |
| pic_email               | string(180) nullable |                                  |
| logo_path               | string nullable      |                                  |
| is_partner              | boolean              | Tampil di bagian "Klien & Mitra" |
| notes                   | text nullable        |                                  |
| created_at / updated_at | timestamp            |                                  |

### `corporate_inquiries`

Permintaan in-house training dari web publik.

| Kolom                   | Tipe                         | Keterangan                                                      |
| ----------------------- | ---------------------------- | --------------------------------------------------------------- |
| id                      | bigint PK                    |                                                                 |
| company_id              | FK companies nullable        | Ditautkan setelah staff memproses                               |
| company_name            | string(200)                  | Diisi di form                                                   |
| contact_name            | string(150)                  |                                                                 |
| contact_email           | string(180)                  |                                                                 |
| contact_phone           | string(25)                   |                                                                 |
| contact_position        | string(120) nullable         |                                                                 |
| training_scheme_id      | FK training_schemes nullable | Skema yang diminati                                             |
| participant_count       | smallint nullable            |                                                                 |
| preferred_start_date    | date nullable                |                                                                 |
| preferred_location      | string(180) nullable         |                                                                 |
| delivery_mode           | enum nullable                | `offline` · `online` · `hybrid`                                 |
| message                 | text nullable                |                                                                 |
| status                  | enum                         | `new` · `contacted` · `quoted` · `negotiating` · `won` · `lost` |
| quoted_amount           | decimal(12,2) nullable       |                                                                 |
| lost_reason             | string(250) nullable         |                                                                 |
| handled_by              | FK users nullable            |                                                                 |
| handled_at              | timestamp nullable           |                                                                 |
| created_at / updated_at | timestamp                    |                                                                 |

**Indeks:** `status`, `handled_by`

---

## 7. Pembayaran

Dirancang **agnostik terhadap penyedia** sejak awal: Duitku adalah salah satu driver, transfer manual adalah driver lain.

### `payments`

| Kolom                    | Tipe                       | Keterangan                                                           |
| ------------------------ | -------------------------- | -------------------------------------------------------------------- |
| id                       | bigint PK                  |                                                                      |
| invoice_number           | string(40) unique          | Mis. `INV-2026-000123`                                               |
| payable_type             | string                     | Morf: `Enrollment` atau `EventRegistration`                          |
| payable_id               | bigint                     |                                                                      |
| user_id                  | FK users nullable          | Pembayar                                                             |
| provider                 | enum                       | `manual` · `duitku`                                                  |
| method                   | string(40) nullable        | Mis. `qris`, `va_bri`, `va_bca`, `bank_transfer`                     |
| method_label             | string(80) nullable        | Label tampilan dari gateway                                          |
| amount                   | decimal(12,2)              |                                                                      |
| fee_amount               | decimal(12,2)              | Biaya gateway, default 0                                             |
| total_amount             | decimal(12,2)              | `amount + fee_amount`                                                |
| status                   | enum                       | `pending` · `paid` · `expired` · `failed` · `refunded` · `cancelled` |
| merchant_order_id        | string(60) unique nullable | Referensi kita yang dikirim ke Duitku                                |
| gateway_reference        | string(80) nullable        | `reference` dari Duitku                                              |
| payment_url              | string nullable            | URL/`paymentUrl` dari Duitku POP                                     |
| va_number                | string(40) nullable        |                                                                      |
| qris_payload             | text nullable              | String QRIS untuk dirender jadi QR                                   |
| expires_at               | datetime nullable          |                                                                      |
| paid_at                  | datetime nullable          |                                                                      |
| refunded_at              | datetime nullable          |                                                                      |
| verified_by              | FK users nullable          | Terisi untuk pembayaran manual                                       |
| unique_code              | smallint nullable          | 101–999, ditambahkan sekali ke nominal transfer manual               |
| external_invoice_id      | string nullable            | ID invoice di kirim.id                                               |
| external_invoice_url     | string nullable            | Halaman invoice yang dapat dibuka peserta                            |
| external_invoice_pdf_url | string nullable            | Unduhan PDF invoice                                                  |
| reminder_sent_at         | datetime nullable          | Pengingat tagihan yang belum lunas                                   |
| raw_response             | json nullable              | Respons gateway apa adanya, untuk debugging                          |
| created_at / updated_at  | timestamp                  |                                                                      |

**Indeks:** `payable_type + payable_id`, `status`, `merchant_order_id` (unique), `invoice_number` (unique)

**`unique_code` dihitung sekali, lalu disimpan.** Kode unik transfer manual — tiga digit yang ditambahkan ke nominal supaya dua peserta berharga sama tidak mengirim jumlah yang identik — tidak boleh lahir ulang setiap halaman dibuka. Bila dihitung saat dibaca, nominal yang tercetak di layar berubah tiap kali peserta menyegarkan halaman, dan yang ditransfer tidak akan cocok dengan yang dicari staf.

**`method` diisi sebelum peserta meninggalkan situs.** Untuk `provider = duitku`, kanal pilihan peserta (`BC`, `I1`, `NQ`, …) disimpan di sini beserta namanya di `method_label`. Mengganti kanal membuang `payment_url` dan `gateway_reference` yang lama, sebab tautan Duitku terikat pada kanal yang menerbitkannya.

### `payment_proofs`

Bukti transfer untuk `provider = manual`.

| Kolom                   | Tipe                   | Keterangan                          |
| ----------------------- | ---------------------- | ----------------------------------- |
| id                      | bigint PK              |                                     |
| payment_id              | FK payments            | cascade delete                      |
| file_path               | string                 | Disk privat                         |
| sender_name             | string(150)            | Nama pengirim di rekening           |
| sender_bank             | string(80) nullable    |                                     |
| transferred_at          | datetime nullable      |                                     |
| amount                  | decimal(12,2) nullable | Nominal yang diklaim peserta        |
| status                  | enum                   | `pending` · `approved` · `rejected` |
| rejection_reason        | string(250) nullable   |                                     |
| reviewed_by             | FK users nullable      |                                     |
| reviewed_at             | timestamp nullable     |                                     |
| created_at / updated_at | timestamp              |                                     |

### `payment_callbacks`

Log mentah setiap callback masuk. Menjaga **idempotensi** dan menyediakan jejak audit saat terjadi sengketa.

| Kolom              | Tipe                 | Keterangan                                                          |
| ------------------ | -------------------- | ------------------------------------------------------------------- |
| id                 | bigint PK            |                                                                     |
| payment_id         | FK payments nullable | Null bila payment tidak ditemukan                                   |
| provider           | string(30)           |                                                                     |
| merchant_order_id  | string(60) nullable  |                                                                     |
| signature          | string(200) nullable | Signature yang dikirim gateway                                      |
| is_signature_valid | boolean              |                                                                     |
| payload            | json                 | Isi permintaan apa adanya                                           |
| ip_address         | string(45) nullable  |                                                                     |
| status             | enum                 | `received` · `processed` · `ignored_duplicate` · `rejected_invalid` |
| processed_at       | timestamp nullable   |                                                                     |
| created_at         | timestamp            |                                                                     |

**Indeks:** `merchant_order_id`, `payment_id`, `status`

---

## 8. LMS / Kelas Online

### `courses`

Wadah materi daring. Biasanya terikat ke satu skema, tapi boleh berdiri sendiri (mis. kelas pengantar gratis).

| Kolom                   | Tipe                         | Keterangan                                                            |
| ----------------------- | ---------------------------- | --------------------------------------------------------------------- |
| id                      | bigint PK                    |                                                                       |
| training_scheme_id      | FK training_schemes nullable |                                                                       |
| title                   | string(200)                  |                                                                       |
| slug                    | string(210) unique           |                                                                       |
| summary                 | string(300) nullable         |                                                                       |
| description             | longtext nullable            |                                                                       |
| thumbnail_path          | string nullable              |                                                                       |
| level                   | enum                         | `dasar` · `menengah` · `lanjut`                                       |
| estimated_minutes       | smallint nullable            |                                                                       |
| access_type             | enum                         | `enrolled_only` (ikut batch) · `purchasable` (beli langsung) · `free` |
| price                   | decimal(12,2) nullable       | Hanya untuk `purchasable`                                             |
| access_duration_days    | smallint nullable            | Masa akses sejak pendaftaran; null = selamanya                        |
| passing_score           | tinyint nullable             | Nilai minimum keseluruhan untuk dinyatakan lulus                      |
| requires_sequential     | boolean                      | Jika `true`, pelajaran harus diselesaikan berurutan                   |
| is_published            | boolean                      |                                                                       |
| created_at / updated_at | timestamp                    |                                                                       |
| deleted_at              | timestamp nullable           | _soft delete_                                                         |

### `course_modules`

| Kolom      | Tipe          | Keterangan     |
| ---------- | ------------- | -------------- |
| id         | bigint PK     |                |
| course_id  | FK courses    | cascade delete |
| title      | string(200)   |                |
| summary    | text nullable |                |
| sort_order | smallint      |                |

### `lessons`

| Kolom                   | Tipe              | Keterangan                                     |
| ----------------------- | ----------------- | ---------------------------------------------- |
| id                      | bigint PK         |                                                |
| course_module_id        | FK course_modules | cascade delete                                 |
| title                   | string(200)       |                                                |
| slug                    | string(210)       | Unik dalam satu course                         |
| type                    | enum              | `video` · `text` · `pdf` · `link` · `live`     |
| content                 | longtext nullable | HTML untuk tipe `text`                         |
| video_provider          | enum nullable     | `youtube` · `vimeo` · `upload`                 |
| video_url               | string nullable   |                                                |
| video_path              | string nullable   | Untuk `upload`                                 |
| attachment_path         | string nullable   |                                                |
| external_url            | string nullable   | Untuk tipe `link`/`live`                       |
| duration_seconds        | integer nullable  |                                                |
| is_preview              | boolean           | Bisa dilihat tanpa mendaftar (untuk pemasaran) |
| sort_order              | smallint          |                                                |
| created_at / updated_at | timestamp         |                                                |

### `course_enrollments`

| Kolom                   | Tipe                    | Keterangan                                          |
| ----------------------- | ----------------------- | --------------------------------------------------- |
| id                      | bigint PK               |                                                     |
| course_id               | FK courses              | cascade delete                                      |
| user_id                 | FK users                |                                                     |
| enrollment_id           | FK enrollments nullable | Tautan ke pendaftaran batch, bila berasal dari sana |
| payment_id              | FK payments nullable    | Untuk course `purchasable`                          |
| progress_percent        | tinyint                 | Default 0, di-cache dari `lesson_progress`          |
| access_expires_at       | datetime nullable       |                                                     |
| started_at              | timestamp nullable      |                                                     |
| completed_at            | timestamp nullable      |                                                     |
| created_at / updated_at | timestamp               |                                                     |

_Unique gabungan `(course_id, user_id)`_

### `lesson_progress`

| Kolom                   | Tipe                  | Keterangan                  |
| ----------------------- | --------------------- | --------------------------- |
| id                      | bigint PK             |                             |
| user_id                 | FK users              | cascade delete              |
| lesson_id               | FK lessons            | cascade delete              |
| course_enrollment_id    | FK course_enrollments | cascade delete              |
| status                  | enum                  | `in_progress` · `completed` |
| seconds_watched         | integer               | Default 0                   |
| last_position_seconds   | integer               | Untuk melanjutkan video     |
| completed_at            | timestamp nullable    |                             |
| created_at / updated_at | timestamp             |                             |

_Unique gabungan `(user_id, lesson_id)`_

### `lesson_notes`

Catatan pribadi peserta pada sebuah pelajaran. Hanya terlihat oleh penulisnya.

| Kolom                   | Tipe       | Keterangan     |
| ----------------------- | ---------- | -------------- |
| id                      | bigint PK  |                |
| user_id                 | FK users   | cascade delete |
| lesson_id               | FK lessons | cascade delete |
| body                    | text       |                |
| created_at / updated_at | timestamp  |                |

### `quizzes`

| Kolom                   | Tipe                       | Keterangan                        |
| ----------------------- | -------------------------- | --------------------------------- |
| id                      | bigint PK                  |                                   |
| course_id               | FK courses                 | cascade delete                    |
| course_module_id        | FK course_modules nullable | Null = kuis tingkat course        |
| title                   | string(200)                |                                   |
| type                    | enum                       | `pre_test` · `quiz` · `post_test` |
| description             | text nullable              |                                   |
| passing_score           | tinyint                    | Default 70                        |
| duration_minutes        | smallint nullable          | Null = tanpa batas waktu          |
| max_attempts            | tinyint nullable           | Null = tak terbatas               |
| shuffle_questions       | boolean                    |                                   |
| show_correct_answers    | boolean                    | Tampilkan kunci setelah selesai   |
| is_published            | boolean                    |                                   |
| created_at / updated_at | timestamp                  |                                   |

### `questions`

| Kolom       | Tipe            | Keterangan                                                   |
| ----------- | --------------- | ------------------------------------------------------------ |
| id          | bigint PK       |                                                              |
| quiz_id     | FK quizzes      | cascade delete                                               |
| type        | enum            | `single_choice` · `multiple_choice` · `true_false` · `essay` |
| text        | text            |                                                              |
| image_path  | string nullable | Penting untuk soal K3 (rambu, APD, situasi lapangan)         |
| score       | tinyint         | Default 1                                                    |
| explanation | text nullable   | Ditampilkan setelah kuis selesai                             |
| sort_order  | smallint        |                                                              |

### `question_options`

| Kolom       | Tipe            | Keterangan     |
| ----------- | --------------- | -------------- |
| id          | bigint PK       |                |
| question_id | FK questions    | cascade delete |
| text        | text            |                |
| image_path  | string nullable |                |
| is_correct  | boolean         |                |
| sort_order  | smallint        |                |

### `quiz_attempts`

| Kolom              | Tipe                  | Keterangan                          |
| ------------------ | --------------------- | ----------------------------------- |
| id                 | bigint PK             |                                     |
| quiz_id            | FK quizzes            | cascade delete                      |
| user_id            | FK users              | cascade delete                      |
| attempt_number     | tinyint               |                                     |
| started_at         | timestamp             |                                     |
| submitted_at       | timestamp nullable    |                                     |
| score              | decimal(5,2) nullable |                                     |
| max_score          | decimal(5,2) nullable |                                     |
| is_passed          | boolean nullable      |                                     |
| time_spent_seconds | integer nullable      |                                     |
| graded_by          | FK users nullable     | Untuk soal esai yang dinilai mentor |
| graded_at          | timestamp nullable    |                                     |

_Unique gabungan `(quiz_id, user_id, attempt_number)`_

### `quiz_answers`

| Kolom               | Tipe             | Keterangan                         |
| ------------------- | ---------------- | ---------------------------------- |
| id                  | bigint PK        |                                    |
| quiz_attempt_id     | FK quiz_attempts | cascade delete                     |
| question_id         | FK questions     |                                    |
| selected_option_ids | json nullable    | Array id, mendukung pilihan jamak  |
| answer_text         | text nullable    | Untuk esai                         |
| is_correct          | boolean nullable | Null untuk esai yang belum dinilai |
| score_awarded       | decimal(5,2)     | Default 0                          |
| feedback            | text nullable    | Umpan balik mentor                 |

---

## 9. Kehadiran & Asesmen

### `attendances`

| Kolom                   | Tipe                 | Keterangan                                |
| ----------------------- | -------------------- | ----------------------------------------- |
| id                      | bigint PK            |                                           |
| batch_session_id        | FK batch_sessions    | cascade delete                            |
| enrollment_id           | FK enrollments       | cascade delete                            |
| status                  | enum                 | `present` · `late` · `absent` · `excused` |
| checked_in_at           | datetime nullable    |                                           |
| method                  | enum                 | `manual` · `qr` · `self`                  |
| note                    | string(200) nullable |                                           |
| recorded_by             | FK users nullable    |                                           |
| created_at / updated_at | timestamp            |                                           |

_Unique gabungan `(batch_session_id, enrollment_id)`_

### `assessments`

Uji kompetensi. Hasil akhir yang menentukan terbit tidaknya sertifikat kompetensi.

| Kolom                   | Tipe                  | Keterangan                                                |
| ----------------------- | --------------------- | --------------------------------------------------------- |
| id                      | bigint PK             |                                                           |
| enrollment_id           | FK enrollments        | cascade delete                                            |
| assessor_id             | FK users nullable     | Mentor dengan `is_assessor = true`                        |
| type                    | enum                  | `pra_asesmen` · `asesmen` · `asesmen_ulang`               |
| scheduled_at            | datetime nullable     |                                                           |
| conducted_at            | datetime nullable     |                                                           |
| method                  | enum                  | `tatap_muka` · `sjj` (Sertifikasi Jarak Jauh / paperless) |
| result                  | enum                  | `pending` · `kompeten` · `belum_kompeten`                 |
| score                   | decimal(5,2) nullable |                                                           |
| notes                   | text nullable         |                                                           |
| lsp_name                | string(150) nullable  | LSP mitra yang menaungi                                   |
| lsp_registration_number | string(80) nullable   |                                                           |
| recommended_at          | timestamp nullable    | Tanggal rekomendasi penerbitan sertifikat BNSP            |
| created_at / updated_at | timestamp             |                                                           |

---

## 10. Sertifikat

### `certificates`

| Kolom                   | Tipe                           | Keterangan                                                                        |
| ----------------------- | ------------------------------ | --------------------------------------------------------------------------------- |
| id                      | bigint PK                      |                                                                                   |
| certificate_number      | string(60) unique              | Nomor resmi                                                                       |
| verification_token      | string(32) unique              | Token acak untuk URL QR publik — **bukan** id berurutan                           |
| user_id                 | FK users                       | Pemegang                                                                          |
| enrollment_id           | FK enrollments nullable        |                                                                                   |
| course_enrollment_id    | FK course_enrollments nullable | Untuk sertifikat kelas online murni                                               |
| training_scheme_id      | FK training_schemes nullable   |                                                                                   |
| type                    | enum                           | `pelatihan` · `kompetensi`                                                        |
| issuer                  | enum                           | `kita` · `lsp` · `kemnaker` · `migas`                                             |
| issuer_name             | string(180) nullable           | Nama LSP/instansi penerbit                                                        |
| holder_name             | string(180)                    | Disalin saat terbit — nama di sertifikat tidak boleh berubah bila user ganti nama |
| holder_nik              | string(16) nullable            | Disalin saat terbit                                                               |
| scheme_name             | string(200)                    | Disalin saat terbit                                                               |
| issued_at               | date                           |                                                                                   |
| valid_until             | date nullable                  | Null = berlaku selamanya                                                          |
| file_path               | string nullable                | PDF hasil generate                                                                |
| status                  | enum                           | `draft` · `issued` · `revoked` · `expired`                                        |
| revoked_at              | timestamp nullable             |                                                                                   |
| revocation_reason       | string(250) nullable           |                                                                                   |
| issued_by               | FK users nullable              |                                                                                   |
| created_at / updated_at | timestamp                      |                                                                                   |

**Indeks:** `certificate_number` (unique), `verification_token` (unique), `user_id`, `status`

> **Keputusan desain penting:** `holder_name`, `holder_nik`, dan `scheme_name` sengaja **diduplikasi** dari tabel induknya. Sertifikat adalah dokumen hukum — isinya harus mencerminkan keadaan saat diterbitkan, bukan ikut berubah ketika data master diedit.

---

## 11. Konten & Pemasaran

### `post_categories`

| Kolom       | Tipe               |
| ----------- | ------------------ |
| id          | bigint PK          |
| name        | string(120)        |
| slug        | string(130) unique |
| description | text nullable      |
| sort_order  | smallint           |

### `posts`

| Kolom                   | Tipe                        | Keterangan                                       |
| ----------------------- | --------------------------- | ------------------------------------------------ |
| id                      | bigint PK                   |                                                  |
| post_category_id        | FK post_categories nullable |                                                  |
| author_id               | FK users                    |                                                  |
| title                   | string(220)                 |                                                  |
| slug                    | string(230) unique          |                                                  |
| excerpt                 | string(400) nullable        |                                                  |
| content                 | longtext                    |                                                  |
| cover_path              | string nullable             |                                                  |
| status                  | enum                        | `draft` · `scheduled` · `published` · `archived` |
| published_at            | datetime nullable           |                                                  |
| views_count             | integer                     | Default 0                                        |
| reading_minutes         | tinyint nullable            |                                                  |
| meta_title              | string(180) nullable        |                                                  |
| meta_description        | string(300) nullable        |                                                  |
| is_featured             | boolean                     |                                                  |
| created_at / updated_at | timestamp                   |                                                  |
| deleted_at              | timestamp nullable          | _soft delete_                                    |

**Indeks:** `status + published_at`, `post_category_id`, `slug` (unique)

### `tags` + `post_tag`

| `tags` | Tipe              |
| ------ | ----------------- |
| id     | bigint PK         |
| name   | string(80)        |
| slug   | string(90) unique |

| `post_tag` | Tipe     |
| ---------- | -------- |
| post_id    | FK posts |
| tag_id     | FK tags  |

_PK gabungan `(post_id, tag_id)`_

### `events`

Seminar, workshop, webinar, gathering.

| Kolom                   | Tipe                 | Keterangan                                                   |
| ----------------------- | -------------------- | ------------------------------------------------------------ |
| id                      | bigint PK            |                                                              |
| title                   | string(220)          |                                                              |
| slug                    | string(230) unique   |                                                              |
| type                    | enum                 | `seminar` · `workshop` · `webinar` · `gathering`             |
| description             | longtext nullable    |                                                              |
| cover_path              | string nullable      |                                                              |
| delivery_mode           | enum                 | `offline` · `online` · `hybrid`                              |
| location_name           | string(180) nullable |                                                              |
| address                 | text nullable        |                                                              |
| maps_url                | string nullable      |                                                              |
| online_url              | string nullable      |                                                              |
| starts_at               | datetime             |                                                              |
| ends_at                 | datetime             |                                                              |
| registration_closes_at  | datetime nullable    |                                                              |
| quota                   | smallint nullable    | Null = tanpa batas                                           |
| price                   | decimal(12,2)        | 0 = gratis                                                   |
| speakers                | json nullable        | Array objek `{name, title, photo_path, bio}`                 |
| status                  | enum                 | `draft` · `published` · `closed` · `completed` · `cancelled` |
| created_by              | FK users nullable    |                                                              |
| created_at / updated_at | timestamp            |                                                              |

### `event_registrations`

| Kolom                   | Tipe                 | Keterangan                                            |
| ----------------------- | -------------------- | ----------------------------------------------------- |
| id                      | bigint PK            |                                                       |
| event_id                | FK events            | cascade delete                                        |
| user_id                 | FK users nullable    | Null bila mendaftar sebagai tamu                      |
| ticket_code             | string(20) unique    | Dipakai untuk QR check-in                             |
| name                    | string(150)          |                                                       |
| email                   | string(180)          |                                                       |
| phone                   | string(25) nullable  |                                                       |
| company_name            | string(180) nullable |                                                       |
| job_title               | string(120) nullable |                                                       |
| status                  | enum                 | `registered` · `confirmed` · `attended` · `cancelled` |
| payment_id              | FK payments nullable | Untuk event berbayar                                  |
| checked_in_at           | datetime nullable    |                                                       |
| created_at / updated_at | timestamp            |                                                       |

_Unique gabungan `(event_id, email)`_

### `testimonials`

| Kolom              | Tipe                         | Keterangan |
| ------------------ | ---------------------------- | ---------- |
| id                 | bigint PK                    |            |
| user_id            | FK users nullable            |            |
| training_scheme_id | FK training_schemes nullable |            |
| name               | string(150)                  |            |
| job_title          | string(120) nullable         |            |
| company_name       | string(180) nullable         |            |
| photo_path         | string nullable              |            |
| content            | text                         |            |
| rating             | tinyint nullable             | 1–5        |
| is_published       | boolean                      |            |
| sort_order         | smallint                     |            |

### `partners`

Mitra LSP, LPK, dan klien korporat yang ditampilkan publik.

| Kolom          | Tipe                | Keterangan                               |
| -------------- | ------------------- | ---------------------------------------- |
| id             | bigint PK           |                                          |
| name           | string(200)         |                                          |
| type           | enum                | `lsp` · `lpk` · `corporate` · `instansi` |
| logo_path      | string nullable     |                                          |
| website        | string nullable     |                                          |
| description    | text nullable       |                                          |
| mou_number     | string(80) nullable |                                          |
| mou_signed_at  | date nullable       |                                          |
| mou_expires_at | date nullable       |                                          |
| mou_scope      | text nullable       | Ruang lingkup kerja sama                 |
| is_published   | boolean             |                                          |
| sort_order     | smallint            |                                          |

### `faqs`

| Kolom        | Tipe                                                        |
| ------------ | ----------------------------------------------------------- |
| id           | bigint PK                                                   |
| group        | string(60) — mis. `pendaftaran`, `pembayaran`, `sertifikat` |
| question     | string(300)                                                 |
| answer       | text                                                        |
| sort_order   | smallint                                                    |
| is_published | boolean                                                     |

### `pages`

Halaman statis yang dikelola admin (Tentang Kami, Legalitas, Kebijakan Privasi, Syarat & Ketentuan).

| Kolom            | Tipe                       |
| ---------------- | -------------------------- |
| id               | bigint PK                  |
| title            | string(200)                |
| slug             | string(210) unique         |
| content          | longtext                   |
| meta_title       | string(180) nullable       |
| meta_description | string(300) nullable       |
| status           | enum `draft` · `published` |

### `contact_messages`

| Kolom      | Tipe                                         |
| ---------- | -------------------------------------------- |
| id         | bigint PK                                    |
| name       | string(150)                                  |
| email      | string(180)                                  |
| phone      | string(25) nullable                          |
| subject    | string(200) nullable                         |
| message    | text                                         |
| status     | enum `new` · `read` · `replied` · `archived` |
| handled_by | FK users nullable                            |
| replied_at | timestamp nullable                           |

---

## 12. Program Afiliasi

Mitra yang mengirim pendaftar lewat tautan ber-kode, lalu menerima komisi setelah pembayarannya lunas dan melewati masa tahan.

### `affiliates`

| Kolom                   | Tipe              | Keterangan                                          |
| ----------------------- | ----------------- | --------------------------------------------------- |
| id                      | bigint PK         |                                                     |
| user_id                 | FK users          | cascade delete — afiliat selalu punya akun          |
| code                    | string            | Kode pada tautan, mis. `/?ref=KITA01`               |
| business_name           | string nullable   |                                                     |
| commission_rate         | decimal nullable  | Tarif khusus afiliat ini; kosong = pakai tarif umum |
| status                  | enum              | `active` · `suspended` — default `active`           |
| npwp                    | text nullable     | **Sensitif**, terenkripsi                           |
| bank_name               | string nullable   |                                                     |
| bank_account_number     | text nullable     | **Sensitif**, terenkripsi                           |
| bank_account_holder     | string nullable   |                                                     |
| notes                   | text nullable     | Catatan internal                                    |
| approved_by             | FK users nullable | set null on delete                                  |
| created_at / updated_at | timestamp         |                                                     |

### `affiliate_clicks`

Satu baris per kunjungan unik lewat tautan afiliasi.

| Kolom        | Tipe          | Keterangan                                  |
| ------------ | ------------- | ------------------------------------------- |
| id           | bigint PK     |                                             |
| affiliate_id | FK affiliates | cascade delete                              |
| landing_path | string        | Halaman yang dituju tautan                  |
| source       | string        | Asal kedatangan — default `langsung`        |
| device       | string        | `ponsel` · `tablet` · `desktop` · `lainnya` |
| visitor_hash | string        | Penanda peramban, **bukan** alamat IP       |
| created_at   | timestamp     |                                             |

**Mengapa `visitor_hash`, bukan IP.** Satu kantor di balik satu NAT tampak sebagai satu pengunjung bila dihitung dari IP, sementara satu orang di jaringan seluler tampak sebagai banyak. Penanda peramban juga membuat memuat ulang halaman tidak terhitung sebagai klik baru.

### `affiliate_referrals`

Atribusi: pendaftaran atau pendaftaran acara yang lahir dari seorang afiliat.

| Kolom                   | Tipe            | Keterangan                                  |
| ----------------------- | --------------- | ------------------------------------------- |
| id                      | bigint PK       |                                             |
| affiliate_id            | FK affiliates   | cascade delete                              |
| referrable_type         | string          | Morf: `Enrollment` atau `EventRegistration` |
| referrable_id           | bigint          |                                             |
| landing_path            | string nullable |                                             |
| attributed_at           | datetime        | Saat atribusi dikunci                       |
| created_at / updated_at | timestamp       |                                             |

### `affiliate_commission_rates`

Tarif komisi per objek. `affiliate_id` kosong berarti tarif umum yang berlaku bagi semua afiliat.

| Kolom                   | Tipe                   | Keterangan                     |
| ----------------------- | ---------------------- | ------------------------------ |
| id                      | bigint PK              |                                |
| affiliate_id            | FK affiliates nullable | Kosong = tarif umum            |
| commissionable_type     | string                 | Morf: skema, batch, atau acara |
| commissionable_id       | bigint                 |                                |
| rate                    | decimal                | Persen                         |
| created_at / updated_at | timestamp              |                                |

### `affiliate_commissions`

| Kolom                   | Tipe                          | Keterangan                                    |
| ----------------------- | ----------------------------- | --------------------------------------------- |
| id                      | bigint PK                     |                                               |
| affiliate_id            | FK affiliates                 | cascade delete                                |
| affiliate_referral_id   | FK affiliate_referrals        | cascade delete                                |
| commissionable_type     | string nullable               | Morf                                          |
| commissionable_id       | bigint nullable               |                                               |
| base_amount             | decimal                       | Nominal yang dikomisikan                      |
| rate                    | decimal                       | Tarif yang dipakai, disalin saat komisi lahir |
| amount                  | decimal                       | `base_amount × rate`                          |
| status                  | enum                          | `pending` · `matured` · `paid` · `cancelled`  |
| matures_at              | datetime                      | Akhir masa tahan                              |
| cancelled_reason        | string nullable               |                                               |
| affiliate_payout_id     | FK affiliate_payouts nullable | set null on delete                            |
| created_at / updated_at | timestamp                     |                                               |

**Mengapa `rate` disalin.** Alasannya sama dengan `enrollments.price`: menghitung ulang dari tarif yang berlaku hari ini akan diam-diam mengubah komisi yang sudah dijanjikan.

**Mengapa ada masa tahan.** Pembayaran dapat dikembalikan, dan pendaftaran dapat dibatalkan, berminggu-minggu setelah lunas. Komisi yang langsung dapat dicairkan berarti uang keluar untuk pendaftaran yang kemudian batal.

### `affiliate_payouts`

| Kolom                   | Tipe              | Keterangan                                     |
| ----------------------- | ----------------- | ---------------------------------------------- |
| id                      | bigint PK         |                                                |
| affiliate_id            | FK affiliates     | cascade delete                                 |
| reference               | string            | Nomor pencairan                                |
| gross_amount            | decimal           |                                                |
| tax_amount              | decimal           | Default 0                                      |
| net_amount              | decimal           | `gross_amount - tax_amount`                    |
| status                  | enum              | `requested` · `approved` · `paid` · `rejected` |
| bank_name               | string nullable   | Disalin dari afiliat saat pencairan diminta    |
| bank_account_number     | text nullable     | **Sensitif**, terenkripsi                      |
| bank_account_holder     | string nullable   |                                                |
| proof_path              | string nullable   | Bukti transfer, disk privat                    |
| notes                   | text nullable     |                                                |
| requested_at            | datetime          |                                                |
| processed_at            | datetime nullable |                                                |
| processed_by            | FK users nullable | set null on delete                             |
| created_at / updated_at | timestamp         |                                                |

**Rekening disalin ke baris pencairan.** Afiliat boleh mengganti nomor rekeningnya kapan saja; pencairan yang sudah terjadi harus tetap mencatat ke mana uangnya benar-benar dikirim.

---

## 13. Sistem

### `settings`

Konfigurasi key-value untuk data yang bisa diubah admin tanpa deploy ulang.

| Kolom | Tipe                 | Keterangan                                                                                         |
| ----- | -------------------- | -------------------------------------------------------------------------------------------------- |
| id    | bigint PK            |                                                                                                    |
| group | string(50)           | `affiliate` · `certificate` · `company` · `contact` · `integration` · `payment` · `seo` · `social` |
| key   | string(100) unique   | Mis. `company.nib`, `payment.bank_account_number`                                                  |
| value | text nullable        |                                                                                                    |
| type  | enum                 | `string` · `text` · `number` · `boolean` · `json` · `file`                                         |
| label | string(180) nullable |                                                                                                    |

**Terisi awal dari company profile:** nama perusahaan, SK AHU, NIB, NPWP, alamat, email, Instagram, ketiga nomor kontak, dan rekening BRI.

**Penyemai tidak pernah menimpa nilai yang sudah ada.** Menjalankan ulang `SettingSeeder` — yang terjadi pada setiap deploy yang menyertakan `db:seed` — hanya menyegarkan label, tipe, dan grupnya. Tanpa penjagaan ini, satu kali seed mengembalikan seluruh konfigurasi produksi ke nilai bawaan, termasuk kredensial yang baru diisi.

**Rahasia disimpan terenkripsi.** Kunci API Duitku, kirim.id, dan WaSend masuk lewat `SettingStore::setSecret()` dan tidak pernah dikirim kembali ke antarmuka; halaman pengaturan hanya memberitahu bahwa nilainya sudah tersimpan. Mengirim formulir dengan kolom rahasia kosong berarti _pertahankan yang lama_, bukan _kosongkan_.

### `activity_logs`

Jejak audit untuk tindakan sensitif.

| Kolom        | Tipe                 | Keterangan                                     |
| ------------ | -------------------- | ---------------------------------------------- |
| id           | bigint PK            |                                                |
| user_id      | FK users nullable    |                                                |
| action       | string(80)           | Mis. `payment.verified`, `certificate.revoked` |
| subject_type | string nullable      | Morf                                           |
| subject_id   | bigint nullable      |                                                |
| description  | string(300) nullable |                                                |
| properties   | json nullable        | Nilai sebelum/sesudah                          |
| ip_address   | string(45) nullable  |                                                |
| user_agent   | string(300) nullable |                                                |
| created_at   | timestamp            |                                                |

**Indeks:** `user_id`, `subject_type + subject_id`, `action`, `created_at`

### `email_messages`

Catatan setiap email yang dikirim lewat kirim.id, dengan status kirimnya.

| Kolom                   | Tipe              | Keterangan                                                       |
| ----------------------- | ----------------- | ---------------------------------------------------------------- |
| id                      | bigint PK         |                                                                  |
| message_id              | string nullable   | ID pesan di kirim.id — **inilah** yang dipakai menanyakan status |
| to                      | string            |                                                                  |
| subject                 | string            |                                                                  |
| purpose                 | string nullable   | Mis. `verifikasi`, `tagihan`, `pengingat`                        |
| related_type            | string nullable   | Morf ke pendaftaran, tagihan, dan seterusnya                     |
| related_id              | bigint nullable   |                                                                  |
| status                  | enum              | `queued` · `sent` · `delivered` · `bounced` · `complained`       |
| delivered_at            | datetime nullable |                                                                  |
| bounced_at              | datetime nullable |                                                                  |
| bounce_reason           | string nullable   |                                                                  |
| complained_at           | datetime nullable |                                                                  |
| created_at / updated_at | timestamp         |                                                                  |

**Statusnya disamakan ulang tiap jam.** Webhook kirim.id dapat hilang — jaringan putus, aplikasi sedang di-deploy — dan pesan yang sebenarnya sudah sampai tertinggal berstatus `sent` selamanya. Sebuah perintah terjadwal menanyakan ulang pesan yang tertinggal lewat `GET /messages/{message_id}` dan menyamakan statusnya.

### `whatsapp_messages`

Setara `email_messages` untuk kanal WhatsApp lewat WaSend.

| Kolom                   | Tipe              | Keterangan                                                |
| ----------------------- | ----------------- | --------------------------------------------------------- |
| id                      | bigint PK         |                                                           |
| to                      | string            | Nomor tujuan                                              |
| purpose                 | string nullable   | Mis. `kode_masuk`, `tagihan`, `lunas`, `pengingat_berkas` |
| provider_message_id     | string nullable   |                                                           |
| status                  | enum              | `queued` · `sent` · `delivered` · `failed`                |
| failure_reason          | string nullable   |                                                           |
| idempotency_key         | string nullable   | Mencegah satu pesan terkirim dua kali                     |
| related_type            | string nullable   | Morf                                                      |
| related_id              | bigint nullable   |                                                           |
| delivered_at            | datetime nullable |                                                           |
| created_at / updated_at | timestamp         |                                                           |

### `webhook_events`

Log mentah setiap webhook masuk — kirim.id maupun WaSend. Setara `payment_callbacks` bagi gateway pembayaran: menjaga idempotensi dan menyediakan jejak saat sebuah pesan dipersoalkan.

| Kolom        | Tipe              | Keterangan                            |
| ------------ | ----------------- | ------------------------------------- |
| id           | bigint PK         |                                       |
| provider     | string            | `kirim` · `wasend`                    |
| event        | string nullable   | Nama peristiwa                        |
| external_id  | string nullable   |                                       |
| payload      | text              | Isi permintaan apa adanya             |
| ip_address   | string nullable   |                                       |
| status       | string            | `received` · `processed` · `rejected` |
| processed_at | datetime nullable |                                       |
| created_at   | timestamp         |                                       |

**Tanda tangan yang ditolak tetap dicatat,** dengan `status = rejected`. Webhook yang diam-diam dibuang berarti serangan maupun salah konfigurasi sama-sama tidak meninggalkan gejala apa pun.

### Tabel bawaan Laravel

`cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `sessions`, `password_reset_tokens`, `passkeys`.

---

## 14. Daftar Enum

Semua enum di bawah diimplementasikan sebagai **PHP backed enum** di `app/Modules/{Modul}/Enums/`, bukan string lepas. Masing-masing tinggal di modul pemiliknya — `PaymentStatus` di Billing, `BatchStatus` di Scheduling — sehingga batas antarmodul terbaca dari lokasi berkasnya.

| Enum                      | Nilai                                                                                                    |
| ------------------------- | -------------------------------------------------------------------------------------------------------- |
| `UserRole`                | owner, staff, mentor, participant                                                                        |
| `DeliveryMode`            | offline, online, hybrid                                                                                  |
| `BatchStatus`             | draft, open, closed, running, completed, cancelled                                                       |
| `SessionType`             | teori, praktik, asesmen, pembukaan, penutupan                                                            |
| `BatchMentorRole`         | lead, assistant, assessor                                                                                |
| `EnrollmentStatus`        | draft, pending_documents, pending_payment, paid, verified, active, completed, cancelled, refunded        |
| `EnrollmentSource`        | public, corporate, manual                                                                                |
| `DocumentType`            | ktp, ijazah, pas_foto, cv, surat_pengalaman, surat_keterangan_sehat, npwp, sertifikat_pendukung, lainnya |
| `ReviewStatus`            | pending, approved, rejected                                                                              |
| `PaymentProvider`         | manual, duitku                                                                                           |
| `PaymentStatus`           | pending, paid, expired, failed, refunded, cancelled                                                      |
| `CallbackStatus`          | received, processed, ignored_duplicate, rejected_invalid                                                 |
| `InquiryStatus`           | new, contacted, quoted, negotiating, won, lost                                                           |
| `LessonType`              | video, text, pdf, link, live                                                                             |
| `CourseAccessType`        | enrolled_only, purchasable, free                                                                         |
| `QuizType`                | pre_test, quiz, post_test                                                                                |
| `QuestionType`            | single_choice, multiple_choice, true_false, essay                                                        |
| `AttendanceStatus`        | present, late, absent, excused                                                                           |
| `AssessmentResult`        | pending, kompeten, belum_kompeten                                                                        |
| `AssessmentMethod`        | tatap_muka, sjj                                                                                          |
| `CertificateType`         | pelatihan, kompetensi                                                                                    |
| `CertificateStatus`       | draft, issued, revoked, expired                                                                          |
| `PublishStatus`           | draft, scheduled, published, archived                                                                    |
| `EventType`               | seminar, workshop, webinar, gathering                                                                    |
| `EventRegistrationStatus` | registered, confirmed, attended, cancelled                                                               |
| `EventStatus`             | draft, published, cancelled, completed                                                                   |
| `PostType`                | teks, video                                                                                              |
| `VideoProvider`           | youtube, vimeo, drive, berkas                                                                            |
| `EmailStatus`             | queued, sent, delivered, bounced, complained                                                             |
| `WhatsAppStatus`          | queued, sent, delivered, failed                                                                          |
| `MessageStatus`           | baru, dibaca, dibalas, diarsipkan                                                                        |
| `SupportedLocale`         | id, en                                                                                                   |
| `AffiliateStatus`         | active, suspended                                                                                        |
| `CommissionStatus`        | pending, matured, paid, cancelled                                                                        |
| `PayoutStatus`            | requested, approved, paid, rejected                                                                      |
| `CertificateIssuer`       | Penerbit yang tercetak di sertifikat                                                                     |
| `AssessmentType`          | Jenis asesmen                                                                                            |
| `AttendanceMethod`        | Cara presensi dicatat                                                                                    |
| `CourseLevel`             | Tingkat kesulitan kelas                                                                                  |
| `LessonProgressStatus`    | in_progress, completed                                                                                   |
| `Gender`                  | male, female                                                                                             |
| `LastEducation`           | sd, smp, sma_smk, d1, d2, d3, d4_s1, s2, s3                                                              |

> **`CertificationBody` sudah bukan enum.** Lembaga sertifikasi kini sebuah tabel yang dikelola dari halaman admin; lihat `certification_bodies` di §3.

---

## 15. Catatan Desain

**Mengapa `price` disalin ke `enrollments`.** Harga batch bisa berubah (early bird berakhir, kenaikan harga). Pendaftaran yang sudah masuk harus mengunci harga saat itu. Menghitung ulang dari `batches.price` akan diam-diam mengubah tagihan peserta lama.

**Mengapa `payments` polimorfik.** Pendaftaran pelatihan dan pendaftaran event sama-sama butuh pembayaran dengan alur identik. Satu tabel `payments` menghindari duplikasi logika gateway.

**Mengapa `verification_token` terpisah dari `certificate_number`.** Nomor sertifikat biasanya berurutan dan bisa ditebak. Jika URL verifikasi memakai nomor itu, orang bisa memanen seluruh basis data sertifikat dengan iterasi sederhana. Token acak 32 karakter mencegahnya, sementara nomor sertifikat tetap bisa dicari lewat form (dengan rate limit).

**Mengapa berkas peserta tidak di `public/`.** Pindaian KTP dan ijazah adalah data pribadi menurut UU PDP. Disk `public` Laravel membuat berkas dapat diakses siapa pun yang tahu URL-nya. Seluruh berkas peserta masuk disk `private` dan disajikan lewat controller yang memeriksa Policy.

**Mengapa `activity_logs` ditulis sendiri, bukan pakai paket.** Kebutuhannya sempit — hanya beberapa tindakan sensitif, bukan seluruh perubahan model. Satu tabel sederhana lebih mudah di-query untuk laporan audit dibanding struktur generik.

**Mengapa pesan email dan WhatsApp punya tabelnya sendiri.** Keduanya adalah janji kepada peserta — "tagihan sudah dikirim", "pengingat sudah sampai" — dan tanpa catatan, satu-satunya cara menjawab "apakah saya sudah dikirimi?" adalah bertanya kepada penyedia lewat dasbor mereka. Yang dicatat bukan isinya, melainkan tujuan, maksud, dan nasibnya.

**Mengapa `payment_callbacks` dan `webhook_events` tidak disatukan.** Keduanya memang log webhook, tetapi yang satu menentukan uang berpindah tangan dan punya kolom yang hanya bermakna bagi gateway pembayaran — `merchant_order_id`, `is_signature_valid`, keterkaitan dengan `payments`. Menyatukannya berarti setengah kolomnya selalu kosong di setiap baris.

**Soft delete dipakai terbatas** hanya pada `users`, `training_schemes`, `batches`, `courses`, dan `posts` — entitas yang punya riwayat transaksi dan tidak boleh hilang. Tabel transaksional seperti `enrollments` dan `payments` **tidak** dihapus, melainkan diubah statusnya menjadi `cancelled`.
