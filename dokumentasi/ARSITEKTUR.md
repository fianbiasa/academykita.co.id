# ARSITEKTUR — academykita.co.id

|                    |                                                  |
| ------------------ | ------------------------------------------------ |
| **Versi**          | 1.0                                              |
| **Tanggal**        | 29 November 2026                                 |
| **Lingkungan dev** | Laravel Herd (macOS) — `http://academykita.test` |

---

## 1. Tumpukan Teknologi

Versi berikut **terverifikasi** dari instalasi yang ada, bukan asumsi.

### Backend

| Komponen          | Versi       | Catatan                                           |
| ----------------- | ----------- | ------------------------------------------------- |
| PHP               | 8.4.28      | Memakai property promotion, backed enum, readonly |
| Laravel Framework | 13.44.1     |                                                   |
| Inertia Laravel   | ^3.0        | Adapter sisi server                               |
| Laravel Fortify   | ^1.37       | Autentikasi, 2FA, passkey                         |
| Laravel Wayfinder | ^0.1.14     | Membuat fungsi TypeScript dari route Laravel      |
| Laravel Chisel    | ^0.1.0      |                                                   |
| Laravel Boost     | ^2.2 (dev)  | MCP server untuk bantuan pengembangan             |
| Larastan          | ^3.9 (dev)  | Analisis statis                                   |
| Laravel Pint      | ^1.27 (dev) | Formatter kode                                    |
| PHPUnit           | ^12.5 (dev) | Kerangka pengujian                                |

### Frontend

| Komponen                                  | Versi         | Catatan                                             |
| ----------------------------------------- | ------------- | --------------------------------------------------- |
| React                                     | 19.2          |                                                     |
| TypeScript                                | 5.7+          |                                                     |
| Inertia React                             | ^3.0          |                                                     |
| Tailwind CSS                              | 4.x           | Konfigurasi CSS-first lewat `@theme`                |
| Radix UI                                  | berbagai      | Primitif aksesibel (dialog, select, dropdown, dsb.) |
| Lucide React                              | ^0.475        | Ikon                                                |
| Sonner                                    | ^2.0          | Notifikasi toast                                    |
| Vite                                      | vite-plus 8.3 | Bundler                                             |
| class-variance-authority + tailwind-merge |               | Varian komponen                                     |

### Basis Data & Infrastruktur

|                    | Pengembangan       | Produksi (usulan)                  |
| ------------------ | ------------------ | ---------------------------------- |
| Basis data         | SQLite             | MySQL 8                            |
| Antrean            | `database`         | `database` → Redis bila beban naik |
| Cache              | `database`         | Redis                              |
| Sesi               | `database`         | Redis                              |
| Penyimpanan berkas | `local` + `public` | `local` (privat) + `public` (aset) |
| Email              | `log`              | SMTP (usulan: Mailtrap/Resend/SES) |

> **Keputusan tertunda:** platform hosting produksi (Laravel Cloud / VPS / shared hosting) — lihat PRD §7. Pilihan ini memengaruhi strategi antrean dan penyimpanan berkas, jadi tidak diputuskan sepihak di sini.

---

## 2. Gambaran Arsitektur

Aplikasi monolit Laravel dengan Inertia sebagai jembatan ke React. **Tidak ada API terpisah** dan tidak ada state management sisi klien yang rumit — Inertia memindahkan data langsung dari controller ke props komponen.

```
┌─────────────────────────────────────────────────────────────┐
│  Peramban                                                    │
│  React 19 + TypeScript + Tailwind 4                          │
│  Inertia Router  ←─ fungsi route dari Wayfinder (typed)      │
└────────────────────────┬────────────────────────────────────┘
                         │ kunjungan Inertia (XHR, JSON)
┌────────────────────────┴────────────────────────────────────┐
│  Laravel 13                                                  │
│                                                              │
│  Routes ──► Middleware ──► Controller ──► Action/Service     │
│                 │                             │              │
│           role, auth,                   Model (Eloquent)     │
│           verified,                           │              │
│           signed                        Policy (otorisasi)   │
│                                               │              │
│                                         Event ──► Listener   │
│                                               └──► Job (antrean)
└────────────────────────┬────────────────────────────────────┘
                         │
         ┌───────────────┼───────────────┬──────────────┐
         │               │               │              │
     Basis Data    Penyimpanan      Duitku API      SMTP
     (SQLite/      (private +       (POP)
      MySQL)        public)
```

### Prinsip yang dipegang

1. **Batas modul dijaga mesin, bukan niat.** Lintas modul hanya lewat Contract (baca) dan Event (tulis), ditegakkan architecture test.
2. **Controller tipis.** Controller memvalidasi, mendelegasikan, lalu merender. Logika bisnis apa pun yang lebih dari beberapa baris pindah ke kelas Action.
3. **Otorisasi lewat Policy, selalu.** Tidak ada pengecekan `if ($user->role === 'staff')` yang tersebar di controller.
4. **Enum, bukan string lepas.** Setiap kolom berstatus memakai PHP backed enum.
5. **Form Request untuk validasi.** Tidak ada `$request->validate()` inline di controller untuk form yang kompleks.
6. **Pekerjaan lambat masuk antrean.** Email, pembuatan PDF, pemrosesan gambar.
7. **Uang dan data pribadi diperlakukan khusus.** Transaksi basis data, penguncian baris, jejak audit, penyimpanan privat.

---

## 3. Struktur Kode — Modular Monolith

### Keputusan

Kode dikelompokkan menurut **domain bisnis**, bukan lapisan teknis. Tiap modul memiliki irisan vertikalnya sendiri: model, controller, action, policy, route, migrasi, dan tes.

Ini **modular monolith pragmatis**, bukan kumpulan paket terpisah:

| Dipakai                                            | Tidak dipakai                     |
| -------------------------------------------------- | --------------------------------- |
| Satu `composer.json`                               | Paket Composer per modul          |
| Satu basis data                                    | Basis data per modul              |
| Foreign key lintas modul diperbolehkan             | Komunikasi antar modul lewat HTTP |
| Migrasi berjalan bersama dalam satu urutan         | Versi & rilis terpisah per modul  |
| Modul = batas namespace + folder + ServiceProvider | Isolasi runtime                   |

Alasannya: aplikasi ini satu deployment, satu tim, satu basis data. Isolasi yang lebih keras dari ini menambah ongkos pemeliharaan tanpa manfaat yang sepadan.

### Hasil verifikasi

Tiga asumsi berisiko sudah diuji langsung pada proyek ini, bukan diperkirakan:

