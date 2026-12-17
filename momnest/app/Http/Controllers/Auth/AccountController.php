<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class AccountController extends Controller
{
    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:190|unique:users',
            'password' => 'required|string|min:12|confirmed',
            'terms' => 'accepted',
        ]);
        $user = User::create(collect($data)->only(['name', 'email', 'password'])->all());
        event(new Registered($user));
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('mother.profile');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        if (! Auth::attempt($credentials + ['enabled' => true], $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'Email hoặc mật khẩu chưa đúng.'])->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('workspace'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    public function emailReset(Request $request)
    {
        $request->validate(['email' => 'required|email']);
        Password::sendResetLink($request->only('email'));

        return back()->with('status', 'Nếu địa chỉ có tài khoản, hướng dẫn đặt lại mật khẩu sẽ được gửi qua email.');
    }

    public function reset(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|email', 'token' => 'required|string',
            'password' => 'required|string|min:12|confirmed',
        ]);

        $status = Password::reset($data, function (User $user, string $password) {
            $user->forceFill(['password' => Hash::make($password), 'remember_token' => Str::random(60)])->save();
            event(new PasswordReset($user));
        });

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', 'Đã đặt lại mật khẩu.')
            : back()->withErrors(['email' => __($status)]);
    }
}
