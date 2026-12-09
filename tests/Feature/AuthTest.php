<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Http;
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
            'username' => 'admin',
            'password' => 'change-me-now',
        ]);

        $response->assertRedirect(route('plans.index'));
        $this->assertAuthenticated();
    }

    public function test_wrong_password_is_rejected(): void
    {
        $response = $this->post('/login', [
            'username' => 'admin',
            'password' => 'wrong-password',
        ]);

        $response->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_inactive_user_cannot_sign_in(): void
    {
        User::create([
            'name' => 'Disabled User',
            'username' => 'disabled',
            'email' => 'disabled@bitmap.local',
            'password' => 'secret-password',
            'role' => 'staff',
            'active' => false,
        ]);

        $response = $this->post('/login', [
            'username' => 'disabled',
            'password' => 'secret-password',
        ]);

        $response->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_staff_hub_credentials_are_accepted_and_user_provisioned(): void
    {
        config(['sso.hub_url' => 'http://hub.test', 'sso.secret' => 'test-secret']);

        Http::fake([
            'http://hub.test/api/auth/verify' => Http::response([
                'valid' => true,
                'staff_id' => 'STF-042',
                'username' => 'jsmith',
                'name' => 'John Smith',
                'email' => 'jsmith@bitmap.local',
                'role' => 'staff',
            ]),
        ]);

        $response = $this->post('/login', [
            'username' => 'jsmith',
            'password' => 'hub-password',
        ]);

        $response->assertRedirect(route('plans.index'));
        $this->assertAuthenticatedAs(User::where('staff_id', 'STF-042')->firstOrFail());
    }

    public function test_rejected_hub_credentials_do_not_sign_in(): void
    {
        config(['sso.hub_url' => 'http://hub.test', 'sso.secret' => 'test-secret']);

        Http::fake([
            'http://hub.test/api/auth/verify' => Http::response(['valid' => false], 401),
        ]);

        $response = $this->post('/login', [
            'username' => 'jsmith',
            'password' => 'wrong',
        ]);

        $response->assertSessionHasErrors('username');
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

        $this->get('/tracker')->assertStatus(200);
    }
}
