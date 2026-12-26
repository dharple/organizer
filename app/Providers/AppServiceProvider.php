<?php

/**
 * This file is part of the Organizer package.
 *
 * (c) Doug Harple <dharple@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

/**
 * Application service provider.
 */
class AppServiceProvider extends ServiceProvider
{
    /**
     * Bootstraps any application services.
     */
    public function boot(): void
    {
        Password::defaults(fn () => Password::min(config('custom.password.min'))->uncompromised());

        RateLimiter::for('login', $this->limitLogins(...));
        RateLimiter::for('password-change', $this->limitPasswordChanges(...));
    }

    /**
     * Returns the limits applied to login attempts.
     *
     * @return Limit[]
     */
    private function limitLogins(Request $request): array
    {
        $input = $request->input('email');
        $email = Str::transliterate(Str::lower(is_string($input) ? $input : ''));
        $ip = (string) $request->ip();

        $limits = [
            Limit::perSecond(...config('custom.throttling.login.ip'))->by('ip:' . $ip),
            Limit::perSecond(...config('custom.throttling.login.email'))->by('email:' . $email),
        ];

        return array_map(fn (Limit $limit) => $limit->response($this->respondToThrottledLogin(...)), $limits);
    }

    /**
     * Returns the limit applied to password changes, which check the current
     * password.
     */
    private function limitPasswordChanges(Request $request): Limit
    {
        return Limit::perSecond(...config('custom.throttling.password_change'))
            ->by((string) $request->user()?->getAuthIdentifier())
            ->response($this->respondToThrottledPasswordChange(...));
    }

    /**
     * Registers any application services.
     */
    public function register(): void
    {
    }

    /**
     * Returns to the login form with an error when attempts are throttled.
     *
     * @param Request                   $request
     * @param array<string, int|string> $headers
     */
    private function respondToThrottledLogin(Request $request, array $headers): RedirectResponse
    {
        Log::warning('Login attempts throttled', ['ip' => $request->ip()]);

        $seconds = (int) ($headers['Retry-After'] ?? 60);

        return redirect()->route('login')
            ->withErrors(['email' => 'Too many login attempts. Please try again in ' . $seconds . ' seconds.'])
            ->onlyInput('email');
    }

    /**
     * Returns to the profile form with an error when attempts are throttled.
     *
     * @param Request                   $request
     * @param array<string, int|string> $headers
     */
    private function respondToThrottledPasswordChange(Request $request, array $headers): RedirectResponse
    {
        Log::warning('Password change attempts throttled', [
            'ip'   => $request->ip(),
            'user' => $request->user()?->getAuthIdentifier(),
        ]);

        $seconds = (int) ($headers['Retry-After'] ?? 60);

        return redirect()->route('profile.edit')
            ->withErrors(['current_password' => 'Too many attempts. Please try again in ' . $seconds . ' seconds.']);
    }
}
