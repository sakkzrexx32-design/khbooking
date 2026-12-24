<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    private function home()
    {
        return redirect()->route(Auth::user()->is_admin ? 'admin.dashboard' : 'account');
    }

    public function loginForm()
    {
        return Auth::check() ? $this->home() : view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);
        $credentials['email'] = strtolower(trim($credentials['email']));

        if (! Auth::attempt($credentials)) {
            return back()->withInput($request->only('email'))->withErrors(['email' => __('Wrong email or password.')]);
        }

        $refs = $request->session()->get('booking_refs', []);
        $request->session()->regenerate();
        $request->session()->put('booking_refs', $refs);

        return Auth::user()->is_admin ? redirect()->route('admin.dashboard') : redirect()->intended(route('account'));
    }

    public function registerForm()
    {
        return Auth::check() ? $this->home() : view('auth.register');
    }

    public function register(Request $request)
    {
        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'min:6', 'max:40'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user = User::create($data);
        $invites = Setting::adminInvites();
        if (in_array($user->email, $invites, true)) {
            $user->forceFill(['is_admin' => true])->save();
            Setting::putAdminInvites(array_diff($invites, [$user->email]));
        }
        Auth::login($user);
        $request->session()->regenerate();

        return $this->home();
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    public function account(Request $request)
    {
        return view('auth.account', [
            'user' => $request->user(),
            'bookings' => Booking::with('villa')->where('user_id', $request->user()->id)->latest()->get(),
        ]);
    }
}
