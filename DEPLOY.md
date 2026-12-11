# Pemasangan ke Hosting

Pemasangan `academykita.co.id` ke server lewat terminal: kode diambil dari GitHub, basis data MariaDB, cache dan antrean memakai Redis.

---

## 1. Syarat server

Periksa seluruhnya **sebelum** mulai. Tiga dari lima ini kerap tidak tersedia di hosting bersama dan baru ketahuan setelah separuh jalan.

```bash
php -v                      # 8.3 atau lebih baru
php -m | grep -E 'pdo_mysql|redis|intl|gd|zip|bcmath'
composer -V
node -v                     # wajib — lihat catatan di bawah
git --version
```

| Kebutuhan             | Bila tidak tersedia                                                                                                                                                                   |
| --------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Node.js**           | Aset frontend (`public/assets`) tidak ikut git dan harus dibangun di server. Tanpa Node: jalankan `npm run build` di mesin sendiri, lalu unggah direktori `public/assets` lewat SFTP. |
| **Ekstensi `redis`**  | `composer require predis/predis`, lalu ubah `REDIS_CLIENT=predis` di `.env`.                                                                                                          |
| **Server Redis**      | Ekstensinya ada bukan berarti servernya terjangkau. Uji dengan perintah di bawah. Bila tidak ada, pakai `database` untuk cache, sesi, dan antrean — situs berjalan penuh tanpa Redis. |
| **Symlink diizinkan** | `php artisan storage:link` akan gagal. Sebagian hosting bersama memblokirnya; tanyakan ke penyedia.                                                                                   |

---

Redis sering dibuka lewat Unix socket per pengguna, bukan TCP. Perintah ini menunjukkan yang mana:

```bash
find "$HOME" -maxdepth 3 -type s -name '*.sock' 2>/dev/null   # socket per pengguna
(timeout 3 bash -c 'exec 3<>/dev/tcp/127.0.0.1/6379') && echo TCP-terbuka
```

Bila yang muncul sebuah socket, isi path-nya sebagai `REDIS_HOST` dan setel `REDIS_PORT=0`. Tanpa port nol, phpredis tetap mencoba TCP.

---

## 2. Document root

Laravel hanya boleh melayani berkas dari `public/`. Ada dua cara, dan yang pertama lebih baik.

**Cara yang dianjurkan — ubah document root.** Di cPanel: _Domains_ → pilih domain → ubah Document Root menjadi `.../academykita/public`. Satu kolom, tanpa menyentuh berkas virtual host. Dengan cara ini tidak ada satu pun berkas aplikasi yang pernah berada di bawah document root.

**Cara cadangan — `.htaccess` di akar.** Sudah tersedia di repositori dan bekerja otomatis, untuk hosting yang tidak menyediakan pilihan di atas. Berkasnya mengalihkan seluruh permintaan ke `public/`, dan sengaja **tidak** memakai `RewriteCond %{REQUEST_FILENAME} !-f` — syarat itu, yang muncul di hampir semua panduan, justru membuat `/.env` dilayani apa adanya karena berkasnya memang ada.

Keduanya boleh aktif bersamaan; `.htaccess` tidak mengganggu bila document root sudah benar.

---

## 3. Pemasangan pertama

```bash
cd ~/public_html                                   # direktori domain
git clone https://github.com/fianbiasa/academykita.co.id.git .

composer install --no-dev --optimize-autoloader

cp .env.production.example .env
nano .env                                          # isi semua yang bertanda GANTI_
php artisan key:generate

npm ci && npm run build                            # menghasilkan public/assets

php artisan migrate --force
php artisan db:seed --force                        # konten contoh dilewati otomatis di produksi
php artisan storage:link

chmod -R 775 storage bootstrap/cache

php artisan config:cache
php artisan route:cache
php artisan view:cache
```

`db:seed` aman dijalankan di produksi, dan boleh diulang. Yang disemai hanyalah pengaturan dan katalog pelatihan. Akun personel dan konten contoh dilewati — keduanya memakai kata sandi seragam dan data karangan.

