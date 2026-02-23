<?php
declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTwoFactorChallengePassed
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!config('fortify.two_factor_enabled')) {
            return $next($request);
        }

        $user = $request->user('web');

        if (!$user) {
            return $next($request);
        }

        // User has 2FA confirmed but hasn't verified this session
        if ($user->two_factor_confirmed_at !== null
            && !$request->session()->get('two_factor_verified')
        ) {
            return redirect()->route('admin.two-factor.challenge');
        }

        // User has NOT set up 2FA yet — force them to settings page
        if ($user->two_factor_confirmed_at === null) {
            return redirect()->route('admin.two-factor.setup');
        }

        return $next($request);
    }
}
