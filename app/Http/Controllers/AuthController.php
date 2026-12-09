<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function showLogin(Request $request)
    {
        if (Auth::check()) {
            return redirect()->route('project.index');
        }

        return view('auth.login');
    }

    public function authenticate(Request $request)
    {
        $credentials = $request->validate([
            'username' => ['required', 'string', 'max:120'],
            'password' => ['required', 'string'],
        ]);

        $username = trim($credentials['username']);
        $remember = $request->boolean('remember');

        if (Auth::attempt(['username' => $username, 'password' => $credentials['password'], 'active' => true], $remember)) {
            $request->session()->regenerate();

            return redirect()->intended(route('project.index'));
        }

        // Not a local match: ask Staff Hub (source of truth for staff accounts)
        // and provision/update the local user on success.
        if ($user = $this->verifyAgainstHub($username, $credentials['password'])) {
            Auth::login($user, $remember);
            $request->session()->regenerate();

            return redirect()->intended(route('project.index'));
        }

        return back()->withErrors([
            'username' => 'The provided credentials do not match our records, or the account is disabled.',
        ])->onlyInput('username');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Signed out successfully.');
    }

    /**
     * Verify credentials against the Staff Hub internal API and sync the
     * local account. Returns null when Staff Hub is unreachable or refuses.
     */
    private function verifyAgainstHub(string $username, string $password): ?User
    {
        $hubUrl = rtrim((string) config('sso.hub_url'), '/');
        $secret = (string) config('sso.secret');

        if (blank($hubUrl) || blank($secret)) {
            return null;
        }

        try {
            $response = Http::timeout(5)
                ->withHeaders(['X-SSO-Secret' => $secret])
                ->post($hubUrl.'/api/auth/verify', [
                    'identifier' => $username,
                    'password' => $password,
                ]);
        } catch (\Throwable $e) {
            report($e);

            return null;
        }

        if (! $response->successful() || ! ($response->json('valid') ?? false)) {
            return null;
        }

        $hub = $response->json();
        $staffId = $hub['staff_id'] ?: null;

        $user = ($staffId ? User::where('staff_id', $staffId)->first() : null)
            ?? User::where('username', $hub['username'] ?? $username)->first();

        $attributes = [
            'username' => $hub['username'] ?? $username,
            'name' => $hub['name'] ?? ($hub['username'] ?? $username),
            'role' => ($hub['role'] ?? 'staff') === 'admin' ? 'admin' : 'staff',
            'active' => true,
        ];

        if ($staffId) {
            $attributes['staff_id'] = $staffId;
        }

        if ($user) {
            $user->update($attributes);

            return $user;
        }

        return User::create($attributes + [
            'email' => $hub['email'] ?? Str::lower($attributes['username']).'@sso.local',
            'password' => Str::random(64), // SSO/Hub is the entry path; local password unused.
        ]);
    }
}