Artinya **belum ada satu pun akun** setelah pemasangan. Buat akun Owner pertama lewat tinker:

```bash
php artisan tinker
```

```php
$u = App\Modules\Shared\Models\User::create([
    'name'      => 'Nama Lengkap',
    'email'     => 'owner@academykita.co.id',
    'password'  => 'KataSandiKuatDanPanjang',
    'role'      => App\Modules\Shared\Enums\UserRole::Owner,
    'is_active' => true,
]);

$u->markEmailAsVerified();
```

Kata sandinya di-hash otomatis oleh cast model — jangan dibungkus `Hash::make()` lagi. `markEmailAsVerified()` dipanggil terpisah karena `email_verified_at` sengaja tidak fillable, supaya verifikasi email tidak dapat dipalsukan lewat mass assignment. Ketik di dalam tinker interaktif, bukan lewat `tinker --execute`, agar kata sandinya tidak tersimpan di riwayat shell.

`config:cache` juga aman: tidak ada satu pun pemanggilan `env()` di luar direktori `config/`, sehingga tidak ada nilai yang berubah menjadi `null` setelah konfigurasi di-cache.

---

## 4. Cron

Keduanya wajib. Tanpa ini aplikasi tampak berjalan normal, tetapi email tidak pernah terkirim dan tidak ada pemberitahuan apa pun tentang kegagalannya.

**Penjadwal** — menutup tagihan kedaluwarsa dan mengirim pengingat:

```cron
* * * * * cd ~/public_html && php artisan schedule:run >> /dev/null 2>&1
```

**Pekerja antrean** — mengirim email, menerbitkan invoice, menandai pelunasan:

```bash
# VPS dengan supervisor — pilihan terbaik
php artisan queue:work --tries=3 --max-time=3600

# Hosting bersama tanpa supervisor — cron tiap menit
* * * * * cd ~/public_html && php artisan queue:work --stop-when-empty --max-time=55 >> /dev/null 2>&1
```

Nama koneksinya sengaja tidak ditulis. Tanpa argumen, pekerja mengikuti `QUEUE_CONNECTION` di `.env`, sehingga berpindah driver cukup mengubah satu baris di sana — bukan dua tempat yang bisa saling melenceng.

Perlu disadari: cron menjalankan **PHP CLI**, yang pada sebagian hosting berada di namespace berbeda dari PHP yang melayani situs. Redis lewat Unix socket kerap terlihat oleh yang satu tapi tidak oleh yang lain. Bila `php artisan queue:restart` gagal menyambung sementara situsnya baik-baik saja, itu gejalanya — dan `QUEUE_CONNECTION=redis` menjadi mustahil di host tersebut, berapa kali pun konfigurasinya dibetulkan.

Periksa jadwalnya sudah terbaca:

```bash
php artisan schedule:list
```

### Pembersih gambar editor

Satu pekerjaan terjadwal berjalan sebagai perintah Artisan, bukan job:
`editor:purge-images`, tiap Minggu pukul 02:00.

Editor kaya mengunggah gambar begitu dipilih, sebelum formulirnya
disimpan. Gambar yang kemudian dihapus dari tulisan — atau formulir yang
ditutup tanpa menyimpan — meninggalkan berkas di `storage/app/public/editor`
yang tidak dirujuk siapa pun. Perintah ini membuangnya.

Perintah ini **menghapus berkas**. Jalankan dengan `--dry-run` lebih dulu
bila ingin melihat daftarnya tanpa menghapus apa pun:

```bash
php artisan editor:purge-images --dry-run
```

Berkas yang usianya kurang dari 24 jam selalu dilewati, supaya tulisan
yang sedang disusun staf tidak kehilangan gambarnya. Ubah dengan
`--grace=<jam>` bila perlu.

