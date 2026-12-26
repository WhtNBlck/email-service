<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

final class AuthController extends Controller
{
    public function create(Request $request): View|RedirectResponse
    {
        if ($request->session()->get('dashboard_admin') === true) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $email = (string) config('dashboard.admin_email');
        $hash = (string) config('dashboard.admin_password_hash');

        if ($email === '' || $hash === '') {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Dashboard login is not configured.']);
        }

        $given = $credentials['email'];
        $emailMatches = strlen($given) === strlen($email) && hash_equals($email, $given);
        $passwordMatches = Hash::check($credentials['password'], $hash);

        if (! $emailMatches || ! $passwordMatches) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'These credentials are not valid.']);
        }

        $request->session()->regenerate();
        $request->session()->put('dashboard_admin', true);

        return redirect()->intended(route('admin.dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
