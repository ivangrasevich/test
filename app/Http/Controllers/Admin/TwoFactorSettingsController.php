<?php
declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Contracts\View\View;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Laravel\Fortify\Actions\GenerateNewRecoveryCodes;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Laravel\Fortify\Actions\ConfirmTwoFactorAuthentication;
use Laravel\Fortify\Actions\DisableTwoFactorAuthentication;

class TwoFactorSettingsController extends Controller
{
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        return view('admin.auth.two-factor-settings', [
            'user' => $user,
            'enabled' => $user->two_factor_secret !== null,
            'confirmed' => $user->two_factor_confirmed_at !== null,
            'mandatory' => (bool) config('fortify.two_factor_enabled'),
        ]);
    }

    public function enable(Request $request, EnableTwoFactorAuthentication $action): RedirectResponse
    {
        $action($request->user(), false);

        return back()->with('status', 'two-factor-authentication-enabled');
    }

    public function confirm(Request $request, ConfirmTwoFactorAuthentication $action): RedirectResponse
    {
        $request->validate(['code' => 'required|string']);

        $action($request->user(), $request->input('code'));

        $request->session()->put('two_factor_verified', true);

        return redirect()->route('admin.two-factor.settings')
            ->with('status', 'two-factor-authentication-confirmed');
    }

    public function disable(Request $request, DisableTwoFactorAuthentication $action): RedirectResponse
    {
        if (config('fortify.two_factor_enabled')) {
            return back()->withErrors(['2fa' => __('Two factor authentication is mandatory and cannot be disabled.')]);
        }

        $action($request->user());

        return back()->with('status', 'two-factor-authentication-disabled');
    }

    public function regenerateRecoveryCodes(Request $request, GenerateNewRecoveryCodes $action): RedirectResponse
    {
        $action($request->user());

        return back()->with('status', 'recovery-codes-generated');
    }
}
