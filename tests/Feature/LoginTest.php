<?php

namespace Tests\Feature;

use App\Models\UserModels;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    private function makeOwner(): UserModels
    {
        return UserModels::create([
            'name' => 'Pemilik Tes',
            'email' => 'pemilik-tes@example.test',
            'password' => 'rahasia-tes',
        ]);
    }

    public function test_tamu_diarahkan_ke_halaman_login(): void
    {
        $this->get('/')->assertRedirect('/login');
    }

    public function test_halaman_login_bisa_dibuka(): void
    {
        $this->get('/login')->assertOk()->assertSee('Masuk');
    }

    public function test_login_berhasil_dengan_email_dan_password_benar(): void
    {
        $owner = $this->makeOwner();

        $this->post('/login', [
            'email' => 'pemilik-tes@example.test',
            'password' => 'rahasia-tes',
        ])->assertRedirect('/');

        $this->assertAuthenticatedAs($owner);
    }

    public function test_login_gagal_dengan_password_salah(): void
    {
        $this->makeOwner();

        $this->post('/login', [
            'email' => 'pemilik-tes@example.test',
            'password' => 'password-salah',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_user_yang_sudah_masuk_bisa_keluar(): void
    {
        $this->actingAs($this->makeOwner())
            ->post('/logout')
            ->assertRedirect('/login');

        $this->assertGuest();
    }
}