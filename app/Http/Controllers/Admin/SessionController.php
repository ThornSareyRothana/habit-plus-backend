<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Administrator;
use App\Services\Activity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SessionController extends Controller
{
    public function form(Request $request, ?string $token = null): View|RedirectResponse
    {
        if (! $token && Auth::guard('admin')->check()) {
            return to_route('admin.dashboard');
        }

        return view('admin.login', compact('token'));
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => 'required|string|email|max:255', 'password' => 'required|string|max:72']);
        $data['email'] = Str::lower($data['email']);
        if (! Auth::guard('admin')->attempt($data, $request->boolean('remember'))) {
            Activity::record('security', 'Unsuccessful admin sign-in', null, 'Warning');

            return back()->withInput($request->only('email'))->withErrors(['email' => 'Incorrect admin email or password.']);
        }
        $request->session()->regenerate();
        Activity::record('security', 'Administrator signed in');

        return redirect()->intended(route('admin.dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('login');
    }

    public function forgot(Request $request): RedirectResponse
    {
        $email = Str::lower($request->validate(['email' => 'required|string|email|max:255'])['email']);
        Password::broker('administrators')->sendResetLink(['email' => $email]);

        return to_route('login')->with('notice', 'If that admin account exists, a reset link was generated. Local mail is written to the Laravel log.');
    }

    public function reset(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => 'required|string|email', 'password' => 'required|string|min:12|max:72|confirmed', 'token' => 'required|string']);
        $status = Password::broker('administrators')->reset($data, function (Administrator $admin, string $password) {
            $admin->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            DB::table('sessions')->where('user_id', $admin->id)->delete();
            Activity::record('security', 'Administrator password set');
        });
        if ($status !== Password::PASSWORD_RESET) {
            return back()->withErrors(['email' => __($status)]);
        }

        return to_route('login')->with('notice','Password saved. Sign in with your new password.');
    }
}
