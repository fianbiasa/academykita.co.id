/**
 * Alamat berkas unggahan publik.
 *
 * Awalannya datang dari server, tidak ditulis keras. `/storage`
 * bertabrakan dengan direktori `storage/` milik Laravel di akar proyek,
 * dan sebagian hosting menolak alamat itu di tingkat server — 403 untuk
 * seluruh isinya, bahkan untuk berkas yang tidak ada, dan tidak ada
 * aturan .htaccess yang dapat membatalkannya.
 *
 * Satu-satunya jalan keluar adalah mengganti awalannya. Itu mustahil
 * ketika awalan itu tersebar di dua puluh berkas — dan itulah keadaan
 * sebelum berkas ini ada.
 *
 * State modul, bukan hook, dengan alasan yang sama seperti lib/i18n.ts:
 * nilainya dibaca juga oleh kode di luar React.
 */
let awalan = '/storage';

/**
 * Dipanggil sekali saat aplikasi dirakit, dan lagi pada setiap kunjungan
 * berhasil — sama seperti kamus bahasa.
 */
export function configureMedia(props: { mediaBase?: string }): void {
    if (typeof props.mediaBase === 'string' && props.mediaBase !== '') {
        awalan = props.mediaBase.replace(/\/+$/, '');
    }
}

/**
 * Null masuk, null keluar: kolom path unggahan boleh kosong, dan
 * komponen pemanggilnya memang sudah menyembunyikan dirinya saat kosong.
 */
export function mediaUrl(path: string | null | undefined): string | null {
    if (path === null || path === undefined || path === '') {
        return null;
    }

    return `${awalan}/${path.replace(/^\/+/, '')}`;
}
