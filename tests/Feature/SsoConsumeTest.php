<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Str;
use Tests\TestCase;

class SsoConsumeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_valid_token_opens_session_for_existing_user(): void
    {
        $user = User::where('email', 'admin@bitmap.local')->firstOrFail();
        $user->update(['staff_id' => 'STAFF-042']);

        $response = $this->get('/sso/consume?token='.$this->makeToken(['sub' => 'STAFF-042', 'email' => $user->email]));

        $response->assertRedirect(route('project.index'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_valid_token_provisions_unknown_staff_member(): void
    {
        $response = $this->get('/sso/consume?token='.$this->makeToken([
            'sub' => 'STAFF-777',
            'name' => 'New Engineer',
            'email' => 'new.engineer@bitmap.local',
            'role' => 'staff',
        ]));

        $response->assertRedirect(route('project.index'));

        $user = User::where('staff_id', 'STAFF-777')->firstOrFail();
        $this->assertSame('New Engineer', $user->name);
        $this->assertSame('staff', $user->role);
        $this->assertAuthenticatedAs($user);
    }

    public function test_tampered_signature_is_rejected(): void
    {
        $token = $this->makeToken(['sub' => 'STAFF-042']);
        $token = substr($token, 0, -4).'AAAA';

        $this->get('/sso/consume?token='.$token)->assertForbidden();
        $this->assertGuest();
    }

    public function test_expired_token_is_rejected(): void
    {
        $token = $this->makeToken(['sub' => 'STAFF-042', 'exp' => now()->subMinute()->getTimestamp()]);

        $this->get('/sso/consume?token='.$token)->assertForbidden();
        $this->assertGuest();
    }

    public function test_token_cannot_be_replayed(): void
    {
        $token = $this->makeToken(['sub' => 'STAFF-042', 'email' => 'admin@bitmap.local']);

        $this->get('/sso/consume?token='.$token)->assertRedirect(route('project.index'));
        $this->post('/logout');

        $this->get('/sso/consume?token='.$token)->assertForbidden();
    }

    public function test_disabled_user_is_rejected(): void
    {
        $user = User::create([
            'name' => 'Disabled',
            'email' => 'disabled@bitmap.local',
            'staff_id' => 'STAFF-555',
            'password' => 'secret-password',
            'role' => 'staff',
            'active' => false,
        ]);

        $this->get('/sso/consume?token='.$this->makeToken(['sub' => 'STAFF-555', 'email' => $user->email]))
            ->assertForbidden();
        $this->assertGuest();
    }

    public function test_malformed_token_is_rejected(): void
    {
        $this->get('/sso/consume?token=garbage')->assertForbidden();
        $this->get('/sso/consume')->assertForbidden();
    }

    /**
     * Mint a token exactly the way Staff Hub does.
     *
     * @param  array<string, mixed>  $overrides
     */
    private function makeToken(array $overrides = []): string
    {
        $payload = array_merge([
            'sub' => 'STAFF-001',
            'name' => 'Test Staff',
            'email' => 'test@bitmap.local',
            'role' => 'staff',
            'exp' => now()->addSeconds(30)->getTimestamp(),
            'jti' => Str::random(24),
        ], $overrides);

        $encoded = rtrim(strtr(base64_encode(json_encode($payload)), '+/', '-_'), '=');
        $signature = rtrim(strtr(base64_encode(hash_hmac('sha256', $encoded, config('sso.secret'), true)), '+/', '-_'), '=');

        return $encoded.'.'.$signature;
    }
}
