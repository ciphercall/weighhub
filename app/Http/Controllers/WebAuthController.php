<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Tymon\JWTAuth\Facades\JWTAuth;

class WebAuthController extends Controller
{
    public function showLoginForm()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'email'    => ['required', 'string', 'max:100'],
            'password' => ['required', 'string'],
        ]);

        $login    = $request->input('email');
        $password = $request->input('password');
        $isEmail  = filter_var($login, FILTER_VALIDATE_EMAIL);

        $primary   = $isEmail ? ['email' => $login, 'password' => $password] : ['username' => $login, 'password' => $password];
        $secondary = $isEmail ? ['username' => $login, 'password' => $password] : ['email' => $login, 'password' => $password];

        $attempted = false;
        if (Auth::attempt($primary)) {
            $attempted = true;
        } elseif (Auth::attempt($secondary)) {
            $attempted = true;
        }

        if ($attempted) {
            $user = Auth::user();

            if ($user && (int) $user->status === 1 && ! (bool) $user->isBanned) {
                Session::put('jwt_token', JWTAuth::fromUser($user));
                Session::put('user', [
                    'id'           => $user->getKey(),
                    'name'         => $user->name,
                    'username'     => $user->username,
                    'email'        => $user->email,
                    'isAdmin'      => (bool) $user->isAdmin,
                    'isSuperAdmin' => (bool) $user->isSuperAdmin,
                ]);

                return redirect()->route('dashboard');
            }

            Auth::logout();
        }

        return back()->withErrors(['email' => 'Invalid credentials'])->withInput();
    }

    public function logout()
    {
        Session::forget(['jwt_token', 'user']);
        return redirect()->route('login')->with('success', 'Logged out successfully.');
    }
}
