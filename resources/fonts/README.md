# Cache font untuk build

Isi `cache/` adalah salinan mentah dari
`node_modules/.cache/laravel-vite-plugin/fonts`, yaitu berkas CSS dan
`.woff2` yang diunduh plugin font Laravel dari bunny.net. Namanya hash
dari alamat unduhannya, karena itu tanpa ekstensi dan tidak terbaca.

## Kenapa ikut repositori

Plugin itu mengunduh fontnya **saat build**, dan letak cache-nya dipaku ke
`node_modules/.cache/...` — tidak dapat dikonfigurasi. `npm ci` menghapus
seluruh `node_modules`, sehingga setiap deploy wajib menjangkau bunny.net.

Hosting produksi tidak selalu bisa. Build pernah gagal dengan
`TypeError: fetch failed … ETIMEDOUT` dan menghentikan deploy di tengah
jalan, meninggalkan situs di mode pemeliharaan.

`deploy.sh` menyalin isi direktori ini kembali ke tempatnya setelah
`npm ci` dan sebelum `npm run build`, sehingga build tidak pernah
menyentuh jaringan untuk font.

## Kapan perlu diperbarui

Hanya ketika daftar font di `vite.config.ts` berubah. Nama berkas di sini
adalah hash dari alamat unduhannya, sehingga font baru berarti kunci baru
yang belum ada di sini — dan build akan kembali mencoba mengunduh.

Perbarui dari mesin yang punya akses internet:

```bash
rm -rf node_modules/.cache/laravel-vite-plugin/fonts
npm run build
cp -a node_modules/.cache/laravel-vite-plugin/fonts/. resources/fonts/cache/
```

Lalu commit perubahannya. `FontCacheTest` menjaga agar direktori ini
tidak pernah kosong dan langkah pemulihannya tidak hilang dari
`deploy.sh`.
