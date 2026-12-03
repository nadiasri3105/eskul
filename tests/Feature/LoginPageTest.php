<?php

namespace Tests\Feature;

use App\Livewire\Auth\Login;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\SchoolSetup;
use Tests\TestCase;

/**
 * Fase 1b (PRD v1.4 F01) — halaman login tanpa akun demo.
 */
class LoginPageTest extends TestCase
{
    use RefreshDatabase, SchoolSetup;

    // =========================================================================
    // Tidak ada teks akun demo
    // =========================================================================

    public function test_login_page_does_not_show_demo_account_block(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();
        // Kata kunci yang ada di blok akun demo sebelumnya.
        $response->assertDontSee('Akun Demo');
        $response->assertDontSee('akun demo');
        $response->assertDontSee('smait.sch.id');
    }

    public function test_login_page_does_not_show_demo_emails(): void
    {
        $response = $this->get(route('login'));

        // Email konkret dari blok demo lama.
        $response->assertDontSee('admin@smait.sch.id');
        $response->assertDontSee('bendahara@smait.sch.id');
        $response->assertDontSee('wali1@smait.sch.id');
        $response->assertDontSee('kepala@smait.sch.id');
    }

    public function test_login_page_does_not_show_demo_password_hint(): void
    {
        $response = $this->get(route('login'));

        // Blok demo menampilkan "password: <code>password</code>" — tidak boleh ada.
        $response->assertDontSee('Demo');
    }

    // =========================================================================
    // Halaman login masih berfungsi normal
    // =========================================================================

    public function test_login_page_has_email_and_password_fields(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();
        $response->assertSee('email', false);
        $response->assertSee('password', false);
    }

    public function test_login_page_has_link_to_register(): void
    {
        $response = $this->get(route('login'));

        // Harus ada tautan ke halaman pendaftaran.
        $response->assertSee(route('register'), false);
    }

    public function test_livewire_login_component_renders_without_demo_block(): void
    {
        Livewire::test(Login::class)
            ->assertDontSee('Akun Demo')
            ->assertDontSee('smait.sch.id')
            ->assertDontSee('Demo');
    }

    // =========================================================================
    // Toggle ikon mata (atribut Alpine.js ada di markup)
    // =========================================================================

    public function test_login_page_has_password_toggle_attributes(): void
    {
        $response = $this->get(route('login'));

        // Input password harus menggunakan Alpine.js binding :type
        $response->assertSee(':type', false);
        // Harus ada x-data Alpine di sekitar field password
        $response->assertSee('x-data', false);
    }
}
