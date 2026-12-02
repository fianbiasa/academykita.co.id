<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Content\Database\Seeders;

use App\Modules\Content\Models\Faq;
use Illuminate\Database\Seeder;

/**
 * Pertanyaan yang sering diajukan.
 *
 * Halaman /faq sudah tayang dan ditautkan dari navigasi, tetapi tabelnya
 * kosong di produksi — pengunjung menemukan halaman hampa. Satu-satunya
 * isi FAQ yang pernah ada tinggal di DemoContentSeeder, yang tidak boleh
 * berjalan di produksi karena juga membuat pengguna dan batch palsu.
 *
 * Jawabannya ditarik dari aturan yang benar-benar berlaku di kode, bukan
 * dikarang: minimum kehadiran dari CertificateEligibility, perlakuan
 * status presensi dari AttendanceStatus, berkas wajib dari
 * DocumentType::required(), tahapan dari EnrollmentStatus, dan kolom
 * pencarian verifikasi dari VerificationController. FAQ yang angkanya
 * meleset lebih buruk daripada tidak ada FAQ sama sekali — pengunjung
 * mengambil keputusan berdasarkan isinya.
 *
 * Yang bergantung pada pengaturan yang dapat berubah — kanal pembayaran,
 * masa berlaku sertifikat, harga — sengaja TIDAK disebutkan angkanya.
 * Jawabannya menunjuk ke tempat angka itu tersaji, sehingga tidak basi
 * begitu pengaturannya diubah.
 *
 * **Tidak pernah menimpa pertanyaan yang sudah ada.** Dicocokkan menurut
 * `question`, sehingga aman dijalankan ulang setiap deploy: suntingan
 * KITA atas jawaban bawaan tidak dikembalikan diam-diam.
 */
class FaqSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->pertanyaan() as $urutan => [$kelompok, $pertanyaan, $jawaban]) {
            if (Faq::where('question', $pertanyaan)->exists()) {
                continue;
            }

