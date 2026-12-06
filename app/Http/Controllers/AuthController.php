<?php

namespace App\Http\Controllers;

use App\Http\Requests\RegisterRequest;
use App\Models\User;
use App\Services\RegisterAccount;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController
{
    public function username(Request $request)
    {
        $request->validate(['username' => 'required|string|min:3|max:24|regex:/^[A-Za-z0-9_]+$/D']);
        $key = Str::lower($request->username);

        return response()->json(['available' => ! in_array($key, RegisterRequest::RESERVED, true)
            && ! User::where('username_key', $key)->exists()]);
    }

    public function register(RegisterRequest $request, RegisterAccount $accounts)
    {
        try {
            $user = $accounts->create($request->safe()->only(['username', 'email', 'password']));
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['username' => 'Those account details are unavailable. Try another username or log in.']);
        }
        Auth::login($user);

        return $this->finish($request);
    }

    public function login(Request $request)
    {
        $fields = $request->validate(['identity' => 'required|string|max:254', 'password' => 'required|string', 'remember' => 'sometimes|boolean']);
        $identity = Str::lower(trim($fields['identity']));
        $field = str_contains($identity, '@') ? 'email' : 'username_key';
        if (! Auth::attempt([$field => $identity, 'password' => $fields['password'], 'suspended' => false], $request->boolean('remember'))) {
            throw ValidationException::withMessages(['identity' => 'These credentials do not match our records.']);
        }

        return $this->finish($request);
    }

    private function finish(Request $request)
    {
        $request->session()->regenerate();
        $return = (string) $request->string('return_to');
        // Only local, navigable paths may override the destination saved by auth middleware.
        if (preg_match('~^/(?!/)[A-Za-z0-9/_-]*(?:\\?[A-Za-z0-9%&=+_.-]*)?$~D', $return) === 1) {
            $request->session()->put('url.intended', $return);
        }
        $response = redirect()->intended(route('dashboard'));

        return $request->expectsJson() ? response()->json(['destination' => $response->getTargetUrl()]) : $response;
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('home');
    }

    public function emailReset(Request $request)
    {
        $request->validate(['email' => 'required|email|max:254']);
        Password::sendResetLink(['email' => Str::lower(trim($request->email))]);

        return back()->with('status', 'If an account matches that address, you will receive a password reset link.');
    }

    public function reset(Request $request)
    {
        $data = $request->validate(['token' => 'required|string', 'email' => 'required|email', 'password' => 'required|string|min:8|max:1024']);
        $data['email'] = Str::lower(trim($data['email']));
        $result = Password::reset($data, function (User $user, string $password) {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            DB::table('sessions')->where('user_id', $user->id)->delete();
            event(new PasswordReset($user));
        });

        return $result === Password::PASSWORD_RESET
            ? to_route('login')->with('status', 'Password updated. Log in with your new password.')
            : back()->withErrors(['email' => 'This reset link is invalid or has expired.']);
    }
}
