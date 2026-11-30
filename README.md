# academykita.co.id

Situs pelatihan dan uji kompetensi **PT Kompetensi Indonesia Training Academy (KITA)** — lembaga pelatihan K3 sekaligus Tempat Uji Kompetensi (TUK).

Aplikasi ini menangani katalog pelatihan, penjadwalan batch, pendaftaran peserta beserta berkas persyaratannya, pembayaran, dan konten publik.

## Tumpukan teknologi

| Lapis             | Pilihan                                                    |
| ----------------- | ---------------------------------------------------------- |
| Backend           | PHP 8.3+, Laravel 13                                       |
| Frontend          | Inertia 3, React 19, TypeScript, Tailwind CSS 4            |
| Perkakas frontend | vite-plus (`vp`) — build, format, dan lint dalam satu alat |
| Autentikasi       | Laravel Fortify (2FA + passkey)                            |
| Route bertipe     | Laravel Wayfinder                                          |
| Basis data        | SQLite saat pengembangan, MariaDB di produksi              |
| Mutu kode         | Pint, PHPStan, PHPUnit                                     |

## Menjalankan secara lokal

Disiapkan untuk [Laravel Herd](https://herd.laravel.com) pada `https://academykita.test`.

```bash
composer setup     # install, .env, key, migrasi, npm install, build
composer dev       # server + vite + antrean + log dalam satu perintah
```

Butuh data contoh? `php artisan db:seed` — `DemoContentSeeder` hanya berjalan di luar lingkungan produksi.

## Perintah yang sering dipakai

```bash
composer test         # pint --test + phpstan + phpunit
composer ci:check     # persis yang dijalankan CI
vendor/bin/pint       # rapikan gaya kode PHP
npm run check:fix     # rapikan gaya kode frontend
php artisan test --compact --filter=NamaTest
```

> **Jangan percayai kode keluar `pint --test`.** Pada format `agent`, ia mengembalikan `"result":"fail"` tetapi tetap keluar dengan kode **0**. Baca field `result` pada JSON-nya. Kekeliruan ini membuat CI merah sejak commit pertama tanpa pernah terdeteksi di mesin pengembang.

> Galat `Unable to locate file in Vite manifest` saat menjalankan tes berarti ada halaman React baru yang belum ikut build. Jalankan `npm run build`.

## Arsitektur

Monolit modular. Sepuluh modul domain di `app/Modules/`, satu basis data, satu `composer.json`.

```
Billing  Catalog  Certification  Content  Corporate
Enrollment  Learning  Platform  Scheduling  Shared
```

Batas antar modul **ditegakkan oleh tes**, bukan sekadar kesepakatan: `tests/Architecture/ModuleBoundaryTest.php` menggagalkan build bila sebuah modul mengimpor modul yang tidak diizinkan, atau memanggil Action/Service modul lain tanpa melalui `Contracts`. Grafik ketergantungan resminya ada di [dokumentasi/ARSITEKTUR.md](dokumentasi/ARSITEKTUR.md).

Controller yang memadukan beberapa modul tinggal di composition root (`app/Http/Controllers/`), bukan dititipkan ke salah satu modul.

### Invarian yang tidak bisa diuji secara biasa

`tests/Architecture/ConcurrencyGuardTest.php` menjaga penguncian baris pada bagian kritis **dengan memeriksa kode sumbernya**. Alasannya: SQLite mengompilasi `lockForUpdate()` menjadi string kosong, sehingga perebutan kursi terakhir tidak pernah benar-benar teruji di mesin pengembang maupun di CI. Kuncinya baru berlaku di MariaDB.

## Peran pengguna

`owner` · `staff` · `mentor` · `participant` — lihat `app/Modules/Shared/Enums/UserRole.php`.

## Integrasi luar

Email, invoice, dan notifikasi dorong dikirim lewat [kirim.id](https://panduan.kirim.id). Kunci API-nya **tidak** disimpan di `.env`, melainkan diisi lewat halaman `/admin/integrasi` dan disimpan terenkripsi di tabel `settings`.

Tanpa kunci API, aplikasi tetap berjalan penuh: implementasi pengganti yang kosong dipakai, dan seluruh pengujian tidak pernah menyentuh layanan luar.

Pembayaran online memakai [Duitku](https://duitku.com) POP, dengan klien yang ditulis sendiri di atas HTTP client Laravel — SDK resminya tidak dipakai karena tidak punya versi rilis bertag dan mematikan verifikasi sertifikat TLS. Kode merchant dan kunci API-nya juga diisi lewat `/admin/integrasi`; selama kosong, peserta hanya melihat transfer manual.

Pelacakan konversi kirim.id juga diatur dari halaman yang sama: Owner menempel kode `kt_…`, dan aplikasi yang menyusun sendiri tag skripnya — kolom pengaturan sengaja tidak menerima potongan `<script>`. Yang terukur adalah kampanye pemasaran yang dikirim dari panel kirim.id; email aplikasi ini dikirim sebagai `transactional` dan menurut dokumentasi kirim.id memang tidak dilacak sama sekali.

## Dokumentasi

| Berkas                                                 | Isi                                                      |
| ------------------------------------------------------ | -------------------------------------------------------- |
| [dokumentasi/PRD.md](dokumentasi/PRD.md)               | Latar, sasaran, dan lingkup produk                       |
| [dokumentasi/ARSITEKTUR.md](dokumentasi/ARSITEKTUR.md) | Modul, batasnya, dan alasan di baliknya                  |
| [dokumentasi/ERD.md](dokumentasi/ERD.md)               | Rancangan basis data                                     |
| [dokumentasi/FITUR.md](dokumentasi/FITUR.md)           | Rincian fitur per fase                                   |
| [dokumentasi/PROGRESS.md](dokumentasi/PROGRESS.md)     | Status pengerjaan, hambatan, dan keputusan yang menunggu |
| [DEPLOY.md](DEPLOY.md)                                 | Pemasangan ke hosting                                    |

## Lisensi

Perangkat lunak berpemilik. Hak cipta 2026 [Jowtech](https://jowtech.my.id), dilisensikan secara abadi dan eksklusif kepada PT Kompetensi Indonesia Training Academy. Ketentuan lengkapnya di [LICENSE](LICENSE).

Komponen pihak ketiga — Laravel dan pustaka sumber terbuka lainnya di `vendor/` serta `node_modules/` — tetap tunduk pada lisensinya masing-masing.
