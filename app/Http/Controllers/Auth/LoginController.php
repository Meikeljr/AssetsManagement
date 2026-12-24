<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Account;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class LoginController extends Controller
{
    public const MAX_ATTEMPTS = 5;

    public const LOCK_MINUTES = 15;

    public function show(): Response|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return Inertia::render('auth/login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'identifier' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        $account = Account::query()
            ->where('username', $credentials['identifier'])
            ->orWhere('email', $credentials['identifier'])
            ->first();

        $genericError = 'Username/email atau password salah.';

        if ($account === null) {
            throw ValidationException::withMessages(['identifier' => $genericError]);
        }

        if ($account->locked_until !== null && $account->locked_until->isFuture()) {
            throw ValidationException::withMessages(['identifier' => $genericError]);
        }

        if (! $account->is_active) {
            throw ValidationException::withMessages(['identifier' => $genericError]);
        }

        if (! Hash::check($credentials['password'], $account->password)) {
            $account->failed_login_attempts++;
            if ($account->failed_login_attempts >= self::MAX_ATTEMPTS) {
                $account->locked_until = now()->addMinutes(self::LOCK_MINUTES);
                $account->failed_login_attempts = 0;
            }
            $account->saveQuietly();

            throw ValidationException::withMessages(['identifier' => $genericError]);
        }

        if ($account->locked_until !== null) {
            $account->locked_until = null;
        }
        $account->failed_login_attempts = 0;
        $account->saveQuietly();

        Auth::login($account);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda telah logout.');
    }

    public function changePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $account = $request->user();

        if (! Hash::check($data['current_password'], $account->password)) {
            throw ValidationException::withMessages([
                'current_password' => 'Password saat ini tidak sesuai.',
            ]);
        }

        $account->password = $data['password'];
        $account->save();

        return back()->with('success', 'Password berhasil diubah.');
    }
}
