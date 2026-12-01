# FITUR — academykita.co.id

|             |                 |
| ----------- | --------------- |
| **Versi**   | 1.1             |
| **Tanggal** | 1 Desember 2026 |

Dokumen ini merinci setiap fitur dan menandai **fase** pembangunannya. Status pengerjaan dilacak terpisah di [PROGRESS.md](PROGRESS.md).

**Legenda fase:** `F0` Fondasi · `F1` Web Publik · `F2` Pendaftaran & Pembayaran · `F3` LMS · `F4` Sertifikat & Asesmen · `F5` Event · `F6` Laporan & Penyempurnaan

---

## Daftar Isi

- [A. Website Publik](#a-website-publik)
- [B. Peserta](#b-peserta)
- [C. Mentor / Coach](#c-mentor--coach)
- [D. Staff](#d-staff)
- [E. Owner](#e-owner)
- [F. Fitur Lintas Peran](#f-fitur-lintas-peran)
- [G. Program Afiliasi](#g-program-afiliasi-f6)

---

## A. Website Publik

### A1. Beranda `F1`

Halaman pendaratan utama, disusun untuk mengubah pengunjung jadi pendaftar.

| Bagian          | Isi                                                                                                    |
| --------------- | ------------------------------------------------------------------------------------------------------ |
| Hero            | Judul utama, proposisi nilai, CTA ganda: "Lihat Program Pelatihan" & "Jadwal Terdekat"                 |
| Statistik       | Jumlah peserta terlatih, skema tersedia, mitra perusahaan, tahun pengalaman                            |
| Bidang unggulan | 3 kartu: K3 Umum & Migas · K3 Listrik & Tambang · Alat Berat, Lifting & Scaffolding                    |
| Skema populer   | 6 skema dengan `is_featured = true`                                                                    |
| Jadwal terdekat | 4 batch berstatus `open` dengan tanggal terdekat + sisa kuota                                          |
| Mengapa KITA    | 4 pembeda: Kurikulum Aplikatif (70% praktik), Sertifikasi Resmi, Mentor Berpengalaman, Networking Luas |
| Nilai KITA      | Kompeten · Inovatif · Terpercaya · Adaptif                                                             |
| Testimoni       | Carousel dari `testimonials`                                                                           |
| Mitra           | Logo LSP & LPK dari `partners`                                                                         |
| Artikel terbaru | 3 artikel blog                                                                                         |
| CTA korporat    | Ajakan untuk In-House Training                                                                         |

### A2. Tentang Kami `F1`

Profil lembaga, visi & misi, nilai KITA, struktur personil (7 orang beserta jabatan dan tanggung jawabnya), serta **tabel legalitas** lengkap: SK AHU, NIB, NPWP, alamat, dan status operasional sebagai TUK.

### A3. Katalog Skema Pelatihan `F1`

- Daftar 17 skema dengan kartu: thumbnail, nama (ID/EN), bidang, durasi, badan sertifikasi, harga mulai, jumlah batch dibuka.
- **Filter:** bidang unggulan, metode penyelenggaraan (offline/online/hybrid), badan sertifikasi, rentang harga.
- **Pencarian** nama & kode skema.
- **Urutkan:** populer, harga, nama, jadwal terdekat.

### A4. Detail Skema `F1`

| Bagian               | Isi                                                                                |
| -------------------- | ---------------------------------------------------------------------------------- |
| Header               | Nama ID & EN, kode, bidang, badan sertifikasi, masa berlaku sertifikat             |
| Deskripsi            | Penjelasan lengkap program                                                         |
| Sasaran peserta      | Siapa yang cocok mengikuti                                                         |
| Persyaratan          | Daftar prasyarat (pendidikan, pengalaman, berkas)                                  |
| Capaian pembelajaran | Yang dikuasai setelah lulus                                                        |
| Unit kompetensi      | Daftar unit SKKNI dari `scheme_units`                                              |
| Fasilitas            | Modul, konsumsi, APD, sertifikat                                                   |
| Jadwal batch         | Tabel batch yang dibuka: tanggal, lokasi, metode, harga, sisa kuota, tombol daftar |
| Mentor               | Pengajar yang biasa mengampu skema ini                                             |
| Brosur               | Unduh PDF                                                                          |
| Skema terkait        | 3 skema lain di bidang yang sama                                                   |
| FAQ                  | Pertanyaan khusus skema ini                                                        |
| CTA                  | "Daftar Sekarang" & "Tanya Lewat WhatsApp"                                         |

Dilengkapi structured data schema.org `Course` untuk SEO.

### A5. Jadwal Pelatihan `F1`

Kalender dan daftar seluruh batch terbuka lintas skema. Filter: bulan, bidang, lokasi, metode. Menampilkan indikator kuota ("Sisa 3 kursi", "Hampir penuh", "Penuh").

### A6. Detail Batch `F1`

Informasi penyelenggaraan konkret: rentang tanggal, rincian sesi harian, lokasi + peta, harga (termasuk early bird bila berlaku), kuota tersisa, batas pendaftaran, mentor pengampu, dan tombol daftar.

### A7. Katalog Kelas Online `F3`

Daftar `courses` yang dapat diakses, dibedakan antara kelas yang menyertai batch (`enrolled_only`), kelas yang bisa dibeli langsung (`purchasable`), dan kelas gratis. Kelas `purchasable` punya tombol beli sendiri di halamannya: tagihannya terbit lewat kontrak Billing yang sama dengan pendaftaran dan tiket acara, dan aksesnya dibuka otomatis setelah lunas — tidak perlu mengikuti batch. Pelajaran bertanda `is_preview` dapat dicoba tanpa mendaftar.

### A8. Seminar & Event `F5`

Daftar event mendatang dan arsip event lampau. Kartu menampilkan tanggal, tipe (seminar/workshop/webinar/gathering), lokasi atau tautan daring, harga (atau "Gratis"), dan sisa kuota. Halaman detail memuat rundown, profil pembicara, dan form pendaftaran. Structured data schema.org `Event`.

### A9. Blog `F1`

- Daftar artikel dengan paginasi, filter kategori dan tag, serta pencarian.
- Halaman artikel: sampul, penulis, tanggal, estimasi waktu baca, daftar isi, tombol bagikan, artikel terkait.
- Penghitung kunjungan.
- RSS feed.

### A10. Profil Mentor `F1`

Daftar mentor yang dipublikasikan beserta keahlian, sertifikasi, dan penanda asesor berlisensi. Halaman detail per mentor menampilkan bio, pengalaman, dan skema yang diampu.

### A11. Mitra & Kerja Sama `F1`

Menampilkan mitra LSP dan LPK beserta ruang lingkup MoU: penyediaan asesor BNSP, pemanfaatan fasilitas praktik alat berat dan simulator K3, penyelenggaraan pra-asesmen, serta Sertifikasi Jarak Jauh (SJJ) / Paperless Assessment System.

### A12. Pelatihan Perusahaan (In-House) `F1`

Halaman penjualan untuk klien korporat: keunggulan in-house, alur kerja sama, daftar klien, dan **form permintaan** (nama perusahaan, PIC, skema diminati, jumlah peserta, tanggal diinginkan, lokasi, pesan). Masuk ke `corporate_inquiries` dan memicu notifikasi ke Staff.

### A13. Verifikasi Sertifikat `F4`

Dua jalur masuk:

1. Pindai QR di sertifikat → `/verifikasi-sertifikat/{token}`
2. Isi form nomor sertifikat (dibatasi 10 permintaan/menit untuk mencegah pemanenan data)

Menampilkan: nama pemegang, skema, nomor, tanggal terbit, masa berlaku, penerbit, dan status — **Aktif** (hijau), **Kadaluarsa** (kuning), **Dicabut** (merah), atau **Tidak Ditemukan**.

### A14. Kontak `F1`

Alamat kantor + peta tersemat, ketiga nomor kontak tim (Dayat, Nur, Maulana), email resmi, Instagram, jam operasional, form pesan, dan tombol WhatsApp melayang.

### A15. Halaman Statis `F1`

FAQ (dikelompokkan: pendaftaran, pembayaran, pelatihan, sertifikat), Kebijakan Privasi, dan Syarat & Ketentuan. Dikelola lewat tabel `pages`.

### A16. SEO & Berbagi `F1`

Meta title/description per halaman, Open Graph + Twitter Card, `sitemap.xml` dinamis, `robots.txt`, canonical URL, dan structured data `Organization`, `Course`, `Event`, `Article`, `BreadcrumbList`.

---

## B. Peserta

### B1. Pendaftaran Akun `F0`

**Peserta tidak punya kata sandi.** Yang diisi hanyalah nama, email, dan nomor WhatsApp; kode enam angka dikirim ke WhatsApp dan diketik di halaman yang sama. Kode berlaku 5 menit, salah tiga kali kodenya dibuang.

Masuk kembali memakai jalur yang sama lewat `/masuk-whatsapp`: masukkan nomor, terima kode, masuk. Tidak ada "lupa kata sandi", sebab tidak ada kata sandi yang dapat dilupakan.

Owner, Staf, dan Mentor tetap memakai email + kata sandi lewat Fortify, dengan 2FA dan passkey opsional.

Alasannya ada di ARSITEKTUR.md §4b: peserta membuka akun ini beberapa kali seumur hidup, dan kata sandi yang dipakai sejarang itu selalu lupa — jalur pemulihannya adalah tempat alur pendaftaran paling banyak kehilangan orang.

### B2. Dashboard Peserta `F2`

Ringkasan: pelatihan aktif, tugas yang menunggu (berkas belum lengkap, pembayaran belum lunas), sesi terdekat, progres kelas online, dan sertifikat yang dimiliki.

### B3. Alur Pendaftaran Pelatihan `F2`

**Satu halaman, empat langkah** — bukan lagi lima halaman terpisah:

| Langkah         | Isi                                                                  | Validasi                                                      |
| --------------- | -------------------------------------------------------------------- | ------------------------------------------------------------- |
| 1. Pilih jadwal | Konfirmasi skema & batch                                             | Batch `open`, kuota tersisa, belum melewati batas pendaftaran |
| 2. Isi data     | Nama, email, WhatsApp, kota, alamat, dan sisa `participant_profiles` | Nomor WhatsApp valid; data wajib terisi                       |
| 3. Validasi     | Kode enam angka lewat WhatsApp                                       | 5 menit, 3 percobaan                                          |
| 4. Bayar        | Kanal Duitku pilihan admin, atau transfer manual berkode unik        | Perhitungan total, early bird bila berlaku                    |

**Berkas persyaratan diminta setelah pembayaran,** bukan sebelum. Meminta pindaian KTP dan ijazah di tengah jalan menghentikan orang yang berkasnya tidak ada di ponsel saat itu juga — dan yang berhenti di sana jarang kembali. Pengingat berkas dikirim lewat email dan WhatsApp setelahnya.

Peserta yang sudah punya akun dan datanya sudah terverifikasi cukup memilih jadwal lalu membayar; langkah 2 dan 3 dilewati.

Kursi dipesan dengan penguncian baris batch di dalam transaksi, sehingga kuota tidak bisa kelebihan terjual.

### B4. Berkas Saya `F2`

Daftar berkas yang diunggah per pendaftaran, lengkap dengan status (menunggu / disetujui / ditolak beserta alasannya) dan tombol unggah ulang untuk yang ditolak.

### B5. Pembayaran & Invoice `F2`

Riwayat pembayaran, status, batas waktu dengan hitung mundur, tombol lanjutkan pembayaran, unduh invoice PDF, dan unggah bukti transfer untuk jalur manual.

Halaman tagihan **tidak menampilkan semua cara bayar sekaligus**. Yang terlihat hanyalah cara yang sedang dipilih; sisanya ada di balik satu tindakan. Sebelumnya instruksi transfer saja memakan seperempat halaman sebelum peserta sempat memutuskan apa pun.

Untuk Duitku, peserta memilih kanalnya — BCA VA, BNI VA, QRIS, dan seterusnya — **sebelum** meninggalkan situs ini, lengkap dengan logo bank dan biaya layanannya. Yang ditawarkan ditentukan admin.

Untuk transfer manual, nominalnya ditambahi **kode unik tiga digit** supaya staf dapat mencocokkan mutasi rekening tanpa menebak.

### B6. Pelatihan Saya `F2`

Daftar pendaftaran: aktif, menunggu, selesai, dan dibatalkan. Setiap entri menampilkan jadwal sesi, lokasi/tautan meeting, materi yang dibagikan mentor, dan rekap kehadiran.

### B7. Kelas Online `F3`

- Daftar kelas yang bisa diakses + persentase progres.
- Pemutar pelajaran: video (YouTube/Vimeo tersemat), teks, PDF tersemat, atau tautan sesi langsung.
- Navigasi modul dengan penanda selesai.
- Posisi tonton video tersimpan — bisa dilanjutkan dari titik terakhir.
- Mode berurutan opsional: pelajaran berikutnya terkunci sampai yang sebelumnya selesai.
- Lampiran yang bisa diunduh.
- Catatan pribadi per pelajaran.

### B8. Kuis & Ujian `F3`

Pre-test, kuis per modul, dan post-test. Mendukung soal pilihan tunggal, pilihan jamak, benar/salah, dan esai. Dilengkapi pewaktu, pengacakan soal, batas percobaan, hasil beserta kunci dan pembahasan (bila diaktifkan), serta riwayat percobaan.

### B9. Sertifikat Saya `F4`

Daftar sertifikat: nomor, skema, tanggal terbit, masa berlaku, status. Tombol unduh PDF dan bagikan tautan verifikasi. Peringatan otomatis 60 hari sebelum masa berlaku habis.

### B10. Pendaftaran Event `F5`

Riwayat event yang diikuti beserta e-tiket ber-QR untuk check-in di lokasi.

### B11. Pengaturan Akun `F0`

Profil, ganti kata sandi, 2FA, passkey, dan preferensi notifikasi. Sebagian besar sudah tersedia dari starter kit, tetapi seluruh teksnya sudah diterjemahkan ke bahasa Indonesia.

---

## C. Mentor / Coach

### C1. Dashboard Mentor `F3`

Sesi mengajar hari ini dan minggu ini, batch yang sedang ditugaskan, kuis yang menunggu penilaian, dan asesmen terjadwal.

### C2. Batch Saya `F3`

Hanya batch tempat mentor terdaftar di `batch_mentors`. Menampilkan daftar peserta (nama, kontak, status kehadiran) — **tanpa** informasi pembayaran.

### C3. Materi & Sesi `F3`

Unggah materi per sesi (PDF, PPT, dokumen), isi deskripsi dan agenda sesi, serta atur tautan meeting daring.

### C4. Presensi `F3`

Pencatatan kehadiran per sesi: hadir, terlambat, absen, izin. Mendukung pencatatan massal dan check-in QR. Rekap persentase kehadiran per peserta.

### C5. Bank Soal & Kuis `F3`

Membuat kuis, menyusun soal beserta pilihan jawaban (dengan dukungan gambar — penting untuk soal rambu K3 dan APD), menetapkan nilai minimum kelulusan, serta mengatur batas waktu dan jumlah percobaan.

### C6. Penilaian `F3`

Penilaian otomatis untuk soal objektif. Soal esai masuk antrean penilaian manual dengan kolom umpan balik. Rekapitulasi nilai per batch.

### C7. Asesmen Kompetensi `F4`

Khusus mentor dengan `is_assessor = true`. Mencatat pra-asesmen dan asesmen: metode (tatap muka atau SJJ), hasil (kompeten / belum kompeten), nilai, catatan, LSP yang menaungi, dan tanggal rekomendasi penerbitan sertifikat.

### C8. Profil Mentor `F1`

Mengelola bio, keahlian, sertifikasi, foto, dan tautan LinkedIn yang tampil di halaman publik.

---

## D. Staff

### D1. Dashboard Operasional `F1`

Pendaftaran baru hari ini, berkas menunggu verifikasi, pembayaran menunggu konfirmasi, permintaan korporat baru, batch yang akan berjalan dalam 7 hari, dan batch yang belum memenuhi jumlah peserta minimum.

### D2. Manajemen Skema Pelatihan `F1`

CRUD bidang unggulan dan skema: seluruh kolom katalog, unit kompetensi, persyaratan, capaian pembelajaran, fasilitas, unggah thumbnail dan brosur, pengaturan SEO, serta publikasikan/sembunyikan dan pengurutan.

### D3. Manajemen Batch `F1`

CRUD batch beserta penyusun sesi harian, penugasan mentor, pengaturan kuota dan harga (termasuk early bird), serta perubahan status (draft → dibuka → ditutup → berjalan → selesai). Tersedia fungsi duplikasi batch untuk mempercepat penjadwalan berulang.

### D4. Manajemen Pendaftaran `F2`

Daftar seluruh pendaftaran dengan filter status, batch, skema, dan rentang tanggal. Dilengkapi detail pendaftaran, pendaftaran manual oleh staff, impor peserta massal via CSV (untuk in-house), pembatalan dengan alasan, dan ekspor daftar hadir.

### D5. Verifikasi Berkas `F2`

Antrean berkas menunggu tinjauan. Pratinjau berkas tanpa mengunduh, setujui atau tolak dengan alasan, serta notifikasi otomatis ke peserta. Indikator kelengkapan berkas per pendaftaran.

### D6. Verifikasi Pembayaran `F2`

Daftar pembayaran dengan filter status dan penyedia. Untuk transfer manual: pratinjau bukti, cocokkan nominal, setujui atau tolak. Untuk Duitku: status tersinkron otomatis, dengan tombol sinkronisasi manual bila callback gagal. Rekonsiliasi harian.

### D7. Permintaan Korporat `F1`

Pipeline permintaan in-house dengan status: baru → dihubungi → ditawar → negosiasi → menang/kalah. Mencatat nilai penawaran, penanggung jawab, dan catatan tindak lanjut.

### D8. Manajemen Perusahaan `F2`

Basis data klien korporat beserta PIC, riwayat pelatihan, dan penanda mitra untuk ditampilkan di halaman publik.

### D9. Manajemen Kelas Online `F3`

Menyusun course, modul, dan pelajaran; mengatur urutan dengan seret-dan-lepas; menetapkan tipe akses dan harga; menghubungkan course ke skema pelatihan; serta memublikasikan.

### D10. Penerbitan Sertifikat `F4`

Daftar peserta yang memenuhi syarat (lulus asesmen + kehadiran mencukupi + kelas online selesai). Penerbitan satuan atau massal per batch, penomoran otomatis dengan format yang dapat dikonfigurasi, pembuatan PDF dari templat, dan pengiriman notifikasi ke peserta.

### D11. Manajemen Blog `F1`

CRUD artikel dengan editor rich text, kategori dan tag, unggah sampul, pengaturan SEO, penjadwalan publikasi, serta pratinjau draft.

### D12. Manajemen Event `F5`

CRUD event, pengelolaan pendaftar, check-in QR di lokasi, ekspor daftar hadir, dan pengiriman pengumuman massal ke peserta terdaftar.

### D13. Konten Pendukung `F1`

Mengelola testimoni, mitra, FAQ, dan halaman statis.

### D14. Pesan Masuk `F1`

Kotak masuk dari form kontak dengan penandaan status dan penanggung jawab.

### D15. Manajemen Lembaga Sertifikasi `F1`

BNSP, Kemnaker, Migas, dan KITA sendiri dikelola sebagai data, bukan sebagai pilihan yang ditulis di kode. Dulu sebuah enum PHP — menambah lembaga kelima, yang terjadi setiap kali KITA bermitra dengan LSP baru, menuntut deploy.

### D16. Editor Kaya & Gambar `F1`

Artikel, halaman statis, uraian skema, deskripsi acara, dan isi pelajaran ditulis di editor kaya (TipTap), bukan di kotak teks HTML mentah. Gambar diunggah langsung dari editor; petunjuk ukuran sampul ditampilkan di tempat unggahannya.

HTML yang dihasilkan **dibersihkan dengan daftar-izin di sisi server** sebelum disimpan — lihat ARSITEKTUR.md §8. Gambar yang tidak dirujuk isi mana pun dibersihkan oleh perintah terjadwal.

---

## E. Owner

Owner memiliki seluruh kemampuan Staff, ditambah:

### E1. Dashboard Eksekutif `F6`

Pendapatan bulanan dan tahunan beserta tren, jumlah pendaftaran per skema, tingkat konversi (kunjungan → pendaftaran → bayar), tingkat keterisian batch, peringkat skema terlaris, dan kontribusi pendapatan korporat vs perorangan.

### E2. Laporan Keuangan `F6`

Laporan pendapatan per periode, skema, batch, dan metode pembayaran. Daftar piutang (pendaftaran belum lunas), riwayat refund, dan ekspor ke Excel/CSV.

### E3. Laporan Operasional `F6`

Rekapitulasi peserta terlatih, tingkat kelulusan asesmen, rata-rata kehadiran, sertifikat terbit, dan beban mengajar per mentor.

### E4. Manajemen Pengguna `F0`

CRUD akun, penetapan peran, aktivasi dan penonaktifan, serta pemaksaan reset kata sandi. Dapat masuk sebagai pengguna lain (_impersonate_) untuk keperluan dukungan — setiap tindakan ini tercatat di audit log.

### E5. Pengaturan Sistem `F0`

Data perusahaan dan legalitas, informasi kontak dan media sosial, rekening bank, kredensial payment gateway, templat email, templat nomor sertifikat, dan pengaturan SEO global.

### E6. Audit Log `F6`

Riwayat tindakan sensitif dengan filter pengguna, aksi, dan rentang waktu — mencakup verifikasi pembayaran, peninjauan berkas, serta penerbitan dan pencabutan sertifikat.

### E7. Persetujuan Khusus `F4`

Refund pembayaran, pencabutan sertifikat, dan pembatalan batch — tindakan yang tidak dapat dilakukan Staff.

### E8. Integrasi `F2`

Satu halaman untuk seluruh pihak luar. **Tidak ada kredensial di `.env`** — semuanya diisi di sini dan disimpan terenkripsi.

| Integrasi    | Yang diatur                                                                |
| ------------ | -------------------------------------------------------------------------- |
| **Duitku**   | Kode merchant, kunci API, mode sandbox/produksi, dan kanal yang ditawarkan |
| **kirim.id** | Kunci API, domain pengirim, webhook notifikasi, pelacakan konversi         |
| **WaSend**   | Kunci API, nama sesi perangkat, saklar induk                               |

Kanal Duitku ditampilkan dengan **logo bank dan namanya**, bukan kode dua huruf, beserta biaya layanan per kanal. Daftarnya dibaca langsung dari akun merchant dan dapat dimuat ulang kapan saja.

Kolom rahasia yang dikosongkan berarti _pertahankan yang lama_, bukan _kosongkan_.

### E9. Berkas Sertifikat `F4`

Stempel dan tanda tangan diunggah dari halaman Pengaturan, bukan disalin lewat SSH. PNG saja — keduanya dibubuhkan menumpuk di atas garis nama, dan JPEG tidak mengenal transparansi.

---

## F. Fitur Lintas Peran

### F1. Notifikasi `F2`

Dua kanal: **email** lewat kirim.id dan **WhatsApp** lewat WaSend. Keduanya mencatat setiap pesan beserta nasibnya, di `email_messages` dan `whatsapp_messages`.

| Pemicu                            | Penerima         | Kanal                           |
| --------------------------------- | ---------------- | ------------------------------- |
| Kode masuk / pendaftaran          | Peserta          | WhatsApp                        |
| Pendaftaran dibuat                | Peserta + Staff  | Email, WhatsApp, dalam aplikasi |
| Tagihan terbit                    | Peserta          | Email, WhatsApp                 |
| Pembayaran diterima               | Peserta + Staff  | Email, WhatsApp, dalam aplikasi |
| Berkas belum lengkap              | Peserta          | Email, WhatsApp                 |
| Berkas disetujui/ditolak          | Peserta          | Email, dalam aplikasi           |
| Pengingat batch H-3               | Peserta + Mentor | Email                           |
| Pengingat batch H-1               | Peserta          | WhatsApp                        |
| Sertifikat terbit                 | Peserta          | Email                           |
| Sertifikat akan kadaluarsa (H-60) | Peserta          | Email                           |
| Permintaan korporat baru          | Staff            | Email, dalam aplikasi           |
| Kuis esai perlu dinilai           | Mentor           | Dalam aplikasi                  |

**Urutan pesannya mengikuti alur, bukan sebaliknya.** Karena berkas kini diminta setelah pembayaran, pesan "lengkapi berkas" baru dikirim setelah tagihan lunas — sebelumnya ia datang lebih dulu dan menyuruh peserta mengerjakan langkah yang belum ada.

**Kegagalan WhatsApp tidak menghentikan apa pun,** kecuali kode masuk: di sana peserta memang harus diberi tahu, sebab tanpa kodenya ia tidak dapat melanjutkan.

**Status email disamakan ulang tiap jam.** Webhook kirim.id dapat hilang, dan pesan yang sebenarnya sudah sampai akan tertinggal berstatus `sent` selamanya. Sebuah perintah terjadwal menanyakan ulang pesan yang tertinggal dan menyamakan statusnya.

### F2. Pencarian Global `F6`

Pencarian lintas skema, batch, artikel, dan event dari header publik. Di area admin, pencarian juga menjangkau peserta dan perusahaan.

### F3. Ekspor Data `F2`

Ekspor CSV/Excel untuk daftar peserta, daftar hadir, rekap pembayaran, dan daftar sertifikat.

### F4. Satu Tampilan Saja `F6`

**Tidak ada mode terang/gelap.** Starter kit menyediakannya, tetapi dicabut atas keputusan pemilik proyek (30 Nov 2026): KITA punya satu identitas visual, dan dua tema berarti dua rangkaian keputusan warna yang harus dijaga kontrasnya masing-masing.

Pencabutannya sampai ke akar — bukan sekadar tombolnya disembunyikan. Varian `dark:` ikut dibuang dari seluruh berkas, karena tanpa `@custom-variant` Tailwind 4 mengembalikannya ke `prefers-color-scheme` dan kelas yang tertinggal justru akan menyala sendiri di perangkat bertema gelap.

### F5. Responsif Seluler `F1`

Seluruh halaman publik dan dashboard peserta dioptimalkan untuk ponsel — mayoritas peserta mengakses dari perangkat seluler.

**Area kerja ikut, termasuk tabelnya.** Tabel daftar di admin dulu hanya dapat digeser ke samping di layar sempit, dan yang tersembunyi di ujung kanan justru kolom tindakan: Ubah, Salin, Arsipkan. Di bawah lebar `md` tiap baris kini dilipat menjadi kartu label-nilai — satu perubahan di komponen `DataTable` yang berlaku untuk seluruh halaman daftar.

### F6. Dwibahasa ID/EN `F6`

Seluruh halaman publik, halaman autentikasi, acara, dan e-tiket tersedia dalam Bahasa Indonesia dan Inggris. Bahasanya dipilih per sesi, bukan per URL.

Kamusnya dijaga sebuah architecture test: setiap kunci `t('…')` yang dipakai antarmuka harus ada di **kedua** kamus. Kunci yang hilang tidak menimbulkan galat apa pun — React menampilkan kuncinya mentah-mentah, dan `auth.sign_in` pernah terpampang di halaman daftar selama berhari-hari tanpa satu pun tes gagal.

### F7. Panduan Area Kerja `F6`

Panduan di `/docs`, hanya untuk Owner dan Staf: fungsi tiap menu dan langkah kerjanya. Isinya dikelola seperti konten lain, lewat editor kaya.

---

## G. Program Afiliasi `F6`

Mitra yang mengirim pendaftar lewat tautan ber-kode, lalu menerima komisi setelah pembayarannya lunas dan melewati masa tahan.

### G1. Tautan & Atribusi

Setiap afiliat punya kode pada tautan, mis. `academykita.co.id/?ref=KITA01`. Kunjungan dicatat beserta halaman tujuan, asal kedatangan, dan jenis perangkat.

**Pengunjung unik dihitung dari penanda peramban, bukan alamat IP.** Satu kantor di balik satu NAT tampak sebagai satu pengunjung bila dihitung dari IP, sementara satu orang di jaringan seluler tampak sebagai banyak. Memuat ulang halaman juga tidak terhitung sebagai klik baru.

Atribusi berlaku untuk pendaftaran pelatihan **dan** pendaftaran acara.

### G2. Komisi & Masa Tahan

Tarif dapat ditetapkan umum, per afiliat, atau per objek — skema, batch, maupun acara. Tarif yang dipakai **disalin** ke baris komisi saat komisi lahir, supaya perubahan tarif hari ini tidak diam-diam mengubah komisi yang sudah dijanjikan.

Komisi tidak langsung dapat dicairkan. Ada masa tahan, sebab pembayaran dapat dikembalikan dan pendaftaran dapat dibatalkan berminggu-minggu setelah lunas.

### G3. Pencairan

Afiliat meminta pencairan; Owner menyetujui, menandai lunas, atau menolak dengan alasan. Nomor rekening **disalin ke baris pencairan** — afiliat boleh menggantinya kapan saja, dan pencairan yang sudah terjadi harus tetap mencatat ke mana uangnya benar-benar dikirim.

Nomor rekening dan NPWP tersimpan terenkripsi.

### G4. Halaman Afiliat & Admin

Afiliat melihat statistik klik, asal kedatangan, konversi, komisi berjalan, dan riwayat pencairannya sendiri. Owner mengelola afiliat, tarif, dan pencairan dari area kerja; akun yang sudah ada dapat dijadikan afiliat tanpa membuat akun baru.
