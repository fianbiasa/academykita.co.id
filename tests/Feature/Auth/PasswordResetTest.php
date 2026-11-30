<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace Tests\Feature\Auth;

use App\Modules\Platform\Jobs\SendKirimEmail;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Laravel\Fortify\Features;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->skipUnlessFortifyHas(Features::resetPasswords());
    }

    /**
     * Mengambil token reset dari surat yang terantre.
     *
     * Dulu token itu dibaca dari notifikasi bawaan Laravel. Email reset
     * kini berjalan lewat kirim.id, dan satu-satunya tempat tokennya
     * muncul adalah tautan di dalam HTML suratnya — persis seperti yang
     * diterima penggunanya.
     */
    private function tokenDariSuratTerantre(): string
    {
        $job = Queue::pushed(SendKirimEmail::class)->firstOrFail();

        preg_match('#reset-password/([A-Za-z0-9]+)#', $job->html, $cocok);

        $this->assertNotEmpty($cocok, 'Tautan reset tidak ditemukan di isi surat.');

        return $cocok[1];
    }

    public function test_reset_password_link_screen_can_be_rendered()
    {
        $response = $this->get(route('password.request'));

        $response->assertOk();
    }

    public function test_reset_password_link_can_be_requested()
    {
        Queue::fake();

        $user = User::factory()->create();

        $this->post(route('password.email'), ['email' => $user->email]);

        Queue::assertPushed(
            SendKirimEmail::class,
            fn (SendKirimEmail $job): bool => $job->to === $user->email,
        );
    }

    public function test_reset_password_screen_can_be_rendered()
    {
        Queue::fake();

        $user = User::factory()->create();

        $this->post(route('password.email'), ['email' => $user->email]);

        $this->get(route('password.reset', $this->tokenDariSuratTerantre()))
            ->assertOk();
    }

    public function test_password_can_be_reset_with_valid_token()
    {
        Queue::fake();

        $user = User::factory()->create();

        $this->post(route('password.email'), ['email' => $user->email]);

        $this->post(route('password.update'), [
            'token' => $this->tokenDariSuratTerantre(),
            'email' => $user->email,
            'password' => 'password',
            'password_confirmation' => 'password',
        ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('login'));
    }

    public function test_password_cannot_be_reset_with_invalid_token(): void
    {
        $user = User::factory()->create();

        $response = $this->post(route('password.update'), [
            'token' => 'invalid-token',
            'email' => $user->email,
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ]);

        $response->assertSessionHasErrors('email');
    }
}