Penghapusan dicatat ke log pada tingkat `warning` — terlihat meskipun
produksi berjalan dengan `LOG_LEVEL=warning` — sehingga pertanyaan "ke
mana perginya gambar ini" selalu ada jawabannya.

---

## 5. Pemeriksaan setelah pemasangan

```bash
curl -I https://www.academykita.co.id                            # 200
curl -I https://www.academykita.co.id/.env                       # 403 atau 404 — JANGAN 200
curl -I https://www.academykita.co.id/storage/logs/laravel.log   # 404
curl -I https://www.academykita.co.id/vendor/autoload.php        # 404
```

Lalu pastikan `APP_URL` menunjuk host yang dijawab origin **tanpa pengalihan**:

```bash
curl -sI -X POST https://www.academykita.co.id/webhook/kirim/email | head -1   # 401, BUKAN 301
```

`301` di sini berarti host di `APP_URL` bukan host kanonisnya. Peramban
mengikuti pengalihan itu tanpa gejala, tetapi pengirim webhook tidak:
URL yang terdaftar di kirim.id dan `callback_url` yang dikirim ke gateway
pembayaran lahir dari `APP_URL`, dan keduanya akan gagal diam-diam.

Bila `/.env` menjawab `200`, **hentikan dan perbaiki document root lebih dulu**. Seluruh kredensial basis data sedang dapat diunduh siapa pun.

Lalu buka situsnya dan pastikan:

- Halaman depan tampil lengkap dengan gaya — bila polos tanpa CSS, berarti `npm run build` belum dijalankan.
- Satu gambar yang diunggah lewat admin termuat — menguji symlink `public/storage` bekerja.
- Masuk sebagai Owner, buka `/admin/integrasi`.

---

## 6. Konfigurasi di halaman admin

Kunci API kirim.id **tidak** diisi lewat `.env`. Nilainya disimpan terenkripsi di basis data dan dimasukkan lewat antarmuka.

1. Buka `/admin/integrasi` sebagai Owner.
2. Isi kunci API, ID domain pengirim, dan email pengirim.
3. Tekan **Uji Koneksi** — tidak memotong kuota.
4. Tekan **Daftarkan Webhook** pada bagian Status Pengiriman Email. Secret-nya hanya ditampilkan sekali oleh kirim.id dan langsung disimpan aplikasi, jadi jangan mendaftarkannya lewat dasbor kirim.id.
5. Bila kirim.id dipakai untuk kampanye pemasaran: aktifkan **Pelacakan Konversi** di panel kirim.id, lalu tempel kode `kt_…` miliknya pada bagian Pelacakan Konversi. Cukup kodenya — aplikasi yang menyusun tag skripnya sendiri.
6. Bila pembayaran online dipakai: isi kode merchant dan kunci API Duitku pada bagian Pembayaran Online. **Mulailah dari mode Sandbox** dan selesaikan satu transaksi uji sampai tagihannya lunas sendiri sebelum berpindah ke Produksi.
7. Bila notifikasi dorong dipakai: isi Kode situs pada bagian Notifikasi Dorong, lalu unduh `kirim-push-sw.js` dari kirim.id → Notifikasi → Situs dan taruh di direktori `public/` **pada repositori**, bukan langsung di server. Berkas yang hanya diunggah ke server akan hilang pada pemasangan ulang berikutnya.

Domain pengirim harus berstatus `active` di kirim.id, yang menuntut penyiapan DNS lebih dulu.

Snippet notifikasi dorong dipasang otomatis oleh aplikasi begitu Kode situs terisi, tetapi ia tidak berguna tanpa `kirim-push-sw.js` di akar situs. Isi berkas itu tidak didokumentasikan kirim.id — wajib diunduh dari dasbor, tidak boleh dikarang. Halaman integrasi menunjukkan apakah berkasnya sudah ada.

Satu jebakan yang disebut panduan kirim.id sebagai penyebab tersering: alamat situs di kirim.id harus sama persis dengan yang dibuka pengunjung. Peramban menganggap `www.academykita.co.id` dan `academykita.co.id` sebagai dua situs berbeda, dan snippet di salah satunya tidak terhitung di yang lain.

