#!/usr/bin/env bash
#
# academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
#
# Pembaruan produksi. Dijalankan dari direktori domain:
#
#     cd ~/public_html && ./deploy.sh
#
# Berhenti pada langkah pertama yang gagal, dan TIDAK menyalakan kembali
# situsnya. Itu disengaja: build yang gagal meninggalkan kode PHP versi
# baru di atas aset versi lama, dan migrasi yang gagal meninggalkan kode
# baru di atas basis data lama. Menyalakan situs dalam dua keadaan itu
# berarti menyajikan halaman rusak kepada peserta — lebih buruk daripada
# halaman pemeliharaan.
#
# Urutannya mengikuti DEPLOY.md bagian 7; penjelasan tiap langkah ada di
# sana, termasuk mengapa cache dibersihkan SEBELUM build.

set -euo pipefail

# Nama langkah yang sedang berjalan, dibaca penangkap galat di bawah.
LANGKAH='persiapan'

merah() { printf '\033[0;31m%s\033[0m\n' "$1"; }
hijau() { printf '\033[0;32m%s\033[0m\n' "$1"; }
judul() { printf '\n\033[1;34m▸ %s\033[0m\n' "$1"; }

saat_gagal() {
    local kode=$?

    merah ''
    merah "══ DEPLOY BERHENTI ══"
    merah "Langkah yang gagal : ${LANGKAH}"
    merah "Kode keluar        : ${kode}"
    merah ''
    merah 'Situs SENGAJA dibiarkan dalam mode pemeliharaan.'
    merah ''
    echo  'Yang harus dilakukan:'
    echo  '  1. Baca pesan galat di atas baris ini — penyebabnya ada di sana.'
    echo  '  2. Perbaiki, lalu jalankan ulang ./deploy.sh. Aman diulang.'
    echo  ''
    echo  'Kalau Anda memutuskan menyalakannya kembali apa adanya:'
    echo  ''
    echo  '      php artisan up'
    echo  ''
    echo  'Pertimbangkan dulu: bila kegagalannya terjadi SESUDAH `git pull`,'
    echo  'kode di server sudah versi baru sementara aset atau basis datanya'
    echo  'belum. Menyalakannya berarti menyajikan keadaan campuran itu.'

    exit "${kode}"
}

trap saat_gagal ERR

# --- Pagar sebelum menyentuh apa pun -----------------------------------------

if [[ ! -f artisan || ! -f package.json ]]; then
    merah 'Bukan direktori proyek: artisan atau package.json tidak ditemukan.'
    merah "Sekarang berada di: $(pwd)"
    exit 1
fi

if [[ ! -f .env ]]; then
    merah '.env tidak ditemukan. Ini pemasangan pertama — ikuti DEPLOY.md bagian 3.'
    exit 1
fi

# --- Jalannya deploy ----------------------------------------------------------

judul 'Menyalakan mode pemeliharaan'
LANGKAH='php artisan down'
php artisan down

judul 'Mengambil kode terbaru'
LANGKAH='git pull'
git pull

judul 'Memasang dependensi PHP'
LANGKAH='composer install'
composer install --no-dev --optimize-autoloader

# Wajib sebelum build. Cache route dari deploy sebelumnya membuat Laravel
# tidak pernah membaca berkas route yang sebenarnya, sehingga route baru
# tidak terlihat oleh `wayfinder:generate` dan build gagal mencari berkas
# TypeScript yang tidak pernah dibuat. Lihat DEPLOY.md bagian 7.
#
# Bukan `optimize:clear` — perintah itu ikut menyentuh cache store dan
# gagal selama sambungan Redis belum beres.
judul 'Membersihkan cache config, route, dan view'
LANGKAH='artisan *:clear'
php artisan config:clear
php artisan route:clear
php artisan view:clear

judul 'Memasang dependensi JS dan membangun aset'
LANGKAH='npm ci && npm run build'
npm ci

# Plugin font Laravel mengunduh berkas font dari bunny.net SAAT BUILD, dan
# letak cache-nya dipaku ke node_modules/.cache — yang baru saja dihapus
# `npm ci`. Hosting yang tidak dapat menjangkau bunny.net membuat build
# gagal dengan ETIMEDOUT dan menghentikan deploy di tengah jalan.
# Lihat resources/fonts/README.md.
mkdir -p node_modules/.cache/laravel-vite-plugin/fonts
cp -a resources/fonts/cache/. node_modules/.cache/laravel-vite-plugin/fonts/

npm run build

judul 'Menjalankan migrasi'
LANGKAH='php artisan migrate --force'
php artisan migrate --force

# Isi bawaan yang hidup di git, bukan diketik di halaman admin: halaman
# hukum, FAQ, dan kunci pengaturan baru. Tanpa langkah ini seedernya
# ikut terdeploy tetapi tidak pernah berjalan — halaman Kebijakan
# Privasi dan Syarat & Ketentuan berakhir 404 di produksi, dan /faq
# tayang kosong.
#
# KELASNYA DISEBUT EKSPLISIT, dan itu disengaja. `db:seed` tanpa kelas
# menjalankan DatabaseSeeder, yang juga memanggil TrainingCatalogSeeder
# — dan seeder itu memakai updateOrCreate, sehingga menimpa nama, slug,
# metode pelaksanaan, masa berlaku, dan status terbit setiap skema pada
# setiap deploy. Hal itu benar-benar terjadi 2 Desember 2026.
#
# IsiBawaanSeeder memuat hanya seeder yang terbukti tidak pernah
# menimpa. Jangan menggantinya dengan `db:seed` polos.
judul 'Menanam isi bawaan'
LANGKAH='php artisan db:seed --class=Database\\Seeders\\IsiBawaanSeeder --force'
php artisan db:seed --class='Database\Seeders\IsiBawaanSeeder' --force

# Tabel pengaturan di-cache sebagai satu entri. Migrasi yang menambah
# baris pengaturan menulis lewat query builder, sehingga entri lamanya
# tetap bertahan dan baris barunya tidak pernah terbaca — pernah terjadi
# pada tarif komisi afiliasi, yang akibatnya setiap komisi lahir Rp0.
judul 'Mengosongkan cache pengaturan'
LANGKAH='php artisan platform:flush-settings'
php artisan platform:flush-settings

judul 'Menyimpan ulang cache'
LANGKAH='artisan *:cache'
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Pekerja antrean memuat kode ke memori saat dijalankan dan akan terus
# memakai versi lama sampai di-restart. Gejalanya membingungkan: situsnya
# sudah versi baru sementara emailnya masih perilaku lama.
judul 'Memberi sinyal restart kepada pekerja antrean'
LANGKAH='php artisan queue:restart'
php artisan queue:restart

judul 'Mematikan mode pemeliharaan'
LANGKAH='php artisan up'
php artisan up

trap - ERR
hijau ''
hijau '══ DEPLOY SELESAI ══'
hijau 'Situs sudah hidup kembali.'
