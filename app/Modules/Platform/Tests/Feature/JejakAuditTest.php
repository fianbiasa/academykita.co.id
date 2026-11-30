<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Tests\Feature;

use App\Modules\Certification\Models\Certificate;
use App\Modules\Platform\Contracts\ActivityRecorder;
use App\Modules\Platform\Models\ActivityLog;
use App\Modules\Shared\Enums\UserRole;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Jejak audit tindakan sensitif.
 */
class JejakAuditTest extends TestCase
{
    use RefreshDatabase;

    // --- Pencatatan ----------------------------------------------------------

    #[Test]
    public function pencabutan_sertifikat_tercatat_beserta_pelakunya(): void
    {
        $certificate = Certificate::factory()->create();
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)->post(route('admin.certificates.revoke', $certificate), [
            'reason' => 'Data peserta tidak sesuai dengan berkas aslinya.',
        ]);

        $log = ActivityLog::forAction('certificate.revoked')->sole();

        $this->assertSame($owner->id, $log->user_id);
        $this->assertSame($owner->name, $log->actor_name);
        $this->assertSame($certificate->certificate_number, $log->properties['certificate_number']);
    }

    #[Test]
    public function perubahan_peran_akun_tercatat_beserta_nilai_sebelumnya(): void
    {
        $owner = User::factory()->owner()->create();
        $target = User::factory()->participant()->create();

        $this->actingAs($owner)->put(route('admin.users.update', $target), [
            'name' => $target->name,
            'email' => $target->email,
            'role' => UserRole::Staff->value,
            'is_active' => '1',
        ]);

        $log = ActivityLog::forAction('user.access_changed')->sole();

        $this->assertSame('participant', $log->properties['peran']['sebelum']);
        $this->assertSame('staff', $log->properties['peran']['sesudah']);
    }

    /**
     * Mengoreksi ejaan nama bukan tindakan sensitif. Jejak yang penuh hal
     * sepele tidak terbaca ketika benar-benar dibutuhkan.
     */
    #[Test]
    public function menyunting_nama_saja_tidak_mengotori_jejak(): void
    {
        $owner = User::factory()->owner()->create();
        $target = User::factory()->staff()->create();

        $this->actingAs($owner)->put(route('admin.users.update', $target), [
            'name' => 'Nama Yang Diperbaiki Ejaannya',
            'email' => $target->email,
            'role' => UserRole::Staff->value,
            'is_active' => '1',
        ]);

        $this->assertSame(0, ActivityLog::forAction('user.access_changed')->count());
    }

    /**
     * Jejak audit dibaca lebih banyak orang daripada tabel aslinya, dan
     * sebagiannya diekspor ke luar aplikasi.
     */
    #[Test]
    public function nilai_rahasia_tidak_pernah_masuk_ke_jejak(): void
    {
        app(ActivityRecorder::class)->record(
            action: 'uji.sensor',
            properties: [
                'password' => 'rahasia-sekali',
                'nik' => '3401234567890001',
                'bersarang' => ['api_key' => 'kt_abc123', 'aman' => 'boleh tampil'],
            ],
        );

        $log = ActivityLog::sole();

        $this->assertSame('[disensor]', $log->properties['password']);
        $this->assertSame('[disensor]', $log->properties['nik']);
        $this->assertSame('[disensor]', $log->properties['bersarang']['api_key']);
        $this->assertSame('boleh tampil', $log->properties['bersarang']['aman']);
    }

    /**
     * Staf yang menekan "Setujui" tidak pantas melihat galat 500 hanya
     * karena jejak auditnya gagal ditulis — uangnya sudah terverifikasi,
     * dan itu yang penting. Kegagalannya tetap harus terdengar di log
     * aplikasi, bukan hilang diam-diam.
     */
    #[Test]
    public function kegagalan_pencatatan_tidak_menggagalkan_tindakannya(): void
    {
        $peringatan = [];

        Log::listen(function (MessageLogged $pesan) use (&$peringatan): void {
            if ($pesan->level === 'warning') {
                $peringatan[] = $pesan->message;
            }
        });

        // Kegagalan yang nyata di dialek mana pun: tabelnya tidak ada.
        Schema::drop('activity_logs');

        app(ActivityRecorder::class)->record(action: 'payment.approved');

        $this->assertContains('Jejak audit gagal dicatat.', $peringatan);
    }

    // --- Siapa yang boleh membacanya -----------------------------------------

    #[Test]
    public function owner_dapat_membuka_jejak_audit(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->get(route('admin.audit.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('admin/audit/index'));
    }

    /**
     * Jejak ini antara lain mencatat tindakan staf sendiri, dan yang
     * diawasi tidak boleh memegang catatannya.
     */
    #[Test]
    public function staf_tidak_dapat_membuka_jejak_audit(): void
    {
        $this->actingAs(User::factory()->staff()->create())
            ->get(route('admin.audit.index'))
            ->assertForbidden();
    }

    #[Test]
    public function jejak_dapat_disaring_menurut_jenis_tindakannya(): void
    {
        $owner = User::factory()->owner()->create();
        $recorder = app(ActivityRecorder::class);

        $this->actingAs($owner);
        $recorder->record(action: 'payment.approved');
        $recorder->record(action: 'certificate.revoked');

        $this->get(route('admin.audit.index', ['tindakan' => 'payment.approved']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('logs.data', 1)
                ->where('logs.data.0.action', 'payment.approved'));
    }
}
