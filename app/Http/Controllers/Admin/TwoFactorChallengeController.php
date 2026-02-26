<?php
declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Contracts\View\View;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Laravel\Fortify\TwoFactorAuthenticationProvider;

class TwoFactorChallengeController extends Controller
{
    public function create(Request $request): View|RedirectResponse
    {
        if (!$request->session()->has('login.id')) {
            return redirect()->route('admin.login');
        }

        return view('admin.auth.two-factor-challenge');
    }

    public function store(Request $request): RedirectResponse
    {
        if (!$request->session()->has('login.id')) {
            return redirect()->route('admin.login');
        }

        $loginId = (int) $request->session()->get('login.id');

        /** @var User $user */
        $user = User::query()->findOrFail($loginId);

        $code = $request->input('code');
        $recoveryCode = $request->input('recovery_code');

        $valid = false;

        if ($code && $user->two_factor_secret) {
            $valid = app(TwoFactorAuthenticationProvider::class)
                ->verify(
                    decrypt($user->two_factor_secret),
                    $code
                );
        } elseif ($recoveryCode) {
            $valid = $this->validateRecoveryCode($user, $recoveryCode);
        }

        if (!$valid) {
            return back()->withErrors([
                'code' => __('The provided two factor authentication code was invalid.'),
            ]);
        }

        auth('web')->login(
            $user,
            (bool) $request->session()->get('login.remember', false)
        );

        $request->session()->forget(['login.id', 'login.remember']);
        $request->session()->put('two_factor_verified', true);
        $request->session()->regenerate();

        if ($user->roles()->where('key', 'admin')->exists()) {
            return redirect('/admin');
        }

        if ($user->roles()->whereIn('key', ['approver', 'reviewer'])->exists()) {
            return redirect('/admin/payments');
        }

        auth('web')->logout();

        return redirect()->route('admin.login');
    }

    private function validateRecoveryCode(User $user, string $code): bool
    {
        if (!$user->two_factor_recovery_codes) {
            return false;
        }

        $recoveryCodes = json_decode(
            decrypt($user->two_factor_recovery_codes),
            true
        );

        if (!in_array($code, $recoveryCodes)) {
            return false;
        }

        $user->forceFill([
            'two_factor_recovery_codes' => encrypt(
                json_encode(array_values(array_diff($recoveryCodes, [$code])))
            ),
        ])->save();

        return true;
    }
}