Jebakan yang sama berlaku pada webhook, dan di sana akibatnya lebih sunyi. URL webhook yang terdaftar di kirim.id dibuat dari `APP_URL`; bila host kanonis situs berpindah — apex ke `www.` atau sebaliknya — URL lama mulai dijawab `301`, dan kirim.id tidak mengikuti pengalihan. Tidak ada galat di log aplikasi karena permintaannya memang tidak pernah sampai. **Setiap kali host kanonis berubah, daftarkan ulang webhook email dari halaman Integrasi dan perbarui URL webhook notifikasi dorong di dasbor kirim.id.**

URL callback Duitku ditampilkan di halaman yang sama. URL itu ikut dikirim pada setiap permintaan pembayaran, jadi biasanya tidak perlu didaftarkan terpisah di dashboard Duitku — tetapi pastikan domainnya sudah bisa diakses dari internet, karena callback datang dari server Duitku, bukan dari peramban peserta.

---

## 7. Pembaruan berikutnya

```bash
cd ~/public_html
./deploy.sh
```

Itu saja. `deploy.sh` ada di akar repositori, ikut setiap `git pull`, dan bit executable-nya tersimpan di git — tidak perlu `chmod` apa pun.

> **Sekali saja, untuk pembaruan pertama setelah catatan ini ditulis:** skrip itu baru datang bersama `git pull` ini, jadi di server belum ada. Jalankan `git pull` sekali secara manual lebih dahulu, lalu `./deploy.sh`. Pembaruan berikutnya cukup `./deploy.sh` saja — ia mengurus `git pull` sendiri.

### Mengapa lewat skrip, bukan menempel perintah satu per satu

Perintah yang ditempel ke shell berjalan sendiri-sendiri: kalau `npm run build` gagal, baris sesudahnya **tetap jalan**, termasuk `php artisan up` di akhir. Situsnya menyala kembali dengan kode PHP versi baru di atas aset versi lama — dan kegagalannya tersapu dari layar oleh keluaran perintah berikutnya.

`deploy.sh` memakai `set -euo pipefail` dengan penangkap galat, sehingga:

- **berhenti di langkah pertama yang gagal**, dan menyebut langkah mana;
- **tidak menjalankan `php artisan up`**, sehingga situs tetap di halaman pemeliharaan alih-alih menyajikan keadaan campuran;
- **aman diulang** — jalankan lagi setelah penyebabnya diperbaiki.

Urutan yang dijalankannya sama persis dengan yang dulu ditulis di sini, dan **setiap baris adalah perintah utuh** — boleh ditempel apa adanya bila suatu saat perlu mengulang satu langkah saja:

```bash
php artisan down
git pull
composer install --no-dev --optimize-autoloader

# Wajib sebelum build — penjelasannya di bawah.
# Tiga perintah terpisah: `artisan` hanya menerima satu perintah sekali jalan.
php artisan config:clear
php artisan route:clear
php artisan view:clear

npm ci
npm run build

php artisan migrate --force

php artisan config:cache
php artisan route:cache
php artisan view:cache

php artisan queue:restart

# Hanya bila semua langkah di atas berhasil.
php artisan up
```

### Mengapa cache dibersihkan sebelum `npm run build`

`npm run build` menjalankan `php artisan wayfinder:generate`, yang membaca daftar route aplikasi lalu menuliskannya sebagai berkas TypeScript di `resources/js/routes/`. Berkas itu **tidak ikut git** — ia selalu dibuat ulang di server.

Masalahnya, `bootstrap/cache/routes-v7.php` yang ditulis `route:cache` pada deploy SEBELUMNYA masih ada setelah `git pull`. Selama berkas itu ada, Laravel membaca route dari sana dan tidak pernah menyentuh `routes/web.php` maupun berkas route milik modul. Akibatnya route yang baru lahir di rilis ini tidak terlihat, berkas TypeScript-nya tidak dibuat, dan build berhenti:

