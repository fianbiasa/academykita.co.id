<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Http\Controllers\Admin;

use App\Modules\Platform\Models\ActivityLog;
use App\Modules\Shared\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Response;

/**
 * Jejak audit. Khusus Owner.
 *
 * Staf tidak boleh membacanya: jejak ini antara lain mencatat tindakan
 * staf sendiri, dan pengawas yang diawasi tidak boleh ikut memegang
 * catatannya.
 */
class ActivityLogController
{
    /**
     * Tindakan yang dicatat, beserta labelnya.
     *
     * Ditulis tegas, bukan diambil dari isi tabel: daftar yang dibangun
     * dari data akan kosong pada aplikasi yang baru dipasang, dan
     * penyaringnya tidak bisa dipakai sampai ada kejadian pertama.
     *
     * @var array<string, string>
     */
    private const ACTIONS = [
        'payment.approved' => 'Pembayaran disetujui',
        'payment.rejected' => 'Bukti transfer ditolak',
        'enrollment.verified' => 'Pendaftaran diverifikasi',
        'enrollment.cancelled' => 'Pendaftaran dibatalkan',
        'certificate.revoked' => 'Sertifikat dicabut',
        'user.created' => 'Akun dibuat',
        'user.access_changed' => 'Akses akun diubah',
    ];

    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'tindakan' => ['nullable', 'string', 'max:80'],
            'pelaku' => ['nullable', 'integer', 'exists:users,id'],
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
        ], [], [
            'tindakan' => 'jenis tindakan',
            'pelaku' => 'pelaku',
            'dari' => 'tanggal mulai',
            'sampai' => 'tanggal akhir',
        ]);

        return inertia('admin/audit/index', [
            'logs' => ActivityLog::query()
                ->with('actor:id,name,email')
                ->when($filters['tindakan'] ?? null, fn ($q, $action) => $q->forAction($action))
                ->when($filters['pelaku'] ?? null, fn ($q, $id) => $q->where('user_id', $id))
                /*
                 * Rentang tanggal, bukan fungsi tanggal basis data:
                 * whereDate dan kawan-kawannya berbeda dialek antara
                 * SQLite dan MariaDB. Batas akhirnya endOfDay agar "sampai
                 * 30 November" benar-benar memuat seluruh tanggal 30.
                 */
                ->when($filters['dari'] ?? null, fn ($q, $date) => $q->where(
                    'created_at',
                    '>=',
                    CarbonImmutable::parse($date)->startOfDay(),
                ))
                ->when($filters['sampai'] ?? null, fn ($q, $date) => $q->where(
                    'created_at',
                    '<=',
                    CarbonImmutable::parse($date)->endOfDay(),
                ))
                ->latest('id')
                ->paginate(30)
                ->withQueryString()
                ->through(fn (ActivityLog $log): array => [
                    'id' => $log->id,
                    'action' => $log->action,
                    'actionLabel' => self::ACTIONS[$log->action] ?? $log->action,
                    'description' => $log->description,
                    /*
                     * Nama pelaku dibaca dari kolom salinannya, bukan dari
                     * relasinya. Akun yang kemudian dihapus tidak boleh
                     * membuat jejaknya kehilangan pelaku — justru pada
                     * kasus itu catatannya paling dibutuhkan. Kosong
                     * berarti tindakan dijalankan antrean atau penjadwal.
                     */
                    'actorName' => $log->actor_name ?? 'Sistem',
                    'actorEmail' => $log->actor?->email,
                    'ipAddress' => $log->ip_address,
                    'properties' => $log->properties,
                    'createdAt' => $log->created_at?->translatedFormat('d F Y · H:i'),
                ]),
            'actions' => collect(self::ACTIONS)
                ->map(fn (string $label, string $value): array => [
                    'value' => $value,
                    'label' => $label,
                ])
                ->values()
                ->all(),
            'actors' => User::query()
                ->whereIn('id', ActivityLog::query()->whereNotNull('user_id')->distinct()->pluck('user_id'))
                ->orderBy('name')
                ->get(['id', 'name'])
                ->all(),
            'filters' => $filters,
        ]);
    }
}
