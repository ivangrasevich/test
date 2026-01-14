<?php
declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use Illuminate\Routing\Redirector;
use Illuminate\Support\MessageBag;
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

            $user = auth('web')->user();

            // admin → /admin
            if ($user->roles()->where('key', 'admin')->exists()) {
                return redirect('/admin');
            }

            // approver / reviewer → /admin/payments
            if (
                $user->roles()
                    ->whereIn('key', ['approver', 'reviewer'])
                    ->exists()
            ) {
                return redirect('/admin/payments');
            }

            auth('web')->logout();
        }

        return back()->withErrors([
            'email' => ['These credentials do not match our records.'],
        ]);
    }


    public function logout(): Redirector|Application|RedirectResponse
    {
        Auth::logout();

        return redirect('/admin/login');
    }
}
