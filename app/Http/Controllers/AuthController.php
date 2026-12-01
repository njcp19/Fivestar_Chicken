<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Pos;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login', ['hasUsers' => User::query()->exists()]);
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $throttleKey = Str::lower($credentials['email']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'email' => "Too many login attempts. Try again in {$seconds} seconds.",
            ]);
        }

        if (! Auth::validate($credentials)) {
            RateLimiter::hit($throttleKey);

            throw ValidationException::withMessages([
                'email' => 'Incorrect email or password. Please try again.',
            ]);
        }

        $user = User::where('email', $credentials['email'])->first();

        if (! $user->is_approved) {
            throw ValidationException::withMessages([
                'email' => 'Your account is waiting for administrator approval. Please try again later.',
            ]);
        }

        Auth::login($user, $request->boolean('remember'));

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        Pos::log(Auth::id(), 'auth', Auth::user()->name.' logged in');

        $request->session()->forget('url.intended');
        return redirect()->route('dashboard');
    }

    public function showRegister()
    {
        return view('auth.register', ['isFirstUser' => ! User::query()->exists()]);
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'first_name' => 'required|string|max:100',
            'middle_name' => 'nullable|string|max:100',
            'last_name' => 'required|string|max:100',
            'suffix' => 'nullable|string|max:10',
            'gender' => 'required|in:Male,Female',
            'birthday' => 'required|date|before:today|after:1900-01-01',
            'address' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'phone' => 'nullable|string|max:30',
            'password' => ['required', 'confirmed', Password::defaults()],
            'terms' => 'accepted',
        ], [
            'terms.accepted' => 'Please agree to the Terms of Service and Privacy Policy to continue.',
        ]);
        unset($data['terms']);

        $isFirst = ! User::query()->exists();
        $data['role'] = $isFirst ? 'admin' : 'cashier';
        $data['is_approved'] = $isFirst;

        $user = User::create($data);

        Pos::log($user->id, 'auth', 'Registered '.$user->name.' ('.$user->role.')'.($isFirst ? '' : ' - pending approval'));

        $message = $isFirst
            ? 'Administrator account created. Log in to continue.'
            : 'Registration received! An administrator needs to approve your account before you can log in.';

        return redirect()->route('login')->with('success', $message);
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = Auth::user();

        if ($user) {
            Pos::log($user->id, 'auth', $user->name.' logged out');
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
