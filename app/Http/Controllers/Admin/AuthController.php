<?php
declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Models\User;
use Illuminate\Routing\Redirector;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\RedirectResponse;
use Illuminate\Contracts\View\Factory;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Contracts\Foundation\Application;

class AuthController extends AdminController
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('guest')->except('logout');
    }

    /**
     * @return Factory|View|Application
     */
    public function showLoginForm(): Factory|View|Application
    {
        return view('admin.auth.login');
    }

    public function login(LoginRequest $request): Redirector|Application|RedirectResponse
    {
        if (auth('web')->attempt($request->validated())) {

            /** @var User $user */
            $user = auth('web')->user();

            if (config('fortify.two_factor_enabled') && $user->two_factor_confirmed_at !== null) {
                auth('web')->logout();

                $request->session()->put('login.id', $user->id);
                $request->session()->put('login.remember', $request->boolean('remember'));

                return redirect()->route('admin.two-factor.challenge');
            }

            $request->session()->put('two_factor_verified', true);

            return $this->redirectByRole($user);
        }

        return back()->withErrors([
            'email' => ['These credentials do not match our records.'],
        ]);
    }

    public function logout(): Redirector|Application|RedirectResponse
    {
        $request = request();
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/admin/login');
    }

    private function redirectByRole(User $user): Redirector|Application|RedirectResponse
    {
        if ($user->roles()->where('key', 'admin')->exists()) {
            return redirect('/admin');
        }

        if ($user->roles()->whereIn('key', ['approver', 'reviewer'])->exists()) {
            return redirect('/admin/payments');
        }

        auth('web')->logout();

        return back()->withErrors([
            'email' => ['These credentials do not match our records.'],
        ]);
    }
}