            Faq::create([
                'group' => $kelompok,
                'question' => $pertanyaan,
                'answer' => $jawaban,
                'sort_order' => $urutan,
                'is_published' => true,
            ]);
        }
    }

    /**
     * @return list<array{string, string, string}>
     */
    private function pertanyaan(): array
    {
        return [
            // ------------------------------------------------------ Umum
            [
                'umum',
                'Apa itu Academy KITA?',
                'Academy KITA adalah layanan pelatihan dan sertifikasi dari PT Kompetensi Indonesia Training Academy — lembaga pelatihan Keselamatan dan Kesehatan Kerja (K3) sekaligus Tempat Uji Kompetensi (TUK). Kami menyelenggarakan pelatihan K3 untuk perorangan maupun rombongan perusahaan, dengan kurikulum yang menekankan praktik lapangan.',
            ],
            [
                'umum',
                'Sertifikat yang diterbitkan diakui oleh siapa?',
                'Tergantung skema pelatihan yang Anda ikuti. Setiap skema mencantumkan lembaga sertifikasinya masing-masing pada halaman skema — di antaranya BNSP, Kementerian Ketenagakerjaan, dan Migas. Periksa bagian lembaga sertifikasi pada halaman skema sebelum mendaftar, karena inilah yang menentukan pengakuan sertifikat Anda di tempat kerja.',
            ],
            [
                'umum',
                'Apakah pelatihan bisa diadakan khusus untuk perusahaan kami?',
                'Bisa. Selain batch terbuka yang jadwalnya kami umumkan, kami juga menyelenggarakan batch in-house khusus satu perusahaan — pesertanya hanya karyawan Anda, dan jadwalnya disesuaikan. Silakan hubungi kami melalui halaman Kontak atau WhatsApp untuk membicarakan kebutuhan, jumlah peserta, dan lokasinya.',
            ],
            [
                'umum',
                'Bagaimana cara menghubungi Academy KITA?',
                'Email: halo@academykita.co.id. WhatsApp: +62 813-9449-099. Kantor kami berada di Ruko Ketandan Timur No. 47, Jl. Wonosari Km 6, Sorowajan, Banguntapan, Kabupaten Bantul, Daerah Istimewa Yogyakarta 55198. Anda juga dapat mengirim pesan lewat halaman Kontak di situs ini.',
            ],

            // ---------------------------------------------- Pendaftaran
            [
                'pendaftaran',
                'Bagaimana cara mendaftar pelatihan?',
                'Seluruhnya daring. Pilih skema pelatihan yang Anda inginkan, lihat jadwal batch yang tersedia, lalu tekan tombol daftar pada batch yang cocok. Anda akan diminta membuat akun bila belum punya. Setelah itu lengkapi data diri, unggah berkas persyaratan, dan selesaikan pembayaran. Seluruh prosesnya dapat Anda pantau dari area peserta.',
            ],
            [
                'pendaftaran',
                'Berkas apa saja yang harus saya unggah?',
                'Tiga berkas wajib untuk setiap pendaftaran: KTP, ijazah terakhir, dan pas foto. Sebagian pelatihan meminta tambahan seperti CV, surat keterangan sehat, surat pengalaman kerja, NPWP, atau sertifikat pendukung. Daftar yang berlaku untuk Anda tampil di halaman pendaftaran. Berkas diterima dalam format PDF, JPG, atau PNG, dengan ukuran maksimal 5 MB per berkas.',
            ],
            [
                'pendaftaran',
                'Apa arti status pendaftaran saya?',
                'Menunggu Berkas: persyaratan Anda belum lengkap. Menunggu Pembayaran: berkas sudah lengkap, tagihan belum lunas. Lunas: pembayaran kami terima dan sedang diperiksa staf. Terverifikasi: berkas dan pembayaran dinyatakan sah, kursi Anda aman. Aktif: pelatihan sedang berjalan. Selesai: pelatihan tuntas dan sertifikat siap diproses.',
            ],
            [
                'pendaftaran',
                'Berapa lama proses verifikasi pendaftaran?',
                'Staf kami memeriksa berkas dan pembayaran pada hari kerja. Bila ada berkas yang kurang jelas atau tidak sesuai, Anda akan kami hubungi melalui email atau WhatsApp yang terdaftar, dan status pendaftaran kembali ke Menunggu Berkas sampai penggantinya diunggah. Pastikan nomor dan email Anda aktif agar pemberitahuannya sampai.',
            ],
            [
                'pendaftaran',
                'Apakah saya bisa membatalkan atau pindah batch?',
                'Hubungi kami sesegera mungkin melalui WhatsApp atau email, sebelum pelatihan dimulai. Pembatalan melepaskan kursi Anda kembali ke kuota, dan mendaftar lagi berarti mengulang prosesnya dari awal. Ketentuan biaya untuk pembatalan dan perpindahan jadwal diatur dalam Syarat & Ketentuan.',
            ],

            // ----------------------------------------------- Pembayaran
            [
                'pembayaran',
                'Bagaimana cara membayar biaya pelatihan?',
                'Pembayaran dilakukan daring dari area peserta. Setelah berkas Anda lengkap, tagihan muncul di halaman pendaftaran lengkap dengan pilihan kanal pembayaran yang sedang kami layani — antara lain virtual account bank dan dompet digital. Pilih kanalnya, ikuti petunjuk yang tampil, dan status pendaftaran berubah sendiri begitu pembayaran kami terima.',
            ],
            [
                'pembayaran',
                'Berapa biaya pelatihannya?',
                'Biaya berbeda menurut skema dan batch. Pada halaman setiap skema tercantum harga mulai dari batch termurah yang sedang terjadwal. Bila tidak ada batch yang dijadwalkan, halaman itu menampilkan "hubungi kami" — artinya jadwal dan biayanya belum ditetapkan, dan Anda dapat menanyakannya langsung kepada kami.',
            ],
            [
                'pembayaran',
                'Apakah perusahaan bisa membayarkan biaya karyawannya?',
                'Bisa. Untuk pembayaran atas nama perusahaan, beberapa karyawan sekaligus, atau yang memerlukan dokumen penagihan tersendiri, silakan hubungi kami lebih dulu agar pendaftarannya kami siapkan sebagai rombongan korporat. Dengan begitu tagihannya digabung dan tidak perlu dibayar satu per satu.',
            ],

            // ------------------------------------------------ Pelatihan
            [
                'pelatihan',
                'Apa bedanya pelatihan tatap muka, daring, dan hibrida?',
                'Tatap muka: seluruh pertemuan berlangsung di lokasi pelatihan. Daring: seluruh pertemuan berlangsung lewat tautan rapat daring yang kami bagikan. Hibrida: sebagian pertemuan di lokasi dan sebagian daring. Metode yang dipakai tercantum pada setiap batch, jadi periksa bagian itu sebelum mendaftar — terutama bila Anda berasal dari luar kota.',
            ],
            [
                'pelatihan',
                'Bagaimana kehadiran saya dicatat?',
                'Kehadiran dicatat per pertemuan, bukan sekali untuk seluruh pelatihan. Pada pelatihan tatap muka presensi dilakukan di tempat, sedangkan pertemuan daring tercatat melalui sistem. Rekapitulasi kehadiran Anda dapat dilihat kapan saja dari halaman pendaftaran di area peserta.',
            ],
            [
                'pelatihan',
                'Berapa kehadiran minimum agar sertifikat bisa terbit?',
                'Minimal 80 persen dari seluruh pertemuan. Datang terlambat tetap dihitung hadir selama Anda mengikuti pertemuannya. Ketidakhadiran dengan izin yang disetujui tidak dihitung hadir, tetapi juga tidak menurunkan persentase Anda — pertemuan itu dikeluarkan dari perhitungan. Yang menurunkan persentase adalah ketidakhadiran tanpa izin.',
            ],
            [
                'pelatihan',
                'Apa itu kelas online yang menyertai pelatihan?',
                'Sebagian pelatihan dilengkapi kelas online berisi materi, video, dan latihan yang dapat Anda akses sendiri. Aksesnya terbuka otomatis begitu pendaftaran Anda diverifikasi. Bila pelatihan Anda memiliki kelas online, menyelesaikannya menjadi salah satu syarat terbitnya sertifikat.',
            ],
            [
                'pelatihan',
                'Apakah kuis di kelas online mempengaruhi kelulusan saya?',
                'Tidak. Kuis di kelas online adalah latihan mandiri untuk mengukur pemahaman Anda sendiri — nilainya tidak menentukan kelulusan, tidak menentukan terbitnya sertifikat, dan tidak dilaporkan sebagai penilaian. Anda boleh mengerjakannya berulang kali. Yang menentukan adalah kehadiran, penyelesaian materi, dan — untuk sertifikat kompetensi — hasil asesmen.',
            ],

            // ----------------------------------------------- Sertifikat
            [
                'sertifikat',
                'Apa saja syarat agar sertifikat saya terbit?',
                'Pendaftaran Anda sudah diverifikasi, kehadiran memenuhi batas minimum, dan — bila pelatihan Anda memiliki kelas online — kelas itu sudah diselesaikan. Khusus sertifikat kompetensi ada satu syarat lagi: hasil asesmen Anda harus dinyatakan kompeten. Bila ada syarat yang belum terpenuhi, alasannya dapat Anda tanyakan kepada staf kami.',
            ],
            [
                'sertifikat',
                'Apa bedanya sertifikat pelatihan dan sertifikat kompetensi?',
                'Sertifikat pelatihan menyatakan bahwa Anda telah mengikuti pelatihan — syaratnya kehadiran dan penyelesaian materi. Sertifikat kompetensi menyatakan bahwa Anda telah diuji dan dinyatakan kompeten, sehingga mensyaratkan asesmen dengan hasil kompeten. Jenis sertifikat yang diterbitkan mengikuti skema yang Anda ambil dan tercantum pada halaman skemanya.',
            ],
            [
                'sertifikat',
                'Berapa lama masa berlaku sertifikat?',
                'Berbeda menurut skema dan lembaga sertifikasinya. Masa berlaku tercantum pada halaman setiap skema dan tercetak pada sertifikat Anda. Bila masa berlakunya habis, Anda perlu mengikuti pelatihan penyegaran atau sertifikasi ulang sesuai ketentuan lembaga sertifikasi yang bersangkutan.',
            ],
            [
                'sertifikat',
                'Bagaimana memastikan sebuah sertifikat Academy KITA asli?',
                'Gunakan halaman Verifikasi Sertifikat di situs ini. Masukkan nomor sertifikatnya, dan sistem menampilkan data pemilik beserta status sertifikat itu — termasuk bila sudah dicabut. Perusahaan yang ingin memeriksa keaslian sertifikat calon karyawan dapat memakai halaman yang sama tanpa perlu membuat akun.',
            ],
            [
                'sertifikat',
                'Sertifikat saya hilang atau rusak, bagaimana?',
                'Salinan digital sertifikat Anda tersedia di area peserta dan dapat diunduh ulang kapan saja selama akun Anda aktif. Untuk kebutuhan cetak ulang atau surat keterangan resmi, silakan hubungi kami melalui email atau WhatsApp dengan menyebutkan nomor sertifikat Anda.',
            ],
        ];
    }
}
