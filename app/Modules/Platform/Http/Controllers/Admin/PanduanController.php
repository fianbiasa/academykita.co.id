<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Http\Controllers\Admin;

use App\Modules\Platform\Contracts\HtmlSanitizer;
use App\Modules\Platform\Support\PanduanIndex;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Response;

/**
 * Panduan penggunaan area kerja.
 *
 * Isinya ditulis sebagai Markdown di `resources/panduan/` dan ikut
 * repositori, bukan disimpan di basis data. Panduan adalah bagian dari
 * perangkat lunaknya: ketika sebuah layar berubah, panduannya ikut
 * berubah dalam commit yang sama dan lewat tinjauan yang sama.
 *
 * Tidak publik. Isinya menjelaskan cara kerja bagian dalam lembaga —
 * ambang verifikasi, siapa boleh menyetujui apa — dan itu bukan bacaan
 * calon peserta.
 */
class PanduanController
{
    public function __construct(private readonly HtmlSanitizer $sanitizer) {}

    public function index(Request $request): Response
    {
        return inertia('docs/index', [
            'groups' => PanduanIndex::forOwner($this->isOwner($request)),
        ]);
    }

    public function show(Request $request, string $slug): Response
    {
        $page = PanduanIndex::find($slug, $this->isOwner($request));

        abort_if($page === null, 404);

        return inertia('docs/show', [
            'page' => $page,
            'html' => $this->render($slug),
            'groups' => PanduanIndex::forOwner($this->isOwner($request)),
        ]);
    }

    /**
     * Staf dan Owner sama-sama boleh membaca panduan, tetapi kelompok
     * "Sistem" hanya milik Owner — sama seperti di sidebar. Tidak ada
     * gunanya staf membaca panduan halaman yang tidak dapat ia buka.
     */
    private function isOwner(Request $request): bool
    {
        return $request->user()?->role === UserRole::Owner;
    }

    /**
     * Markdown-nya tetap dibersihkan walau berasal dari repositori.
     *
     * Bukan karena penulisnya tidak dipercaya, melainkan karena Markdown
     * meneruskan HTML mentah apa adanya: satu tempelan dari sumber lain
     * cukup untuk menyelundupkan skrip ke layar setiap staf.
     */
    private function render(string $slug): string
    {
        $path = resource_path("panduan/{$slug}.md");

        abort_unless(is_file($path), 404);

        return (string) $this->sanitizer->clean(
            Str::markdown((string) file_get_contents($path)),
        );
    }
}
