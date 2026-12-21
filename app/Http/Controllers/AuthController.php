<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'regex:/\A[a-zA-Z0-9_]{3,24}\z/', 'unique:users,username'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'password' => ['required', 'string', Password::min(10)->max(72), 'confirmed'],
        ]);

        $user = User::create([
            'username' => $data['username'],
            'email' => mb_strtolower($data['email']),
            'password_hash' => Hash::make($data['password']),
            'role' => 'creator',
            'must_change_password' => false,
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('success', 'Your account is ready. Let’s add your first project.');
    }

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'identifier' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $identifier = trim($data['identifier']);
        $isEmail = filter_var($identifier, FILTER_VALIDATE_EMAIL) !== false;
        $isUsername = preg_match('/\A[a-zA-Z0-9_]{3,24}\z/', $identifier) === 1;

        if (!$isEmail && !$isUsername) {
            return back()->withErrors(['identifier' => 'Enter a valid username or email and password.'])->withInput();
        }

        $user = User::where('email', mb_strtolower($identifier))
            ->orWhere('username', $identifier)
            ->first();

        if (!$user || !Hash::check($data['password'], $user->password_hash)) {
            return back()->withErrors(['identifier' => 'That email and password combination wasn’t recognized.'])->withInput();
        }

        if (Hash::needsRehash($user->password_hash)) {
            $user->update(['password_hash' => Hash::make($data['password'])]);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('success', 'Welcome back, '.$user->username.'.');
    }

    public function showChangePassword(): View
    {
        return view('auth.change-password');
    }

    public function changePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'new_password' => ['required', 'string', Password::min(10)->max(72), 'confirmed'],
        ]);

        $user = Auth::user();
        if (!Hash::check($data['current_password'], $user->password_hash)) {
            return back()->withErrors(['current_password' => 'Your current password is incorrect.']);
        }
        if ($data['new_password'] === $data['current_password']) {
            return back()->withErrors(['new_password' => 'Choose a new password different from your temporary password.']);
        }

        $user->update([
            'password_hash' => Hash::make($data['new_password']),
            'must_change_password' => false,
        ]);
        $request->session()->regenerate();

        return redirect()->route($user->isAdmin() ? 'admin.index' : 'dashboard')
            ->with('success', 'Your password has been updated.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'You’ve been logged out.');
    }
}