| Yang diuji                                    | Hasil                                                                                                                                                                  |
| --------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Autoload `App\Modules\*`                      | ✅ Berjalan tanpa mengubah `composer.json` — PSR-4 `App\` → `app/` sudah mencakupnya                                                                                   |
| Pendaftaran route lewat ServiceProvider modul | ✅ `php artisan route:list` menampilkan route modul dengan benar                                                                                                       |
| Wayfinder terhadap namespace modul            | ✅ Berjalan. Bentuk _action_ mengikuti namespace (`@/actions/App/Modules/Catalog/Http/Controllers/...`), tetapi bentuk **named route tetap datar**: `@/routes/schemes` |

> **Konvensi yang mengikat:** di sisi React, **selalu impor bentuk named route** (`@/routes/*`), bukan bentuk action (`@/actions/*`). Bentuk named route tidak ikut bersarang mengikuti kedalaman modul, sehingga memindahkan sebuah controller antar modul tidak merusak satu pun impor di frontend.

### Peta Modul

```
app/
├── Modules/
│   ├── Shared/          Kernel: model User, enum lintas modul, base class, trait
│   ├── Catalog/         TrainingField, TrainingScheme, SchemeUnit
│   ├── Scheduling/      Batch, BatchSession, batch_mentors
│   ├── Enrollment/      Enrollment, EnrollmentDocument, Attendance
│   ├── Billing/         Payment, PaymentProof, PaymentCallback, gateway
│   ├── Learning/        Course, CourseModule, Lesson, Quiz, progres
│   ├── Certification/   Assessment, Certificate, verifikasi publik
│   ├── Corporate/       Company, CorporateInquiry
│   ├── Event/           Event, EventRegistration, e-tiket, check-in QR
│   ├── Content/         Post, Page, Faq, Testimonial, Partner
│   └── Platform/        Setting, ActivityLog, audit, notifikasi
└── Providers/           AppServiceProvider, FortifyServiceProvider, ModuleServiceProvider
```

### Anatomi Sebuah Modul

Setiap modul mengikuti bentuk yang sama. Contoh `Billing` — modul paling sensitif karena menangani uang:

```
app/Modules/Billing/
├── BillingServiceProvider.php      Mendaftarkan route, migrasi, binding, policy
├── Contracts/                      API PUBLIK modul — satu-satunya yang boleh
│   ├── PaymentCreator.php          dipanggil modul lain
│   └── PaymentGateway.php
├── Models/
│   ├── Payment.php
│   ├── PaymentProof.php
│   └── PaymentCallback.php
├── Enums/
│   ├── PaymentProvider.php
│   ├── PaymentStatus.php
│   └── CallbackStatus.php
├── Actions/
│   ├── CreatePayment.php
│   ├── HandlePaymentCallback.php
│   ├── VerifyManualPayment.php
│   └── RefundPayment.php
├── Services/
│   ├── DuitkuGateway.php
│   ├── ManualTransferGateway.php
│   └── PaymentGatewayManager.php
├── Http/
│   ├── Controllers/
│   │   ├── Participant/PaymentController.php
│   │   ├── Admin/PaymentVerificationController.php
│   │   └── Webhook/DuitkuCallbackController.php
│   └── Requests/
├── Policies/PaymentPolicy.php
├── Events/
│   ├── PaymentSucceeded.php        Dikonsumsi Enrollment & Learning
│   └── PaymentRefunded.php
├── Listeners/
├── Jobs/SyncPaymentStatus.php
├── Notifications/
├── Database/
│   ├── Migrations/
│   └── Factories/
├── Routes/
│   ├── web.php
│   └── webhook.php
└── Tests/
    ├── Feature/
    └── Unit/
```

### Aturan Batas Antar Modul

Tiga aturan yang membuat modul benar-benar jadi modul, bukan sekadar folder:

**1. Membaca lintas modul — lewat Contract.**
Modul lain tidak memanggil `Billing\Models\Payment` secara langsung. Mereka memanggil `Billing\Contracts\PaymentCreator`, yang di-bind di `BillingServiceProvider`. Implementasinya boleh berubah tanpa menyentuh pemanggilnya.

**1b. Model boleh diimpor lintas modul, perilaku tidak.**
Relasi Eloquent membutuhkan kelas modelnya — `belongsTo(TrainingScheme::class)` tidak bisa memakai interface. Karena itu `Models/` sebuah modul boleh diimpor modul yang berhak bergantung padanya, sedangkan `Actions/` dan `Services/` hanya lewat `Contracts/`. Aturan ini semula lebih ketat (Contracts untuk segalanya) dan diperlunak setelah architecture test menunjukkan bahwa aturan lama membuat relasi antar modul mustahil ditulis.

**2. Menulis lintas modul — lewat Event.**
Ketika pembayaran lunas, `Billing` tidak mengubah `Enrollment`. Ia memancarkan `PaymentSucceeded`. Modul `Enrollment` mendengarkan dan mengurus dirinya sendiri. Arah ketergantungan tetap satu arah, dan kelak modul baru bisa ikut mendengarkan tanpa mengubah `Billing`.

**3. Semua modul boleh bergantung pada `Shared` dan `Platform`. Keduanya tidak boleh bergantung pada modul domain mana pun.**
`Shared` adalah kernel (model `User`, enum lintas modul). `Platform` adalah infrastruktur lintas domain: pengaturan sistem, penyimpanan media, audit. Karena keduanya tidak menyentuh modul domain, tidak mungkin timbul dependensi melingkar. Aturan Contracts tetap berlaku untuk `Platform`: perilakunya diakses lewat `Platform\Contracts\SettingStore` dan `Platform\Contracts\MediaStorage`, bukan kelas implementasinya.

**Ketergantungan yang diperbolehkan:**

```
Shared          ← (tidak bergantung pada apa pun)
  ↑
Catalog         ← Shared
Scheduling      ← Shared, Catalog
Enrollment      ← Shared, Catalog, Scheduling, Corporate, Billing
Billing         ← Shared                        (tidak tahu apa pun soal pelatihan)
Learning        ← Shared, Catalog, Enrollment   (akses kelas lahir dari pendaftaran)
Certification   ← Shared, Enrollment, Catalog
Corporate       ← Shared, Catalog
Event           ← Shared, Catalog, Billing       (tiket berbayar menerbitkan tagihan)
Content         ← Shared, Catalog
Platform        ← Shared
```

**Mengapa `Event` berdiri sendiri, bukan di dalam `Content`.** Rancangan awal menempatkan Event bersama Post dan Page, karena halaman daftar acaranya memang mirip halaman blog. Begitu isinya lengkap, kemiripan itu tinggal sedikit: pendaftaran, kuota, pembayaran, e-tiket QR, presensi di lokasi, ekspor daftar hadir, dan pengumuman massal — tidak satu pun pekerjaan redaksional. Menaruhnya di `Content` berarti menambahkan `Billing` ke daftar izin impor `Content`, dan penjagaan batas modul berlaku **per modul, bukan per kelas**: Post, Page, Faq, Testimonial, dan Partner ikut mendapat izin itu selamanya. Modul tersendiri menjaga `Content` tetap murni redaksional.

**Tidak boleh melingkar.** `Scheduling → Catalog` berarti `Catalog` tidak boleh menyentuh `Scheduling`. Konsekuensinya nyata: halaman katalog yang ingin menampilkan jumlah batch per skema **tidak** memakai `withCount('batches')` — relasi itu akan memaksa `Catalog` mengimpor `Scheduling`. Jumlahnya dihitung lewat kueri agregat terpisah di controller.

### Composition Root

Kode yang memadukan beberapa modul tinggal **di luar** modul, pada composition root:

| Lokasi                                               | Isi                                                                                   |
| ---------------------------------------------------- | ------------------------------------------------------------------------------------- |
| `app/Http/Controllers/Public/`                       | Seluruh controller halaman publik — hampir semuanya membaca dari dua modul atau lebih |
| `app/Http/Controllers/Admin/DashboardController.php` | Ringkasan operasional lintas modul                                                    |
| `app/Http/Middleware/`                               | Middleware lintas modul                                                               |
| `database/seeders/DemoContentSeeder.php`             | Data contoh yang menyentuh empat modul                                                |
| `routes/web.php`                                     | Route publik                                                                          |

Modul tetap memiliki domainnya: model, action, policy, migrasi, dan **CRUD admin** miliknya sendiri (`app/Modules/*/Http/Controllers/Admin/`, `app/Modules/*/Routes/admin.php`).

Tanpa aturan ini, `Content` akan bergantung pada `Catalog`, `Scheduling`, dan `Corporate` hanya karena beranda perlu menampilkan semuanya — dan modularitasnya runtuh. Architecture test menegakkannya: percobaan menaruh seeder lintas-modul di dalam `Content` langsung menggagalkan build.

Perhatikan `Billing` tidak bergantung pada `Enrollment`. Modul pembayaran tidak perlu tahu apa yang sedang dibayar — relasinya polimorfik (`payable_type`), dan komunikasinya lewat event. Dengan begitu `Billing` bisa melayani pendaftaran event tanpa perubahan apa pun.

### Penegakan Batas

Aturan di atas tidak ada artinya kalau tidak ditegakkan mesin. Sebuah **architecture test** menggagalkan build bila dilanggar:

```php
public function test_modules_respect_dependency_boundaries(): void
{
    $allowed = [
        'Catalog' => ['Shared'],
        'Billing' => ['Shared'],
        'Enrollment' => ['Shared', 'Scheduling', 'Catalog'],
        // ...
    ];

    foreach ($allowed as $module => $dependencies) {
        $violations = $this->importsOutsideOf($module, [...$dependencies, $module]);

        $this->assertEmpty($violations, "Modul {$module} mengimpor dari luar batasnya: ".implode(', ', $violations));
    }
}
```

Tes kedua memastikan modul lain hanya menyentuh `Contracts/`, bukan `Models/` milik modul tetangga.

Tanpa dua tes ini, dalam tiga bulan "modul" akan berubah jadi sekadar folder — dan itu yang biasanya terjadi pada proyek modular monolith yang gagal.

### Pendaftaran Modul

`ModuleServiceProvider` memuat seluruh ServiceProvider modul, sehingga `bootstrap/providers.php` tetap pendek:

```php
// app/Providers/ModuleServiceProvider.php
public function register(): void
{
    foreach (self::MODULES as $module) {
        $this->app->register("App\\Modules\\{$module}\\{$module}ServiceProvider");
    }
}
```

Tiap ServiceProvider modul memanggil `loadMigrationsFrom()`, memuat route-nya, mendaftarkan policy, dan mem-binding contract-nya.

> **Urutan migrasi.** Migrasi tersebar di sepuluh folder tetapi tetap berjalan sebagai satu urutan berdasarkan timestamp. Karena ada foreign key lintas modul, penamaan timestamp harus mencerminkan ketergantungan: `Catalog` sebelum `Scheduling`, `Scheduling` sebelum `Enrollment`.

### Yang Tetap di Luar Modul

```
app/
├── Providers/          AppServiceProvider, FortifyServiceProvider, ModuleServiceProvider
└── Http/
    ├── Middleware/     HandleInertiaRequests, EnsureUserHasRole — lintas modul
    └── Kernel          konfigurasi bawaan

database/
├── migrations/         Hanya migrasi bawaan Laravel (users, cache, jobs, sessions)
└── seeders/            DatabaseSeeder sebagai orkestrator; seeder isi ada di modul

routes/
└── web.php             Hanya memuat route modul + route beranda
```

### Struktur Frontend

Frontend mencerminkan modul, tetapi dikelompokkan dulu berdasarkan **siapa yang memakai** — karena yang menentukan layout adalah peran, bukan domain:

```
resources/js/
├── pages/
│   ├── public/
│   │   ├── home.tsx
│   │   ├── schemes/          (Catalog)
│   │   ├── batches/          (Scheduling)
│   │   ├── blog/             (Content)
│   │   ├── events/           (Event)
│   │   └── certificates/     (Certification — verifikasi publik)
│   ├── participant/
│   │   ├── enrollments/      (Enrollment)
│   │   ├── payments/         (Billing)
│   │   ├── courses/          (Learning)
│   │   └── certificates/     (Certification)
│   ├── mentor/
│   ├── admin/
│   ├── auth/                 (bawaan starter kit)
│   └── settings/             (bawaan starter kit)
├── layouts/
│   ├── public-layout.tsx
│   ├── app/  auth/  settings/   (bawaan starter kit)
├── components/
│   ├── ui/                   (bawaan) primitif shadcn-style
│   ├── public/
│   ├── forms/
│   └── shared/
├── routes/                   Dibuat Wayfinder — DATAR, ini yang diimpor
├── actions/                  Dibuat Wayfinder — mengikuti namespace, hindari
├── hooks/  lib/  types/
```

### Perintah Pembuatan Berkas

Generator Artisan mengasumsikan struktur standar, jadi perlu `--path`:

```bash
php artisan make:model Payment --path=app/Modules/Billing/Models --no-interaction
php artisan make:controller Admin/PaymentVerificationController \
    --path=app/Modules/Billing/Http/Controllers --no-interaction
php artisan make:migration create_payments_table \
    --path=app/Modules/Billing/Database/Migrations --no-interaction
```

Gesekan kecil, tetapi muncul di setiap pembuatan berkas. Disarankan membuat perintah `php artisan make:module-*` sendiri di F0 bila terasa mengganggu.

## 4. Routing & Otorisasi

### Struktur route

Route **tidak** terpusat di `routes/`. Tiap modul memuat route-nya sendiri lewat ServiceProvider-nya, sehingga modul tetap berupa irisan vertikal yang utuh.

> **Satu URI hanya boleh didaftarkan sekali.** Laravel menimpa route dengan metode dan URI yang sama tanpa peringatan — yang terdaftar belakangan menang. Karena itu halaman publik daftar pengajar memakai `/pengajar`, bukan `/mentor` yang sudah dipakai area kerja mentor.

> **Area admin mengikat parameter berdasarkan `id`,** bukan slug atau kode (`{scheme:id}`, `{batch:id}`, `{post:id}`). Slug dan kode dapat diubah lewat form, sehingga URL admin yang memakai keduanya akan rusak tepat setelah disimpan.

| Prefiks                    | Dimuat oleh                         | Middleware                             | Peran                                  |
| -------------------------- | ----------------------------------- | -------------------------------------- | -------------------------------------- |
| `/`                        | `routes/web.php` (beranda saja)     | `web`                                  | Siapa saja                             |
| `/login`, `/register`, …   | Fortify                             | `web`, `guest`                         | Tamu                                   |
| `/dashboard`               | `Shared`                            | `auth`, `verified`                     | Semua yang login — dialihkan per peran |
| `/pelatihan/*`             | `Catalog/Routes/web.php`            | `web`                                  | Siapa saja                             |
| `/jadwal/*`                | `Scheduling/Routes/web.php`         | `web`                                  | Siapa saja                             |
| `/blog/*`                  | `Content/Routes/web.php`            | `web`                                  | Siapa saja                             |
| `/acara/*`                 | `Event/Routes/web.php`              | `web`, `throttle` pada tiket           | Siapa saja                             |
| `/presensi-acara/*`        | `Event/Routes/web.php`              | `auth`, `role:owner,staff,mentor`      | Staf & mentor                          |
| `/verifikasi-sertifikat/*` | `Certification/Routes/web.php`      | `web`, `throttle:10,1`                 | Siapa saja                             |
| `/peserta/*`               | `Routes/participant.php` tiap modul | `auth`, `verified`, `role:participant` | Peserta                                |
| `/mentor/*`                | `Routes/mentor.php` tiap modul      | `auth`, `verified`, `role:mentor`      | Mentor                                 |
| `/admin/*`                 | `Routes/admin.php` tiap modul       | `auth`, `verified`, `role:owner,staff` | Owner + Staff                          |
| `/webhook/*`               | `Billing/Routes/webhook.php`        | _tanpa_ CSRF, rate-limited             | Gateway                                |

Nama route tetap datar dan tidak menyebut modul — `schemes.index`, bukan `catalog.schemes.index`. Dengan begitu memindahkan controller antar modul tidak mengubah satu pun impor di frontend.

### URL publik (berbahasa Indonesia, ramah SEO)

```
/                                   Beranda
/tentang-kami                       Profil & legalitas
/pelatihan                          Katalog seluruh skema
/pelatihan/bidang/{slug}            Filter per bidang unggulan
/pelatihan/{slug}                   Detail skema
/jadwal                             Seluruh batch yang dibuka
/jadwal/{code}                      Detail batch
/kelas-online                       Katalog kelas online
/kelas-online/{slug}                Detail kelas online
/seminar                            Daftar event & seminar
/seminar/{slug}                     Detail event
/blog                               Daftar artikel
/blog/kategori/{slug}               Artikel per kategori
/blog/{slug}                        Artikel
/mentor                             Daftar mentor
/mitra                              Mitra LSP & LPK
/verifikasi-sertifikat              Form verifikasi
/verifikasi-sertifikat/{token}      Hasil verifikasi (target QR)
/pelatihan-perusahaan               Halaman + form in-house training
/kontak                             Kontak
/faq                                FAQ
/kebijakan-privasi                  Halaman statis
/syarat-ketentuan                   Halaman statis
```

### Middleware peran

`EnsureUserHasRole` terdaftar dengan alias `role` dan menerima beberapa peran:

```php
Route::middleware(['auth', 'verified', 'role:owner,staff'])->group(...);
```

Middleware hanya menjaga **pintu masuk area**. Otorisasi tingkat baris — "mentor ini boleh menyentuh batch ini?" — tetap tugas Policy.

### Matriks otorisasi

| Kemampuan                                  | Owner | Staff |   Mentor    | Peserta |
| ------------------------------------------ | :---: | :---: | :---------: | :-----: |
| Kelola skema & bidang pelatihan            |  ✅   |  ✅   |      —      |    —    |
| Buat & jadwalkan batch                     |  ✅   |  ✅   |      —      |    —    |
| Lihat seluruh pendaftaran                  |  ✅   |  ✅   |      —      |    —    |
| Lihat pendaftaran di batch yang ditugaskan |  ✅   |  ✅   |     ✅      |    —    |
| Verifikasi berkas peserta                  |  ✅   |  ✅   |      —      |    —    |
| Verifikasi pembayaran manual               |  ✅   |  ✅   |      —      |    —    |
| Refund pembayaran                          |  ✅   |   —   |      —      |    —    |
| Unggah materi sesi                         |  ✅   |  ✅   |     ✅      |    —    |
| Catat kehadiran                            |  ✅   |  ✅   |     ✅      |    —    |
| Buat & nilai kuis                          |  ✅   |  ✅   |     ✅      |    —    |
| Isi hasil asesmen                          |  ✅   |   —   | ✅ (asesor) |    —    |
| Terbitkan sertifikat                       |  ✅   |  ✅   |      —      |    —    |
| Cabut sertifikat                           |  ✅   |   —   |      —      |    —    |
| Kelola blog & event                        |  ✅   |  ✅   |      —      |    —    |
| Tangani permintaan korporat                |  ✅   |  ✅   |      —      |    —    |
| Kelola akun pengguna                       |  ✅   |   —   |      —      |    —    |
| Ubah pengaturan sistem                     |  ✅   |   —   |      —      |    —    |
| Lihat laporan keuangan                     |  ✅   |   —   |      —      |    —    |
| Lihat audit log                            |  ✅   |   —   |      —      |    —    |
| Daftar pelatihan & bayar                   |   —   |   —   |      —      |   ✅    |
| Akses kelas online yang diikuti            |   —   |   —   |      —      |   ✅    |
| Unduh sertifikat sendiri                   |   —   |   —   |      —      |   ✅    |

---

## 5. Integrasi Pembayaran

### Abstraksi

Dua penyedia berbagi satu kontrak, sehingga controller tidak pernah tahu sedang bicara dengan siapa.

```php
interface PaymentGateway
{
    public function createPayment(Payment $payment): PaymentInstruction;

    public function checkStatus(Payment $payment): PaymentStatus;

    public function verifyCallback(array $payload, ?string $signature): bool;
}
```

- **`ManualTransferGateway`** — mengembalikan instruksi transfer ke BRI 663201000013569 a.n. PT. Kompetensi Indonesia Training Academy, lalu menunggu unggahan bukti dan verifikasi staff.
- **`DuitkuGateway`** — memanggil Duitku POP.

### Duitku

Memakai SDK resmi `duitkupg/duitku-php` (**penambahan dependensi ini perlu persetujuan sebelum dipasang** — lihat `AGENTS.md`).

Alur Duitku POP:

| Langkah             | Operasi SDK                                                 | Yang kita lakukan                                                                                                                                                                                                |
| ------------------- | ----------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| 1. Buat tagihan     | `\Duitku\Pop::createInvoice($params, $config)`              | Kirim `paymentAmount`, `merchantOrderId`, `productDetails`, `email`, `phoneNumber`, `customerDetail`, `itemDetails`, `callbackUrl`, `returnUrl`, `expiryPeriod`. Simpan `paymentUrl` & `reference` ke `payments` |
| 2. Peserta membayar | —                                                           | Diarahkan ke `paymentUrl` (QRIS / VA / e-wallet)                                                                                                                                                                 |
| 3. Callback         | `\Duitku\Pop::callback($config)`                            | Duitku memanggil `callbackUrl` kita secara server-to-server                                                                                                                                                      |
| 4. Kembali ke situs | —                                                           | Peserta diarahkan ke `returnUrl`; **jangan** jadikan ini sumber kebenaran status                                                                                                                                 |
| 5. Rekonsiliasi     | `\Duitku\Pop::transactionStatus($merchantOrderId, $config)` | Job terjadwal memeriksa pembayaran `pending` yang belum menerima callback                                                                                                                                        |

`statusCode` dari Duitku: `00` sukses · `01` pending · selainnya gagal/kedaluwarsa.

### Pengamanan callback

Endpoint callback adalah permukaan serang yang paling berisiko di aplikasi ini — siapa pun di internet bisa memanggilnya dan mengaku sudah membayar. Lima lapis pertahanan:

1. **Verifikasi signature** lewat SDK sebelum menyentuh basis data.
2. **Idempotensi** — setiap callback dicatat di `payment_callbacks`; `merchant_order_id` yang sudah `processed` langsung ditandai `ignored_duplicate`.
3. **Pencocokan nominal** — `amount` dari callback harus sama persis dengan `payments.total_amount`. Selisih sekecil apa pun → tolak dan beri tanda untuk ditinjau.
4. **Pembaruan dalam transaksi** dengan penguncian baris pembayaran.
5. **Rate limit** per IP, dan pencatatan seluruh payload mentah apa pun hasilnya.

Route callback **dikecualikan dari verifikasi CSRF** (ini permintaan server-to-server) dan **tidak** memakai middleware sesi.

### Konfigurasi lingkungan

```dotenv
PAYMENT_DEFAULT_PROVIDER=duitku

DUITKU_MERCHANT_CODE=
DUITKU_API_KEY=
DUITKU_SANDBOX=true
DUITKU_CALLBACK_URL="${APP_URL}/webhook/duitku/callback"
DUITKU_RETURN_URL="${APP_URL}/peserta/pembayaran/selesai"
DUITKU_EXPIRY_MINUTES=1440

BANK_NAME="Bank Rakyat Indonesia (BRI)"
BANK_ACCOUNT_NUMBER=663201000013569
BANK_ACCOUNT_NAME="PT. Kompetensi Indonesia Training Academy"
```

> **Pengujian lokal:** callback Duitku tidak bisa menjangkau `academykita.test`. Gunakan `herd share` (ngrok) untuk mendapat URL publik sementara, lalu daftarkan di dashboard sandbox Duitku.

---

## 5b. Integrasi kirim.id

Email, invoice, dan notifikasi dorong dikirim lewat **kirim.id**. Admin cukup memasukkan kunci API di `/admin/integrasi`; tidak ada kredensial di `.env`.

Sumber: <https://panduan.kirim.id/>

|             |                                                           |
| ----------- | --------------------------------------------------------- |
| Base URL    | `https://api.kirim.id/v1` (hanya HTTPS, server-to-server) |
| Autentikasi | Header `Authorization: Bearer api_kirim…` (41 karakter)   |
| Batas       | 60 permintaan/menit per kunci                             |

### Endpoint yang dipakai

| Kemampuan   | Endpoint                                       | Catatan                                                                                                            |
| ----------- | ---------------------------------------------- | ------------------------------------------------------------------------------------------------------------------ |
| Email       | `POST /v1/messages`                            | Wajib: `to`, `subject`, `html`, `sending_domain_id`. Header `Idempotency-Key` mencegah kiriman ganda. Sukses `201` |
| Invoice     | `POST /v1/invoice/invoices` + `/send`, `/paid` | Status lunas **tidak** otomatis — sistem kita yang memutuskan lalu memberi tahu                                    |
| Notifikasi  | `POST /v1/notif/messages`                      | Wajib: `site`, `title`, `url`. Sukses `202`                                                                        |
| Uji koneksi | `GET /v1/account`                              | Tidak memotong koin                                                                                                |

### Keputusan desain

**Semua email operasional bertipe `transactional`.** Tipe `marketing` dilacak dan membawa footer berhenti berlangganan, dan tidak terkirim ke peserta yang sudah berhenti berlangganan — tidak dapat diterima untuk pemberitahuan penolakan berkas atau konfirmasi pembayaran.

**Aplikasi berjalan penuh tanpa kunci API.** Ketika integrasi belum dikonfigurasi, container mengikat implementasi kosong yang mencatat ke log. Tanpa ini, pengembangan lokal dan seluruh pengujian akan bergantung pada layanan luar.

**Kunci API dienkripsi dan tidak pernah masuk cache bersama.** Cache memakai driver database; menaruh kunci yang sudah didekripsi di sana membatalkan gunanya enkripsi. Pengaturan bertanda `is_secret` dibaca langsung dari tabel saat dibutuhkan, dan kolom `value` disembunyikan dari serialisasi.

**Mengosongkan kolom rahasia berarti "biarkan".** Tanpa aturan ini, menyimpan perubahan kecil di halaman integrasi akan menghapus kunci API yang sudah terpasang.

**Pengiriman berjalan di antrean.** Peserta tidak menunggu balasan kirim.id. Galat permanen (401, 403, 422) tidak diulang; `429` dihormati lewat header `Retry-After`.

### Webhook notifikasi

`POST /webhook/kirim/notif` — tanpa middleware `web`, tanpa CSRF (pengirimnya bukan peramban).

Tiga lapis pertahanan: verifikasi **HMAC-SHA256** atas body mentah terhadap header `X-Kirim-Signature`, **deduplikasi** berdasarkan field `id` (kirim.id mengulang hingga lima kali dengan `id` yang sama), dan **pencatatan** seluruh payload ke `webhook_events` apa pun hasilnya.

### Yang belum terpakai

Webhook email (`/email/developer/webhook`) belum dibaca maupun dipasang, sehingga status pengiriman per email belum dilacak balik. Penerbitan invoice sudah ada kontraknya tetapi belum dirangkai ke alur pembayaran.

---

## 6. Penanganan Berkas

Dua disk dengan aturan yang tegas.

| Disk      | Lokasi                                             | Isi                                                                                | Akses                           |
| --------- | -------------------------------------------------- | ---------------------------------------------------------------------------------- | ------------------------------- |
| `public`  | `storage/app/public` → symlink ke `public/storage` | Thumbnail, sampul artikel, logo mitra, foto mentor, brosur                         | Terbuka                         |
| `private` | `storage/app/private`                              | **Berkas KTP, ijazah, pas foto, surat pengalaman, bukti transfer, PDF sertifikat** | Hanya lewat controller + Policy |

### Penyajian berkas privat

```php
Route::get('/berkas/{document}', [PrivateFileController::class, 'show'])
    ->middleware(['auth', 'signed'])
    ->name('files.show');
```

Controller memanggil `Gate::authorize('view', $document)` lalu mengembalikan `Storage::disk('private')->response(...)`. URL bertanda tangan kedaluwarsa dalam 15 menit, sehingga tautan yang bocor pun cepat mati.

### Aturan unggah

| Jenis                         | Format diizinkan             | Ukuran maks |
| ----------------------------- | ---------------------------- | ----------- |
| Gambar sampul skema & artikel | `jpg`, `jpeg`, `png`, `webp` | 3 MB        |
| Brosur skema                  | `pdf`                        | 10 MB       |
| Berkas persyaratan            | `pdf`, `jpg`, `jpeg`, `png`  | 5 MB        |
| Bukti transfer                | `jpg`, `jpeg`, `png`, `pdf`  | 3 MB        |
| Foto profil                   | `jpg`, `jpeg`, `png`, `webp` | 2 MB        |
| Sampul artikel                | `jpg`, `jpeg`, `png`, `webp` | 3 MB        |
| Materi pelatihan              | `pdf`, `pptx`, `docx`, `zip` | 25 MB       |

Validasi memakai aturan `File::image()`/`File::types()` Laravel (memeriksa MIME sebenarnya, bukan sekadar ekstensi), dan nama berkas selalu diacak ulang — nama asli hanya disimpan sebagai metadata.

### Video kelas online

Tidak di-host sendiri pada fase awal. Video diunggah ke YouTube (unlisted) atau Vimeo, lalu URL-nya disimpan di `lessons.video_url`. Alasannya biaya bandwidth dan transcoding yang tidak sepadan di tahap ini. Kolom `video_path` sudah tersedia bila kelak beralih ke hosting mandiri.

---

## 7. Pola Frontend

### Konvensi Inertia v3

- Navigasi memakai `<Link>`, bukan `<a>`.
- Form memakai komponen `<Form>` atau hook `useForm`.
- Data berat (daftar peserta, riwayat transaksi) memakai `Inertia::defer()` dengan skeleton berdenyut sebagai keadaan sementara.
- `Inertia::optional()` untuk props yang hanya dibutuhkan pada kunjungan parsial. `Inertia::lazy()` **tidak ada lagi** di v3.
- Prefetch pada tautan navigasi utama agar perpindahan halaman terasa instan.
- Axios sudah dihapus dari Inertia v3 — gunakan klien XHR bawaan atau hook `useHttp`.

### Wayfinder

Route diimpor sebagai fungsi TypeScript bertipe, bukan string. Wayfinder menghasilkan **dua bentuk**, dan pilihan di antaranya penting pada struktur modular:

```tsx
// ✅ PAKAI INI — bentuk named route, datar, tidak terpengaruh kedalaman modul
import { show } from '@/routes/schemes';

<Link href={show(scheme.slug)}>Lihat detail</Link>;
```

```tsx
// ❌ HINDARI — bentuk action, mengikuti namespace modul
import { show } from '@/actions/App/Modules/Catalog/Http/Controllers/TrainingSchemeController';
```

Bentuk action mencerminkan namespace PHP, sehingga memindahkan controller antar modul akan merusak setiap impor yang menyebutnya. Bentuk named route hanya bergantung pada nama route, yang stabil. **Sudah diverifikasi langsung pada proyek ini** — lihat §3.

Berkas di `resources/js/actions/`, `resources/js/routes/`, dan `resources/js/wayfinder/` **dibuat otomatis** — jangan pernah diedit manual, dan ketiganya sudah di-gitignore.

### Dua kerangka tata letak

| Layout                       | Dipakai oleh                    | Karakter                                                                                              |
| ---------------------------- | ------------------------------- | ----------------------------------------------------------------------------------------------------- |
| `public-layout.tsx`          | Seluruh halaman `/pages/public` | Header navigasi, footer lengkap dengan data legalitas, lebar penuh, dioptimalkan untuk SEO & konversi |
| `app/*` (bawaan starter kit) | Peserta, Mentor, Admin          | Sidebar, breadcrumb, berorientasi aplikasi                                                            |

### Arah desain

Mengacu pada identitas visual company profile:

| Peran warna    | Nilai                  | Penggunaan                    |
| -------------- | ---------------------- | ----------------------------- |
| Latar gelap    | `#0D1B2A` – `#152A45`  | Hero, header, footer          |
| Aksen utama    | `#8DC63F` (hijau lime) | CTA, penyorotan, judul bagian |
| Aksen sekunder | `#29ABE2` (biru cerah) | Tautan, lencana, ikon         |
| Netral         | abu-abu Tailwind       | Teks isi, pembatas            |

Token warna didefinisikan sebagai CSS custom property di `resources/css/app.css` lewat `@theme` (Tailwind 4), bukan di berkas konfigurasi JavaScript.

**Tidak ada mode gelap.** Lihat FITUR.md §F4 untuk alasannya. Blok `.dark` dan `@custom-variant dark` sudah dibuang dari app.css; menambahkan kembali satu kelas `dark:` saja akan menyalakan ulang perilaku `prefers-color-scheme` bawaan Tailwind 4 tanpa ada yang meminta.

### Dwibahasa ID/EN

Satu sumber teks: `lang/id/ui.php` dan `lang/en/ui.php`. PHP membacanya lewat `__('ui.…')`, React lewat hook `useTranslation()` di `resources/js/lib/i18n.ts`.

**Tanpa paket i18n tambahan.** Laravel sudah punya berkas terjemahan, dan pesan validasi serta autentikasi sudah tersimpan di sana dalam dua bahasa sejak F0. Menambah `react-i18next` berarti kamus kedua yang harus dijaga sejajar dengan yang pertama.

| Potongan                            | Perannya                                                                                            |
| ----------------------------------- | --------------------------------------------------------------------------------------------------- |
| `Platform\Enums\SupportedLocale`    | Daftar bahasa, label, dan tag BCP 47. Namanya bukan `Locale` karena ekstensi intl sudah memakainya  |
| `Http\Middleware\SetLocale`         | Membaca pilihan dari sesi, memvalidasinya ulang terhadap enum, menetapkannya ke App                 |
| `Http\Controllers\LocaleController` | `GET /bahasa/{locale}` — menyimpan pilihan, lalu kembali ke halaman asal **yang hostnya diperiksa** |
| `Platform\Services\UiTranslations`  | Menggabungkan kamus Inggris di atas kamus Indonesia                                                 |
| `HandleInertiaRequests`             | Mengirim `locale` (kecil, setiap respons) dan `translations` (once prop)                            |
| `Catalog\Concerns\HasLocalizedText` | `localizedName()` / `localizedSummary()` untuk kolom `*_en` di katalog                              |

Empat keputusan yang perlu diketahui sebelum menyentuhnya:

1. **Kamus dikirim sebagai once prop Inertia v3**, dengan kode bahasa di dalam kuncinya. Sebagai prop biasa, kamus utuh akan menempel di setiap respons. Tanpa kode bahasa di kuncinya, klien yang sudah mengingat kamus Indonesia akan menganggap dirinya punya kamus yang benar setelah berpindah ke Inggris.
2. **Kunci Inggris yang hilang jatuh ke kalimat Indonesianya**, bukan menjadi galat. Tanpa itu, setiap teks baru merusak versi Inggrisnya sampai seseorang ingat menerjemahkannya — dan yang tampil adalah `nav.schemes` di tengah halaman.
3. **Pengalih bahasa memuat ulang halaman penuh** (`<a>`, bukan `<Link>`). Bahasa ikut menentukan atribut `lang` di `<html>` dan locale pemformat angka serta tanggal; keduanya hanya ditetapkan ulang saat dokumennya sendiri dimuat.
4. **Daftar pilihan penyaring dan judul layout dirakit di dalam komponen**, tidak sebagai konstanta tingkat modul atau `Page.layout = {…}`. Keduanya dihitung sekali saat berkasnya dimuat, lalu membeku di bahasa halaman pertama yang dibuka pengunjung.

**Yang sengaja tidak diterjemahkan:** area kerja (admin, mentor, peserta), isi panjang yang mengacu pada regulasi Kemnaker dan skema BNSP, serta templat email. **PDF sertifikat dipaku ke bahasa Indonesia** di `CertificatePdfRenderer::render()` — ia dipanggil langsung oleh controller saat peserta menekan unduh, dan jenis serta status yang tercetak di lembarannya harus sama dengan yang tercatat saat diterbitkan. Rinciannya di `dokumentasi/PROGRESS.md` catatan kaki ⁴.

**Pilihan bahasa disimpan di sesi, bukan di ruas URL.** URL berbahasa Indonesia adalah keputusan SEO lokal sejak F1, dan menduakan setiap alamat akan merugikan pembaca yang justru menjadi mayoritas. Konsekuensinya versi Inggris tidak dapat diindeks mesin pencari; ia ditujukan untuk manusia, bukan untuk crawler.

---

## 8. Keamanan

| Area            | Tindakan                                                                                                                  |
| --------------- | ------------------------------------------------------------------------------------------------------------------------- |
| Autentikasi     | Fortify — hash bcrypt, verifikasi email, pembatasan percobaan login                                                       |
| 2FA & Passkey   | Tersedia dari starter kit; **opsional untuk semua peran** — lihat `Shared\Tests\Feature\DuaFaktorOpsionalTest`            |
| Otorisasi       | Policy di setiap model; middleware peran di setiap grup route                                                             |
| CSRF            | Aktif di semua route web; hanya route webhook yang dikecualikan                                                           |
| XSS             | React meng-escape secara bawaan. **Konten HTML dari editor TIDAK disanitasi** — lihat catatan di bawah tabel              |
| SQL injection   | Query builder Eloquent; tanpa raw query yang digabung string                                                              |
| Unggahan berkas | Validasi MIME sebenarnya, nama diacak, berkas sensitif di disk privat                                                     |
| Data pribadi    | NIK & pindaian dokumen di disk privat; pertimbangkan `encrypted` cast pada `participant_profiles.nik`                     |
| Rate limiting   | Login (Fortify), form kontak & inquiry (6/menit), pencarian verifikasi sertifikat (10/menit), callback webhook (60/menit) |
| Rahasia         | Hanya di `.env`; tidak ada kredensial yang di-commit                                                                      |
| Jejak audit     | `activity_logs` mencatat verifikasi pembayaran, peninjauan berkas, serta penerbitan & pencabutan sertifikat               |
| Header          | HSTS, X-Content-Type-Options, X-Frame-Options, Referrer-Policy di produksi                                                |

### Catatan terbuka: konten editor tidak disanitasi

Baris XSS di tabel ini dulu berbunyi "disanitasi di sisi server sebelum disimpan". Itu **tidak benar** dan tidak pernah benar — tidak ada satu pun pembersih HTML di dalam kode. Kalimat itu ditemukan saat audit keamanan (30 Nov 2026) dan diperbaiki, karena klaim keliru di dokumen keamanan lebih berbahaya daripada ketiadaan klaim: ia membuat orang berhenti bertanya.

Keadaan sebenarnya:

- Isi artikel, halaman statis, uraian skema, deskripsi acara, dan isi pelajaran disimpan sebagai HTML mentah dan dirender dengan `dangerouslySetInnerHTML`.
- Hanya **Owner dan Staf** yang dapat menulisnya, lewat editor di area kerja. Tamu dan peserta tidak punya jalan apa pun ke kolom-kolom itu.
- Artinya ini bukan XSS tersimpan yang dapat dipicu orang luar, melainkan **eskalasi dari Staf ke Owner**: staf yang berniat buruk — atau yang akunnya diambil alih — dapat menyisipkan skrip yang berjalan di peramban Owner dan bertindak atas namanya.

Risiko itu naik sejak 2FA dibuat opsional (30 Nov 2026), karena satu kata sandi staf yang bocor kini cukup.

**Belum diputuskan:** memasang pembersih HTML berbasis daftar-izin (`symfony/html-sanitizer` adalah pilihan yang paling masuk akal) menambah satu dependensi, dan penambahan dependensi menuntut persetujuan pemilik proyek. Menulis pembersih sendiri bukan jalan tengah yang baik — pembersih HTML buatan tangan terkenal mudah salah.

---

## 9. Pengujian

Mengikuti `AGENTS.md`: PHPUnit, dengan feature test sebagai mayoritas.

Tes hidup **di dalam modulnya**, bukan di `tests/` terpusat:

```
app/Modules/Billing/Tests/Feature/DuitkuCallbackTest.php
app/Modules/Billing/Tests/Unit/PaymentAmountMatchingTest.php
```

`phpunit.xml` mendaftarkan `app/Modules/*/Tests` sebagai suite tambahan, sehingga satu modul dapat diuji terpisah:

```bash
php artisan test --compact app/Modules/Billing
```

| Lapis          | Cakupan                                                                                                  |
| -------------- | -------------------------------------------------------------------------------------------------------- |
| **Arsitektur** | Batas ketergantungan antar modul; modul lain hanya menyentuh `Contracts/`, bukan `Models/` tetangga      |
| Feature        | Alur HTTP penuh: pendaftaran, unggah berkas, callback pembayaran, pengerjaan kuis, penerbitan sertifikat |
| Unit           | Perhitungan harga, generator nomor sertifikat, verifikasi signature, mesin transisi status               |
| Policy         | Setiap peran diuji terhadap setiap kemampuan di matriks otorisasi §4                                     |

**Kasus yang wajib ada tesnya:**

- Dua pendaftaran bersamaan pada kursi terakhir → hanya satu yang berhasil.
- Callback pembayaran yang sama diproses dua kali → pendaftaran hanya berubah sekali.
- Callback dengan nominal tidak cocok → ditolak, pembayaran tetap `pending`.
- Peserta A mencoba membuka berkas peserta B → 403.
- Mentor mencoba membuka batch yang bukan tugasnya → 403.
- Staff mencoba mencabut sertifikat → 403 (hanya Owner).
- Sertifikat yang dicabut → halaman verifikasi publik menampilkannya sebagai tidak berlaku.

Perintah: `php artisan test --compact`, disaring dengan path berkas atau `--filter`.

---

## 10. Kualitas Kode

| Alat            | Perintah                                     | Kapan                                                                                                       |
| --------------- | -------------------------------------------- | ----------------------------------------------------------------------------------------------------------- |
| Pint            | `vendor/bin/pint --dirty --format agent`     | Setelah menyentuh berkas PHP apa pun                                                                        |
| Larastan        | `vendor/bin/phpstan analyse`                 | Sebelum commit                                                                                              |
| TypeScript      | `npm run types:check`                        | Sebelum commit                                                                                              |
| Wayfinder       | `php artisan wayfinder:generate --with-form` | Setelah mengubah route — **tanpa `--with-form`, varian `.form()` hilang dan halaman yang memakainya rusak** |
| Vite-plus check | `npm run check`                              | Sebelum commit                                                                                              |
| PHPUnit         | `php artisan test --compact`                 | Setelah perubahan perilaku                                                                                  |

---

## 11. Konvensi Penamaan

| Hal                   | Konvensi                                    | Contoh                                   |
| --------------------- | ------------------------------------------- | ---------------------------------------- |
| Modul                 | tunggal PascalCase, kata benda domain       | `Billing`, `Certification`               |
| ServiceProvider modul | `{Modul}ServiceProvider`                    | `BillingServiceProvider`                 |
| Contract modul        | nama peran, bukan nama kelas                | `PaymentCreator`, bukan `PaymentService` |
| Tabel                 | jamak snake_case                            | `training_schemes`                       |
| Model                 | tunggal PascalCase                          | `TrainingScheme`                         |
| Controller            | PascalCase + `Controller`                   | `TrainingSchemeController`               |
| Form Request          | PascalCase + `Request`                      | `StoreEnrollmentRequest`                 |
| Action                | kata kerja + objek                          | `VerifyManualPayment`                    |
| Enum                  | tunggal PascalCase                          | `EnrollmentStatus`                       |
| Nama route            | titik, bahasa Inggris, **tanpa nama modul** | `admin.batches.store`                    |
| Path URL              | bahasa Indonesia                            | `/pelatihan/ahli-k3-umum`                |
| Komponen React        | kebab-case berkas, PascalCase ekspor        | `scheme-card.tsx` → `SchemeCard`         |
| Halaman Inertia       | kebab-case                                  | `pages/admin/batches/index.tsx`          |

> URL berbahasa Indonesia karena menghadap pengguna dan memengaruhi SEO lokal. Nama route berbahasa Inggris karena hanya dibaca pengembang dan dibuat ulang oleh Wayfinder.

### Atribusi & Hak Cipta

Hak cipta kode dipegang **Jowtech**, dilisensikan kepada PT Kompetensi Indonesia Training Academy.

| Lapis               | Lokasi                                                 | Mekanisme                             |
| ------------------- | ------------------------------------------------------ | ------------------------------------- |
| Header berkas PHP   | Seluruh `app/`, `routes/`, `tests/`, `database/`       | Fixer `header_comment` di `pint.json` |
| Metadata paket      | `composer.json`, `package.json`                        | Field `authors`/`author`, `license`   |
| Kredit publik       | `public/humans.txt`, `<meta name="author">`, footer    | Statis                                |
| Riwayat kepemilikan | Commit git atas nama `fianbiasa <fianbiasa@gmail.com>` | `git config` tingkat repo             |

Header dikelola **sepenuhnya oleh Pint** — tidak pernah ditulis manual. Mengubah teksnya cukup di `pint.json` lalu `vendor/bin/pint`; seluruh berkas ikut berubah. Mengosongkan `header` dan menjalankan Pint akan mencabutnya bersih dari semua berkas.

**Berkas yang dikecualikan dari header** (`exclude`/`notPath` di `pint.json`):

```
config/**                                 Berkas konfigurasi Laravel, berlisensi MIT
bootstrap/**                              Scaffolding Laravel
public/index.php                          Front controller Laravel
database/migrations/0001_01_01_*.php      Migrasi bawaan Laravel
database/migrations/2024_01_01_*.php      Migrasi bawaan paket passkey
```

> **Mengapa dikecualikan.** Berkas-berkas itu kode Laravel verbatim yang berlisensi MIT. Menstempelnya dengan `@copyright Jowtech` dan `@license Proprietary` secara faktual keliru, dan melanggar MIT yang mewajibkan notice aslinya dipertahankan. Header hanya dipasang pada berkas yang benar-benar ditulis untuk proyek ini.

Kredit **tidak** dipasang di HTTP response header. Situs ini menyimpan NIK dan pindaian KTP; header semacam `X-Powered-By` adalah information disclosure yang menambah permukaan serang tanpa menambah keterlihatan bagi manusia.

---

## 12. Alur Pengembangan Lokal

```bash
# Satu perintah menjalankan server, antrean, log, dan Vite
composer run dev

# Atau terpisah
php artisan serve
php artisan queue:listen --tries=1
php artisan pail
npm run dev
```

Herd menyajikan proyek di `http://academykita.test`. Untuk menguji callback Duitku dari luar, jalankan `herd share` dan daftarkan URL publiknya di dashboard sandbox.

Perintah penyiapan ulang basis data:

```bash
php artisan migrate:fresh --seed
```

### Lokasi Aset Hasil Build

Aset build **tidak** memakai path bawaan `build/assets/*`. Konfigurasinya diubah agar tersaji langsung di `{APP_URL}/assets/*`:

| Berkas                                 | Pengaturan                                                                                        |
| -------------------------------------- | ------------------------------------------------------------------------------------------------- |
| `vite.config.ts`                       | `laravel({ buildDirectory: 'assets' })` — outDir menjadi `public/assets`                          |
| `vite.config.ts`                       | `build.assetsDir: ''` — mencegah tersarang jadi `assets/assets/`                                  |
| `app/Providers/AppServiceProvider.php` | `Vite::useBuildDirectory('assets')` — tanpa ini Laravel tetap mencari manifest di `public/build/` |
| `.gitignore`                           | `/public/build` → `/public/assets`                                                                |

Hasilnya: `https://academykita.co.id/assets/app-dxRkrSab.js`

> **Peringatan:** `public/assets/` kini direktori output build dan **dikosongkan Vite setiap `npm run build`**. Berkas statis — logo, foto fasilitas, ikon — harus diletakkan di `public/images/` atau `public/static/`, bukan di `public/assets/`.
