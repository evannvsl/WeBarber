<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email'    => 'required|email',
            'password' => 'required',
        ]);

        $email = strtolower($request->email);

        // Validasi domain berdasarkan suffix email
        if (str_ends_with($email, '@gmail.com')) {
            // Hanya customer yang boleh login dengan @gmail.com
            $user = User::where('email', $email)->first();
            if ($user && $user->role !== 'customer') {
                throw ValidationException::withMessages([
                    'email' => 'Admin/barber accounts cannot log in with a @gmail.com email.',
                ]);
            }
        } elseif (str_ends_with($email, '@webarber.com')) {
            // Hanya admin/barber yang boleh login dengan @webarber.com
            $user = User::where('email', $email)->first();
            if ($user && $user->role === 'customer') {
                throw ValidationException::withMessages([
                    'email' => 'Customer accounts cannot log in with a @webarber.com email. Use a @gmail.com address.',
                ]);
            }
        } else {
            // Domain lain tidak diizinkan
            throw ValidationException::withMessages([
                'email' => 'Use a @gmail.com address for customers, or @webarber.com for admin/barber accounts.',
            ]);
        }

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => 'Invalid email or password.',
            ]);
        }

        $request->session()->regenerate();

        $loggedUser = Auth::user();

        // Blokir customer yang belum verifikasi email
        if ($loggedUser->role === 'customer' && ! $loggedUser->hasVerifiedEmail()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            throw ValidationException::withMessages([
                'email' => 'Your email is not verified. Check your Gmail inbox and click the verification link sent during registration.',
            ]);
        }

        return match ($loggedUser->role) {
            'admin'  => redirect()->route('admin.dashboard'),
            'barber' => redirect()->route('barber.dashboard'),
            default  => redirect()->route('home'),
        };
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name'     => 'required|string|max:100',
            'email'    => [
                'required',
                'email',
                'unique:users',
                function ($attribute, $value, $fail) {
                    if (! str_ends_with(strtolower($value), '@gmail.com')) {
                        $fail('Customer registration requires a @gmail.com email address.');
                    }
                },
            ],
            'phone'    => 'nullable|string|max:20',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = User::create([
            'name'     => $data['name'],
            'email'    => $data['email'],
            'phone'    => $data['phone'] ?? null,
            'password' => Hash::make($data['password']),
            'role'     => 'customer',
        ]);

        // Kirim email verifikasi (trigger event Registered)
        event(new Registered($user));

        Auth::login($user);

        // Arahkan ke halaman notice verifikasi, bukan langsung home
        return redirect()->route('verification.notice');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
