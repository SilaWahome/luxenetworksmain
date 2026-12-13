<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $request->validate([
            'first_name' => 'required|string|max:255',
            'second_name' => 'required|string|max:255',
            'company_name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'phone_number' => 'required|string|max:20|unique:users',
        ]);

        $user = User::create([
            'first_name' => $request->first_name,
            'second_name' => $request->second_name,
            'company_name' => $request->company_name,
            'email' => $request->email,
            'phone_number' => $request->phone_number,
            'mikrotics_count' => 0,
        ]);

        // Registration is for admin review, so we don't log them in automatically
        return redirect('/')->with('success', 'Registration successful! An admin will review your application.');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|string|email',
            'password' => 'required|string',
        ]);

        // Auto-heal / upgrade plain-text, MD5, SHA1, or non-Bcrypt legacy passwords
        $user = User::where('email', $credentials['email'])->first();
        if ($user && !empty($user->password) && !str_starts_with($user->password, '$2y$') && !str_starts_with($user->password, '$2a$') && !str_starts_with($user->password, '$2b$')) {
            $inputPass = $credentials['password'];
            if (
                $user->password === $inputPass ||
                $user->password === md5($inputPass) ||
                $user->password === sha1($inputPass)
            ) {
                $user->forceFill(['password' => Hash::make($inputPass)])->saveQuietly();

                Auth::login($user, $request->boolean('remember'));
                $request->session()->regenerate();
                return redirect()->intended('/');
            }
        }

        try {
            if (Auth::attempt(['email' => $credentials['email'], 'password' => $credentials['password']], $request->boolean('remember'))) {
                $request->session()->regenerate();
                return redirect()->intended('/');
            }
        } catch (\RuntimeException $e) {
            if (str_contains($e->getMessage(), 'Bcrypt')) {
                return back()->withErrors([
                    'email' => 'Invalid password format. Please reset your password or contact support.',
                ])->onlyInput('email');
            }
            throw $e;
        }

        return back()->withErrors([
            'email' => 'The provided credentials do not match our records.',
        ])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/');
    }
}
