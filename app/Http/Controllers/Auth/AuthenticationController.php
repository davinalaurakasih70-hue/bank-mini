<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AuthenticationController extends Controller
{
    public function create(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'identifier' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        $identifier = trim($validated['identifier']);
        $key = 'login:'.Str::lower($identifier).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->logFailedLogin($request, $identifier, null);

            return back()->withErrors([
                'login' => 'Terlalu banyak percobaan. Coba kembali dalam '.RateLimiter::availableIn($key).' detik.',
            ])->onlyInput('identifier');
        }

        $user = User::query()
            ->where('email', $identifier)
            ->orWhere('username', $identifier)
            ->orWhere('nis', $identifier)
            ->first();

        if ($user === null || ! $user->is_active || ! Hash::check($validated['password'], $user->password)) {
            RateLimiter::hit($key, 300);
            $this->logFailedLogin($request, $identifier, $user);

            return back()->withErrors([
                'login' => 'Identitas atau kata sandi tidak sesuai.',
            ])->onlyInput('identifier');
        }

        RateLimiter::clear($key);
        Auth::login($user);
        $request->session()->regenerate();
        ActivityLog::record($user, 'login_berhasil', $request, $user);

        if ($user->isPetugas() && $user->must_change_password) {
            return redirect()->route('password.change');
        }

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();
        ActivityLog::record($user, 'logout', $request, $user);
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda berhasil keluar dari sistem.');
    }

    public function editPassword(): View
    {
        return view('auth.change-password');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user = $request->user();
        $user->password = $validated['password'];
        $user->must_change_password = false;
        $user->save();

        ActivityLog::record($user, 'password_diganti', $request, $user);

        return redirect()->route('dashboard')->with('success', 'Kata sandi berhasil diperbarui.');
    }

    private function logFailedLogin(Request $request, string $identifier, ?User $user): void
    {
        ActivityLog::record($user, 'login_gagal', $request, $user, after: [
            'identifier' => $identifier,
        ]);
    }
}
