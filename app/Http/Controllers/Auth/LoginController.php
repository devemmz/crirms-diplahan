<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\AuditTrailService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function __construct(public AuditTrailService $auditTrail) {}

    public function showLoginForm(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string', 'max:150'],
            'password' => ['required', 'string'],
        ]);

        $throttleKey = Str::transliterate(Str::lower($credentials['username']).'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()
                ->withInput($request->only('username'))
                ->withErrors(['username' => "Too many login attempts. Try again in {$seconds} seconds."]);
        }

        $user = User::query()
            ->where('username', $credentials['username'])
            ->orWhere('email', $credentials['username'])
            ->first();

        if ($user !== null && $user->isLocked()) {
            $this->auditTrail->log('authentication', 'LOGIN_BLOCKED_LOCKED', null, null, ['username' => $user->username], 'Account temporarily locked', $user);

            return back()
                ->withInput($request->only('username'))
                ->withErrors(['username' => 'This account is temporarily locked due to repeated failed login attempts.']);
        }

        if ($user !== null && ! $user->is_active) {
            $this->auditTrail->log('authentication', 'LOGIN_BLOCKED_INACTIVE', null, null, ['username' => $user->username], 'Inactive account login attempt', $user);

            return back()
                ->withInput($request->only('username'))
                ->withErrors(['username' => 'This account has been deactivated. Contact the administrator.']);
        }

        $loginField = $user !== null ? ['username' => $user->username, 'password' => $credentials['password']] : $credentials;

        if (! Auth::attempt($loginField, $request->boolean('remember'))) {
            RateLimiter::hit($throttleKey, 60);

            if ($user !== null) {
                $attempts = $user->failed_login_attempts + 1;
                $maxAttempts = max(3, (int) SystemSetting::getValue('security.max_failed_logins', '5'));
                $lockMinutes = max(1, (int) SystemSetting::getValue('security.lockout_minutes', '15'));

                $user->update([
                    'failed_login_attempts' => $attempts,
                    'locked_until' => $attempts >= $maxAttempts ? now()->addMinutes($lockMinutes) : null,
                ]);

                $this->auditTrail->log(
                    'authentication',
                    $attempts >= $maxAttempts ? 'ACCOUNT_LOCKED' : 'LOGIN_FAILED',
                    null,
                    null,
                    ['username' => $user->username, 'failed_attempts' => $attempts],
                    null,
                    $user,
                );
            } else {
                $this->auditTrail->log('authentication', 'LOGIN_FAILED', null, null, ['username' => $credentials['username']]);
            }

            return back()
                ->withInput($request->only('username'))
                ->withErrors(['username' => 'Invalid username or password.']);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        /** @var User $authenticated */
        $authenticated = Auth::user();
        $authenticated->update([
            'failed_login_attempts' => 0,
            'locked_until' => null,
            'last_login_at' => now(),
        ]);

        $this->auditTrail->log('authentication', 'LOGIN_SUCCESS', null, null, ['username' => $authenticated->username], null, $authenticated);

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user !== null) {
            $this->auditTrail->log('authentication', 'LOGOUT', null, null, ['username' => $user->username], null, $user);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'You have been signed out safely.');
    }
}
