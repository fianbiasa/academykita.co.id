import { router } from '@inertiajs/react';
import type { VisitOptions } from '@inertiajs/core';

/**
 * Pengiriman DELETE, PUT, dan PATCH lewat POST dengan `_method`.
 *
 * Hosting produksi KITA menolak ketiga metode itu di tingkat server:
 * permintaannya dibalas 403 oleh Apache dan tidak pernah sampai ke
 * Laravel. Akibatnya seluruh tombol hapus di area kerja diam — tidak
 * ada galat di log aplikasi, tidak ada pesan di layar, hanya halaman
 * yang memuat ulang dengan data yang masih utuh.
 *
 * Formulir tidak ikut terkena karena Wayfinder sudah lama memakai cara
 * yang sama: `.form()` menghasilkan aksi POST dengan `_method` di dalam
 * badannya. Itulah sebabnya menyimpan perubahan berfungsi sementara
 * menghapus tidak — perbedaan yang membingungkan sampai log server
 * dibaca.
 *
 * Penyamaran metode ini didukung Laravel sendiri dan bukan akal-akalan:
 * `Request` memeriksa `_method` sebelum menentukan metode permintaan.
 *
 * Jalan keluar yang sebenarnya tetap meminta hosting mengizinkan ketiga
 * metode itu. Sampai terjadi, berkas ini yang menjaga area kerja tetap
 * dapat dipakai.
 */
function kirim(
    metode: 'delete' | 'put' | 'patch',
    url: string,
    data: Record<string, unknown> = {},
    options: VisitOptions = {},
): void {
    router.post(url, { ...data, _method: metode }, options);
}

export function hapus(url: string, options: VisitOptions = {}): void {
    kirim('delete', url, {}, options);
}

export function perbarui(
    url: string,
    data: Record<string, unknown> = {},
    options: VisitOptions = {},
): void {
    kirim('put', url, data, options);
}
