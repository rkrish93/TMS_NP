<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;

class AuthController extends Controller
{
    public function showLoginForm()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();
            return redirect()->intended(route('dashboard'));
        }

        return back()->withErrors([
            'email' => 'The provided credentials do not match our government records.',
        ])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }

    /**
     * Helper quick-switch for testing different roles during development/demo.
     */
    public function quickLogin(Request $request, $role)
    {
        $emailMap = [
            'admin'           => 'admin@npc.gov.lk',
            'treasury-admin'  => 'admin@npc.gov.lk',
            'approver'        => 'approver@npc.gov.lk',
            'officer'         => 'officer@npc.gov.lk',
            'treasury-user'   => 'officer@npc.gov.lk',
            'institute-admin' => 'rdhs.admin@npc.gov.lk',
            'institute-user'  => 'rdhs.jaffna@npc.gov.lk',
            'institution'     => 'rdhs.jaffna@npc.gov.lk',
        ];

        $email = $emailMap[$role] ?? 'admin@npc.gov.lk';
        $user = User::where('email', $email)->first();

        if ($user) {
            Auth::login($user);
            $request->session()->regenerate();
            return redirect()->route('dashboard')->with('success', "Logged in as {$user->name} ({$user->getRoleNames()->first()})");
        }

        return redirect()->route('login')->with('error', 'Demo user not found. Please run db:seed first.');
    }
}

