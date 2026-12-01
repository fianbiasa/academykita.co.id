<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Content\Database\Seeders;

use App\Modules\Content\Enums\PublishStatus;
use App\Modules\Content\Models\Page;
use Illuminate\Database\Seeder;

/**
 * Kebijakan Privasi dan Syarat & Ketentuan.
 *
 * Keduanya ditautkan dari footer setiap halaman publik, tetapi
 * halamannya tidak pernah ada di produksi — tautannya berakhir 404.
 * Yang tersaji kepada pengunjung adalah lembaga pelatihan yang
 * menjanjikan dua dokumen hukum lalu tidak menyediakan keduanya.
 *
 * Ditanam lewat penyemai, bukan diketik di halaman admin, supaya
 * isinya masuk git dan dapat ditinjau ulang seperti kode. Setiap
 * perubahan sesudahnya tetap dilakukan lewat halaman admin.
 *
 * **Tidak pernah menimpa halaman yang sudah ada.** Penyemai ini
 * dijalankan ulang setiap deploy yang menyertakan db:seed, dan menimpa
 * berarti mengembalikan hasil suntingan KITA ke naskah bawaan —
 * diam-diam, pada dokumen yang justru paling tidak boleh berubah tanpa
 * sepengetahuan siapa pun.
 */
class HalamanHukumSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->halaman() as [$slug, $judul, $metaDeskripsi, $isi]) {
            if (Page::where('slug', $slug)->exists()) {
                continue;
            }

