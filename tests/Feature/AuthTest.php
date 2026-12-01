<?php

namespace Tests\Feature;

use App\Livewire\Auth\Login;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\SchoolSetup;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase, SchoolSetup;

    public function test_login_page_is_accessible_to_guests(): void
    {
        $this->get(route('login'))->assertStatus(200);
    }

    public function test_guest_is_redirected_from_home(): void
    {
        $this->get('/')->assertRedirect(route('login'));
    }

    public function test_user_without_login_cannot_open_dashboard(): void
    {
        $this->get(route('dashboard.bendahara'))->assertRedirect(route('login'));
    }

    public function test_login_succeeds_with_valid_credentials(): void
    {
        $s = $this->setUpSchool();

        Livewire::test(Login::class)
            ->set('email', $s['bendahara']->email)
            ->set('password', 'password')
            ->call('login')
            ->assertHasNoErrors()
            ->assertRedirect(route('dashboard.bendahara'));

        $this->assertAuthenticated();
    }

    public function test_login_fails_with_invalid_password(): void
    {
        $s = $this->setUpSchool();

        Livewire::test(Login::class)
            ->set('email', $s['bendahara']->email)
            ->set('password', 'wrong-password')
            ->call('login')
            ->assertHasErrors(['email']);

        $this->assertGuest();
    }

    public function test_wali_is_redirected_to_wali_dashboard(): void
    {
        $s = $this->setUpSchool();

        Livewire::test(Login::class)
            ->set('email', $s['waliUser']->email)
            ->set('password', 'password')
            ->call('login')
            ->assertRedirect(route('wali.dashboard'));
    }

    public function test_kepala_is_redirected_to_kepala_dashboard(): void
    {
        $s = $this->setUpSchool();

        Livewire::test(Login::class)
            ->set('email', $s['kepala']->email)
            ->set('password', 'password')
            ->call('login')
            ->assertRedirect(route('dashboard.kepala'));
    }

    public function test_logout_clears_session(): void
    {
        $s = $this->setUpSchool();

        $this->actingAs($s['bendahara']);
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_login_activity_is_logged(): void
    {
        $s = $this->setUpSchool();

        Livewire::test(Login::class)
            ->set('email', $s['bendahara']->email)
            ->set('password', 'password')
            ->call('login');

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $s['bendahara']->id,
            'activity' => 'login',
        ]);
    }
}
