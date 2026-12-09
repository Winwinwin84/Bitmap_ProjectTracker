<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Tests\TestCase;

class AuthTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->post('/tasks', [])->assertRedirect(route('login'));
    }

    public function test_login_page_renders_for_guests(): void
    {
        $this->get('/login')->assertStatus(200)->assertSee('Sign in');
    }

    public function test_authenticated_user_can_sign_in_with_seeded_admin(): void
    {
        $response = $this->post('/login', [
            'email' => 'admin@bitmap.local',
            'password' => 'change-me-now',
        ]);

        $response->assertRedirect(route('project.index'));
        $this->assertAuthenticated();
    }

    public function test_wrong_password_is_rejected(): void
    {
        $response = $this->post('/login', [
            'email' => 'admin@bitmap.local',
            'password' => 'wrong-password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_inactive_user_cannot_sign_in(): void
    {
        User::create([
            'name' => 'Disabled User',
            'email' => 'disabled@bitmap.local',
            'password' => 'secret-password',
            'role' => 'staff',
            'active' => false,
        ]);

        $response = $this->post('/login', [
            'email' => 'disabled@bitmap.local',
            'password' => 'secret-password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_authenticated_user_can_sign_out(): void
    {
        $this->actingAs(User::firstOrFail());

        $response = $this->post('/logout');

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_authenticated_user_can_reach_the_tracker(): void
    {
        $this->actingAs(User::firstOrFail());

        $this->get('/')->assertStatus(200);
    }
}