            Page::create([
                'slug' => $slug,
                'title' => $judul,
                'content' => $isi,
                'meta_title' => $judul,
                'meta_description' => $metaDeskripsi,
                'status' => PublishStatus::Published,
            ]);
        }
    }

    /**
     * @return list<array{0: string, 1: string, 2: string, 3: string}>
     */
    private function halaman(): array
    {
        return [
            [
                'kebijakan-privasi',
                'Kebijakan Privasi',
                'Data pribadi apa yang dikumpulkan academykita.co.id, untuk apa dipakai, '
                    .'kepada siapa diberikan, dan hak Anda atasnya menurut UU PDP.',
                <<<'HTML'
<p><em>Berlaku sejak 2 Desember 2026.</em></p>

<p>Kebijakan ini menjelaskan data pribadi apa yang kami kumpulkan ketika Anda memakai situs academykita.co.id, untuk apa data itu dipakai, kepada siapa diberikan, dan hak apa yang Anda miliki atasnya. Kami menyusunnya mengikuti Undang-Undang Nomor 27 Tahun 2022 tentang Pelindungan Data Pribadi.</p>

<h2>1. Siapa yang mengendalikan data Anda</h2>
<p>Pengendali data pribadi dalam kebijakan ini adalah PT Kompetensi Indonesia Training Academy, beralamat di Km 6, Jl. Wonosari, Ruko Ketandan Timur No.47, Banguntapan, Kabupaten Bantul, Daerah Istimewa Yogyakarta 55198.</p>
<p>Pertanyaan, permintaan akses, atau keberatan dapat dikirim ke alamat email resmi kami yang tercantum di halaman Kontak.</p>

<h2>2. Data yang kami kumpulkan</h2>
<p><strong>Saat Anda mendaftar akun:</strong> nama lengkap, alamat email, dan nomor WhatsApp. Nomor WhatsApp kami verifikasi dengan kode sekali pakai, dan nomor itu pula yang kami pakai untuk menghubungi Anda.</p>
<p><strong>Saat Anda mendaftar pelatihan:</strong> Nomor Induk Kependudukan (NIK), tempat dan tanggal lahir, jenis kelamin, alamat, kota, provinsi, kode pos, pendidikan terakhir, nama perusahaan tempat bekerja, jabatan, lama pengalaman kerja, serta nama dan nomor kontak darurat.</p>
<p><strong>Berkas persyaratan yang Anda unggah:</strong> KTP, ijazah, pas foto, dan — bila skema pelatihannya menuntut — CV, surat keterangan pengalaman kerja, surat keterangan sehat, NPWP, dan sertifikat pendukung.</p>
<p><strong>Data pembayaran:</strong> nomor tagihan, nominal, cara pembayaran, dan status pelunasan. <strong>Kami tidak pernah menerima atau menyimpan nomor kartu, PIN, OTP, atau kredensial perbankan Anda</strong> — semuanya ditangani langsung oleh penyedia pembayaran.</p>
<p><strong>Data teknis:</strong> alamat IP, jenis peramban, dan waktu akses, yang tercatat untuk keamanan dan penelusuran gangguan.</p>

<h2>3. Mengapa data itu kami perlukan</h2>
<ul>
<li><strong>NIK, KTP, ijazah, dan pas foto</strong> dipakai untuk memverifikasi identitas dan kelayakan Anda mengikuti uji kompetensi, serta dicantumkan pada berkas yang diteruskan ke lembaga sertifikasi.</li>
<li><strong>Nomor WhatsApp dan email</strong> dipakai untuk mengirim kode masuk, tagihan, konfirmasi pelunasan, pengingat berkas, dan pengingat jadwal pelatihan.</li>
<li><strong>Data pekerjaan dan pendidikan</strong> dipakai untuk memastikan Anda memenuhi persyaratan skema yang dipilih.</li>
<li><strong>Kontak darurat</strong> dipakai hanya bila terjadi keadaan darurat selama pelatihan praktik.</li>
</ul>
<p>Dasar pemrosesannya adalah pelaksanaan perjanjian antara Anda dan kami, pemenuhan kewajiban hukum sebagai lembaga pelatihan dan Tempat Uji Kompetensi, serta persetujuan Anda untuk hal-hal di luar keduanya.</p>

<h2>4. Kepada siapa data Anda diberikan</h2>
<p>Kami tidak memperjualbelikan data pribadi Anda. Data diberikan terbatas kepada:</p>
<ul>
<li><strong>Lembaga sertifikasi mitra</strong> (antara lain BNSP, Kemnaker, dan LSP terkait) — berisi identitas dan berkas persyaratan, sebatas yang diwajibkan untuk penerbitan sertifikat.</li>
<li><strong>Duitku</strong> — penyedia pembayaran, menerima nama, email, nomor telepon, dan nominal tagihan.</li>
<li><strong>kirim.id</strong> — penyedia pengiriman email, menerima alamat email dan isi pesan operasional.</li>
<li><strong>WaSend</strong> — penyedia pengiriman WhatsApp, menerima nomor WhatsApp dan isi pesan.</li>
<li><strong>Perusahaan pemberi kerja Anda</strong> — hanya bila Anda didaftarkan secara kolektif oleh perusahaan tersebut, dan sebatas status pendaftaran, kehadiran, serta hasil pelatihan.</li>
</ul>
<p>Kami juga dapat membuka data bila diminta secara sah oleh aparat penegak hukum atau pengadilan.</p>

<h2>5. Bagaimana data Anda dijaga</h2>
<ul>
<li>Seluruh lalu lintas situs memakai sambungan terenkripsi (HTTPS).</li>
<li><strong>NIK disimpan dalam bentuk terenkripsi</strong>, bukan teks terbuka.</li>
<li><strong>Berkas yang Anda unggah tidak dapat diakses lewat tautan langsung.</strong> Seluruhnya disimpan di penyimpanan privat dan hanya disajikan kepada Anda sendiri serta staf berwenang, lewat tautan bertanda tangan yang kedaluwarsa.</li>
<li>Akun peserta <strong>tidak memakai kata sandi</strong>. Masuk dilakukan dengan kode enam angka yang dikirim ke WhatsApp Anda, berlaku lima menit dan hangus setelah tiga kali salah.</li>
<li>Tindakan sensitif staf — verifikasi pembayaran, peninjauan berkas, penerbitan dan pencabutan sertifikat — dicatat dalam jejak audit.</li>
</ul>

<h2>6. Berapa lama data disimpan</h2>
<p>Data pendaftaran, kehadiran, dan sertifikat disimpan selama masa berlaku sertifikat dan sesudahnya, selama masih diperlukan untuk verifikasi keabsahan sertifikat oleh pihak ketiga serta untuk memenuhi kewajiban pencatatan sebagai lembaga pelatihan. Berkas persyaratan disimpan selama proses sertifikasi berjalan dan selama diwajibkan lembaga sertifikasi terkait.</p>

<h2>7. Hak Anda</h2>
<p>Berdasarkan UU PDP, Anda berhak untuk:</p>
<ul>
<li>mengetahui data pribadi apa yang kami proses dan memperoleh salinannya;</li>
<li>memperbaiki data yang keliru atau tidak lengkap — sebagian dapat Anda lakukan sendiri lewat halaman Pengaturan Akun;</li>
<li>menarik persetujuan atas pemrosesan yang didasarkan pada persetujuan;</li>
<li>mengajukan keberatan atas pemrosesan tertentu;</li>
<li>meminta penghapusan data.</li>
</ul>
<p>Anda dapat menghapus akun Anda sendiri lewat halaman Pengaturan Akun. Perlu Anda ketahui: <strong>data yang wajib kami simpan sebagai lembaga pelatihan dan Tempat Uji Kompetensi — termasuk catatan kehadiran dan sertifikat yang telah terbit — tidak ikut terhapus</strong>, karena keabsahan sertifikat harus tetap dapat diverifikasi pihak ketiga.</p>

<h2>8. Cookie</h2>
<p>Kami memakai cookie yang diperlukan agar situs berfungsi: menjaga sesi masuk Anda, mengingat pilihan bahasa, dan melindungi formulir dari penyalahgunaan. Kami tidak memasang cookie periklanan maupun pelacak lintas situs.</p>

<h2>9. Anak di bawah umur</h2>
<p>Layanan kami ditujukan bagi peserta berusia 18 tahun ke atas. Kami tidak dengan sengaja mengumpulkan data pribadi anak.</p>

<h2>10. Perubahan kebijakan</h2>
<p>Kebijakan ini dapat kami perbarui. Tanggal berlaku di bagian atas halaman menunjukkan versi terakhir. Perubahan yang berdampak besar akan kami sampaikan lewat email atau WhatsApp.</p>
HTML,
            ],
            [
                'syarat-ketentuan',
                'Syarat & Ketentuan',
                'Ketentuan pendaftaran, pembayaran, kehadiran, dan penerbitan sertifikat '
                    .'pelatihan PT Kompetensi Indonesia Training Academy.',
                <<<'HTML'
<p><em>Berlaku sejak 2 Desember 2026.</em></p>

<p>Syarat dan Ketentuan ini mengatur penggunaan situs academykita.co.id serta pendaftaran pelatihan dan uji kompetensi yang diselenggarakan PT Kompetensi Indonesia Training Academy ("KITA"). Dengan membuat akun atau mendaftar pelatihan, Anda menyatakan telah membaca dan menyetujuinya.</p>

<h2>1. Akun peserta</h2>
<p>Akun peserta <strong>tidak memakai kata sandi</strong>. Anda masuk dengan kode enam angka yang dikirim ke nomor WhatsApp terdaftar. Kode berlaku lima menit dan hangus setelah tiga kali salah.</p>
<p>Karena itu, <strong>nomor WhatsApp Anda adalah kunci akun Anda</strong>. Jagalah kerahasiaan kode yang masuk — kami tidak pernah meminta kode itu lewat telepon, chat, maupun saluran lain. Bila nomor Anda berganti atau hilang, segera hubungi kami agar akun Anda tidak dapat diakses orang lain.</p>
<p>Anda bertanggung jawab atas kebenaran data yang Anda isi. Data identitas yang keliru dapat membuat sertifikat terbit dengan nama atau nomor yang salah, dan perbaikannya tunduk pada ketentuan lembaga sertifikasi.</p>

<h2>2. Pendaftaran pelatihan</h2>
<p>Pendaftaran dianggap sah setelah pembayaran diterima dan berkas persyaratan Anda diverifikasi staf kami.</p>
<p>Kursi dialokasikan berdasarkan urutan pembayaran yang masuk, bukan urutan pendaftaran. Pendaftaran ditutup pada tanggal yang tercantum di halaman batch atau ketika kuota terpenuhi, mana yang lebih dahulu.</p>
<p>Setiap batch memiliki jumlah peserta minimum. Bila sampai batas pendaftaran jumlah itu tidak terpenuhi, <strong>KITA berhak menjadwalkan ulang atau membatalkan batch</strong>, dan akan memberitahu Anda beserta pilihan yang tersedia.</p>

<h2>3. Harga dan pembayaran</h2>
<p>Harga yang berlaku adalah harga yang tercantum pada batch saat Anda mendaftar. Perubahan harga sesudahnya tidak mengubah tagihan yang sudah terbit.</p>
<p>Harga early bird berlaku sampai tanggal yang tercantum pada batch bersangkutan.</p>
<p>Pembayaran dapat dilakukan lewat kanal pembayaran daring yang kami sediakan atau transfer manual ke rekening resmi KITA. Untuk transfer manual, <strong>nominalnya ditambah kode unik tiga angka</strong> — kirimkan tepat sejumlah yang tertera, karena kode itulah yang kami pakai mencocokkan pembayaran Anda.</p>
<p>Tagihan yang tidak dilunasi sampai batas waktunya akan kedaluwarsa, dan kursi Anda dilepas kembali.</p>
<p><strong>KITA tidak pernah meminta pembayaran ke rekening pribadi.</strong> Pastikan rekening tujuan atas nama PT Kompetensi Indonesia Training Academy.</p>

<h2>4. Pembatalan dan pengembalian dana</h2>
<p>Bila <strong>KITA</strong> membatalkan batch, Anda berhak memilih dijadwalkan ulang ke batch berikutnya atau menerima pengembalian dana penuh.</p>
<p>Bila <strong>Anda</strong> membatalkan keikutsertaan, ketentuan pengembalian dana mengikuti kebijakan yang berlaku saat itu. Hubungi kami sebelum pelatihan dimulai untuk mengetahui pilihan yang tersedia.</p>
<p>Peserta yang tidak hadir tanpa pemberitahuan tidak berhak atas pengembalian dana.</p>

<h2>5. Pelaksanaan pelatihan</h2>
<p>Jadwal, lokasi, dan metode pelaksanaan tercantum pada halaman batch masing-masing. KITA dapat mengubah pengajar, ruang, atau urutan materi bila diperlukan, tanpa mengurangi substansi dan durasi pelatihan.</p>
<p>Peserta wajib mengikuti tata tertib di lokasi pelatihan, termasuk penggunaan alat pelindung diri pada sesi praktik. <strong>Peserta yang menolak mematuhi ketentuan keselamatan dapat diminta meninggalkan sesi praktik</strong>, dan ketidakhadiran itu dihitung sebagai tidak hadir.</p>

<h2>6. Kehadiran dan sertifikat</h2>
<p>Sertifikat hanya diterbitkan bila seluruh syarat berikut terpenuhi:</p>
<ul>
<li>pendaftaran telah diverifikasi — pembayaran lunas dan berkas persyaratan disetujui;</li>
<li><strong>kehadiran minimal 80%</strong> dari sesi yang diselenggarakan;</li>
<li>untuk sertifikat kompetensi: dinyatakan <strong>Kompeten</strong> oleh asesor berlisensi;</li>
<li>bila skema disertai kelas online: seluruh materinya diselesaikan.</li>
</ul>
<p>Ketidakhadiran dengan izin yang disetujui tidak menurunkan persentase kehadiran Anda. Keterlambatan tetap dihitung hadir selama Anda mengikuti sesinya.</p>
<p>Masa berlaku sertifikat mengikuti ketentuan skema dan lembaga penerbitnya. Keabsahan setiap sertifikat dapat diperiksa siapa pun lewat halaman Verifikasi Sertifikat.</p>
<p><strong>KITA berhak mencabut sertifikat</strong> yang terbukti diperoleh dengan data palsu, pemalsuan kehadiran, atau kecurangan dalam asesmen.</p>

<h2>7. Kelas online</h2>
<p>Akses kelas online bersifat pribadi dan tidak dapat dipindahtangankan. Materi di dalamnya — video, modul, dan soal — adalah milik KITA dan pemberi lisensinya.</p>
<p>Merekam, mengunduh, menggandakan, atau menyebarkan materi tanpa izin tertulis dilarang, dan dapat berakibat pencabutan akses tanpa pengembalian dana.</p>

<h2>8. Program afiliasi</h2>
<p>Bagi Anda yang mengikuti program afiliasi: komisi lahir setelah pembayaran yang dirujuk dinyatakan lunas, dan baru dapat dicairkan setelah melewati masa tahan. Masa tahan itu ada karena pembayaran dapat dikembalikan dan pendaftaran dapat dibatalkan sesudahnya.</p>
<p>Komisi dibatalkan bila pendaftaran yang mendasarinya batal atau dananya dikembalikan. Promosi dengan cara yang menyesatkan, mengatasnamakan KITA tanpa izin, atau melanggar ketentuan platform iklan dapat berakibat penghentian keikutsertaan dan pembatalan komisi berjalan.</p>

<h2>9. Kekayaan intelektual</h2>
<p>Seluruh isi situs — teks, gambar, logo, modul, dan rancangan — adalah milik KITA kecuali dinyatakan lain. Penggunaan di luar keperluan pribadi Anda sebagai peserta memerlukan izin tertulis.</p>

<h2>10. Batasan tanggung jawab</h2>
<p>KITA berupaya menjaga situs tetap dapat diakses, tetapi tidak menjamin layanan bebas gangguan. Gangguan pada penyedia pembayaran, pengiriman email, atau WhatsApp berada di luar kendali kami.</p>
<p>KITA tidak bertanggung jawab atas kerugian yang timbul dari data yang Anda isi keliru, kelalaian menjaga kerahasiaan kode masuk, atau ketidakhadiran Anda pada pelatihan yang sudah dibayar.</p>

<h2>11. Data pribadi</h2>
<p>Pemrosesan data pribadi Anda diatur dalam <a href="/kebijakan-privasi">Kebijakan Privasi</a>, yang merupakan bagian tidak terpisahkan dari Syarat dan Ketentuan ini.</p>

<h2>12. Perubahan dan hukum yang berlaku</h2>
<p>KITA dapat memperbarui ketentuan ini. Tanggal berlaku di bagian atas halaman menunjukkan versi terakhir, dan perubahan yang berdampak besar akan diberitahukan lewat email atau WhatsApp.</p>
<p>Ketentuan ini tunduk pada hukum Republik Indonesia. Perselisihan diupayakan diselesaikan secara musyawarah terlebih dahulu.</p>
HTML,
            ],
        ];
    }
}