```
[UNLOADABLE_DEPENDENCY] Could not load ../../../../../resources/js/routes/admin/reports
 10 │ import { exportMethod, finance } from "@/routes/admin/reports";
```

Yang membingungkan: **menjalankan ulang deploy biasanya berhasil.** Bukan karena masalahnya hilang sendiri, melainkan karena `route:cache` di baris terakhir deploy pertama sudah menulis ulang cache-nya dengan route yang baru. Deploy kedua berangkat dari cache yang sudah benar. Gejalanya menyembunyikan sebabnya, dan akan muncul lagi persis seperti itu pada rilis berikutnya yang menambah route.

Tiga perintah `*:clear` di atas aman dijalankan kapan pun: ketiganya hanya menghapus berkas di `bootstrap/cache/`. Jangan menggantinya dengan `optimize:clear` — perintah itu ikut menyentuh cache store, dan akan gagal selama sambungan Redis belum beres.

> **Pembaruan ini sekali saja: perpindahan zona waktu.** Aplikasi pindah dari UTC ke `Asia/Jakarta`, dan migrasi `2026_01_01_002000_shift_stored_timestamps_to_jakarta` menggeser seluruh cap waktu yang sudah tersimpan sebanyak +7 jam. Jadwal acara, tanggal asesmen, dan tanggal transfer yang diketik manusia **tidak** ikut digeser — nilainya memang sudah WIB sejak awal.
>
> Dua hal yang perlu diperhatikan pada pembaruan ini:
>
> 1. **Cadangkan basis data lebih dulu** (lihat bagian 9). Penggeseran ini mengubah data, bukan hanya struktur.
> 2. **Jangan menunda `migrate` setelah `git pull`.** Begitu kode baru hidup, baris yang ditulis sesudahnya sudah WIB; migrasinya tidak dapat membedakan baris lama dari baris baru dan akan menggeser keduanya. Karena itu urutan di atas memakai `php artisan down` lebih dulu, dan `migrate` dijalankan sebelum `up`.
>
> Setelah selesai, periksa `php artisan config:show app.timezone` — isinya harus `Asia/Jakarta`.

`queue:restart` tidak boleh dilewatkan. Pekerja antrean memuat kode ke memori saat dijalankan dan akan terus memakai versi lama sampai di-restart — gejalanya membingungkan, karena situsnya sudah versi baru sementara emailnya masih perilaku lama.

---

## 8. Masalah yang sering muncul

| Gejala                                                                          | Sebab                                                                   | Tindakan                                                                                     |
| ------------------------------------------------------------------------------- | ----------------------------------------------------------------------- | -------------------------------------------------------------------------------------------- |
| Situs polos tanpa CSS                                                           | `public/assets` belum dibangun                                          | `npm run build`                                                                              |
| `Unable to locate file in Vite manifest`                                        | Ada halaman React baru yang belum ikut build                            | `npm run build`                                                                              |
| `UNLOADABLE_DEPENDENCY: Could not load .../resources/js/routes/...` saat build  | Cache route deploy sebelumnya menyembunyikan route baru dari Wayfinder  | `php artisan route:clear` lalu `npm run build` — lihat bagian 7                              |
| `500` tanpa keterangan                                                          | `storage/` tidak dapat ditulis                                          | `chmod -R 775 storage bootstrap/cache`                                                       |
| `/.env` dapat diunduh                                                           | Document root menunjuk ke akar proyek, dan mod_rewrite tidak aktif      | Perbaiki document root ke `public/`                                                          |
| `PhpRedisConnector ... No such file or directory` pada perintah artisan apa pun | `REDIS_HOST` menunjuk Unix socket yang tidak ada, atau dibiarkan kosong | Isi path socket + `REDIS_PORT=0`, atau pindah ke `database`; lalu `php artisan config:clear` |
| Pembayaran online lunas di Duitku tapi tidak di situs                           | Callback tidak sampai                                                   | Lihat tabel `payment_callbacks`; rekonsiliasi otomatis menyusul paling lama 15 menit         |
| Gambar unggahan 404                                                             | `storage:link` gagal atau symlink diblokir                              | Ulangi `php artisan storage:link`                                                            |
| Gambar unggahan **403** — termasuk berkas yang tidak ada                        | Apache menolak seluruh path `/storage`                                  | Lihat **Gambar unggahan 403** di bawah                                                       |
| Perubahan kode tidak tampak                                                     | Konfigurasi masih ter-cache                                             | `php artisan optimize:clear` lalu cache ulang                                                |
| Email tidak pernah sampai, kuota kirim.id tidak berkurang                       | Integrasi belum lengkap, atau antrean tidak jalan                       | Lihat **Email tidak terkirim** di bawah                                                      |

