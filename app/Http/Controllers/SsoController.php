<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class SsoController extends Controller
{
    /**
     * Verify a Staff Hub launch token and open a local session.
     */
    public function consume(Request $request): RedirectResponse
    {
        $secret = config('sso.secret');
        abort_if(blank($secret), 503, 'SSO is not configured.');

        $payload = $this->verifyToken((string) $request->query('token'), (string) $secret);

        // Single-use: reject a token whose jti was already consumed.
        $jtiKey = 'sso:jti:'.$payload['jti'];
        abort_unless(Cache::add($jtiKey, true, now()->addSeconds((int) config('sso.jti_ttl', 120))), 403, 'Token already used.');

        $user = $this->resolveUser($payload);
        abort_unless($user->active, 403, 'Account is disabled.');

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('project.index');
    }

    /**
     * @return array<string, mixed>
     */
    private function verifyToken(string $token, string $secret): array
    {
        abort_if(substr_count($token, '.') !== 1, 403, 'Malformed token.');

        [$encoded, $signature] = explode('.', $token, 2);

        $expected = rtrim(strtr(base64_encode(hash_hmac('sha256', $encoded, $secret, true)), '+/', '-_'), '=');
        abort_unless(hash_equals($expected, $signature), 403, 'Invalid token signature.');

        $decoded = base64_decode(strtr($encoded, '-_', '+/'), true);
        abort_if($decoded === false, 403, 'Malformed token.');

        $payload = json_decode($decoded, true);
        abort_if(! is_array($payload) || ! isset($payload['sub'], $payload['exp'], $payload['jti']), 403, 'Malformed token.');

        abort_if(($payload['exp'] + (int) config('sso.leeway', 5)) < now()->getTimestamp(), 403, 'Token expired.');

        return $payload;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function resolveUser(array $payload): User
    {
        $staffId = (string) $payload['sub'];

        $user = User::where('staff_id', $staffId)->first()
            ?? ($payload['email'] ?? null ? User::where('email', $payload['email'])->first() : null);

        if ($user) {
            return $user;
        }

        // First launch for this staff member: provision a local account.
        return User::create([
            'name' => $payload['name'] ?? $staffId,
            'username' => $payload['username'] ?? Str::lower(preg_replace('/[^A-Za-z0-9_-]/', '', $staffId) ?: 'user-'.$staffId),
            'email' => $payload['email'] ?? Str::lower($staffId).'@sso.local',
            'staff_id' => $staffId,
            'password' => Str::random(64),
            'role' => ($payload['role'] ?? 'staff') === 'admin' ? 'admin' : 'staff',
            'active' => true,
        ]);
    }
}
