## Untuk apa halaman ini

Kredensial layanan luar. Hanya Owner. Isinya **tersimpan terenkripsi**
dan tidak pernah ditampilkan kembali secara utuh.

## kirim.id — pengiriman email

Seluruh email keluar melewatinya: e-tiket, konfirmasi pembayaran,
pengingat, dan pemberitahuan ke staf.

1. Isi kunci API.
2. Pilih domain pengirim yang sudah terverifikasi di kirim.id.
3. Isi alamat dan nama pengirim.
4. Tekan **Uji** untuk memastikan sambungannya hidup.
5. Daftarkan webhook agar status terkirim dan gagal kembali tercatat.

**Bila belum terisi, seluruh email dibuang diam-diam.** Tidak ada yang
menerima apa pun dan tidak ada galat yang tampil di layar.

## Duitku — pembayaran online

1. Isi kode merchant dan kunci API.
2. Nyalakan mode sandbox saat menguji; matikan sebelum dipakai nyata.
3. Begitu terisi, peserta dapat memilih **Bayar Online** di halaman
   tagihannya — virtual account, QRIS, atau e-wallet.

## Yang sering keliru

- **Lupa mematikan sandbox.** Pembayaran nyata tidak akan pernah masuk.
- **Menukar kunci sandbox dengan kunci produksi.**
- **Menaruh kredensial ini di berkas `.env`.** Tempatnya di sini, dalam
  keadaan terenkripsi.