Satu catatan tentang baris terakhir dan Redis: selama sambungan Redis belum beres, **jangan** memakai `optimize:clear` atau `cache:clear`. Keduanya menyentuh cache store dan gagal dengan galat yang sama, sehingga tampak seperti masalah baru. `config:clear`, `route:clear`, dan `view:clear` aman — ketiganya hanya menghapus berkas di `bootstrap/cache/`.

Membaca log:

```bash
tail -f storage/logs/laravel-$(date +%Y-%m-%d).log
```

Perhatikan nama berkasnya: `LOG_STACK=daily`, jadi satu berkas per hari dan **tidak ada** `laravel.log` tanpa tanggal.

### Build gagal: `fetch failed` / `ETIMEDOUT` pada plugin font

```
[plugin laravel:fonts]
TypeError: fetch failed … AggregateError [ETIMEDOUT]
```

Plugin font Laravel mengunduh berkas fontnya dari bunny.net **saat
build**, dan letak cache-nya dipaku ke `node_modules/.cache/...` — yang
baru saja dihapus `npm ci`. Server yang tidak dapat menjangkau bunny.net
akan menggagalkan setiap deploy di langkah ini.

Cache-nya sudah ikut repositori di `resources/fonts/cache`, dan
`deploy.sh` memulihkannya setelah `npm ci` dan sebelum `npm run build`.
Jalankan ulang `./deploy.sh` setelah menarik versi yang memuat langkah
itu; tidak ada yang perlu dikerjakan manual.

Bila galatnya muncul lagi, berarti daftar font di `vite.config.ts`
berubah dan cache-nya perlu diperbarui dari mesin yang punya akses
internet — langkahnya ada di `resources/fonts/README.md`.

---

### Gambar unggahan 403

Gejalanya khas: berkas statis di `public/` (logo, favicon) terbuka
normal, tetapi SELURUH `/storage/...` menjawab 403 — termasuk alamat
berkas yang memang tidak ada.

Penyebabnya bukan izin berkas dan bukan symlink. `/storage` bertabrakan
dengan direktori `storage/` milik Laravel di akar proyek, dan sebagian
hosting menolak alamat itu di tingkat server. Tidak ada aturan
`.htaccess` yang dapat membatalkannya — penolakannya terjadi sebelum
mod_rewrite sempat bekerja.

Cara memastikannya dalam satu perintah: ambil berkas yang sama lewat dua
alamat.

```bash
F=skema/thumbnail/NAMA_BERKAS.png
curl -sI "https://academykita.co.id/storage/$F"        | head -1   # 403
curl -sI "https://academykita.co.id/public/storage/$F" | head -1   # 200
```

Bila yang kedua 200, berkasnya sehat dan hanya awalan alamatnya yang
ditolak.

**Perbaikannya: pindahkan unggahan ke `/media`.**

```bash
cd ~/domains/academykita.co.id/public_html

# Direktori sungguhan di dalam public/, bukan symlink
mkdir -p public/media
cp -a storage/app/public/. public/media/

# printf, BUKAN echo: `echo ... >> .env` menempel ke baris terakhir bila
# berkasnya tidak berakhir dengan baris baru — dan .env yang rusak
# membuat seluruh situs 500.
printf '\nFILESYSTEM_PUBLIC_ROOT=%s/public/media\n' "$(pwd)" >> .env
printf 'FILESYSTEM_PUBLIC_URL=/media\n' >> .env
tail -3 .env   # pastikan kedua baris berdiri sendiri

php artisan config:clear && php artisan config:cache
```

Sisa `public/storage` boleh dibuang setelah gambarnya terbukti tampil.

> **Peringatan.** Jangan pernah menambah baris ke `.env` dengan
> `echo ... >> .env`. Bila berkasnya tidak berakhir dengan baris baru —
> dan `.env` hasil salinan sering begitu — teksnya menempel ke baris
> terakhir, `.env` menjadi tidak terbaca, dan SELURUH situs menjawab 500.
>
> Bila terlanjur: `sed -i 's/}"NAMA_VARIABEL=/}"\nNAMA_VARIABEL=/' .env`,
> lalu `php artisan config:clear`.

Setelah ini **jangan jalankan `php artisan storage:link` lagi** —
unggahan masuk langsung ke `public/media`, tidak ada symlink yang perlu
diikuti siapa pun.

Alamat lama `/storage/...` yang terlanjur tersimpan di dalam isi artikel
tidak ikut berubah. Perbaiki lewat editor, atau biarkan: jumlahnya kecil
selama fitur ini baru dipakai.

---

### Email tidak terkirim

Periksa berurutan — tiga penyebabnya berbeda tetapi gejalanya mirip: tidak ada email, tidak ada galat.

**1. Apakah job-nya dibuat sama sekali?**

```bash
php artisan tinker --execute 'App\Modules\Shared\Models\User::latest()->first()->sendEmailVerificationNotification(); echo "ok";'
tail -20 storage/logs/laravel-$(date +%Y-%m-%d).log
```

**2. Apakah integrasinya lengkap?** Kunci API saja tidak cukup — domain pengirim harus ikut terpilih dan berstatus `active` di kirim.id. Tanpa salah satunya, `isConfigured()` bernilai false dan **setiap email dibuang**, dengan catatan berikut di log dan status "Dilewati" di log pengiriman:

```
Email dilewati: integrasi kirim.id belum dikonfigurasi.
```

Pilih domainnya di `/admin/integrasi`. Bila statusnya belum `active`, catatan DNS-nya belum selesai — itu hambatan #18, bukan masalah kode.

**3. Apakah pekerja antrean jalan?** `SendKirimEmail` adalah job antrean. Tanpa worker, suratnya hanya menumpuk tanpa galat apa pun.

```bash
php artisan queue:work --stop-when-empty      # jalankan sekali, lihat keluarannya
php artisan queue:failed                      # job yang menyerah setelah 5 percobaan
```

Bila ini yang kosong, periksa cron `queue:work` di bagian 5 — dan ingat `QUEUE_CONNECTION=redis`: selama sambungan Redis bermasalah, job-nya gagal sebelum sempat berjalan.

---

## 9. Catatan basis data

Produksi memakai **MariaDB** lewat driver `mariadb` bawaan Laravel, bukan `mysql`. Pengembangan lokal memakai SQLite.

Perbedaan itu punya satu akibat yang perlu disadari: SQLite mengompilasi `lockForUpdate()` menjadi string kosong, sehingga penguncian baris yang mencegah kuota terjual melebihi kapasitas **tidak berlaku sama sekali saat pengembangan**. Perlindungannya baru nyata di MariaDB. Karena itu invariannya dijaga pada kode sumber oleh `tests/Architecture/ConcurrencyGuardTest.php`.

Cadangkan basis data sebelum setiap `migrate`:

```bash
mysqldump -u USER -p NAMA_DATABASE > ~/backup-$(date +%F).sql
```
