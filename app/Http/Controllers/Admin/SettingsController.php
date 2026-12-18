<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Administrator;
use App\Models\User;
use App\Services\Activity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(): View
    {
        return view('admin.settings', ['admins' => Administrator::orderBy('id')->get()]);
    }

    public function save(Request $request): RedirectResponse
    {
        $admin = $request->user();
        $data = $request->validate([
            'name' => 'required|string|max:60', 'workspace' => 'required|string|max:32', 'timezone' => 'required|timezone',
            'current_password' => 'nullable|required_with:password|current_password:admin',
            'password' => 'nullable|string|min:12|max:72|confirmed',
            'events' => 'sometimes|array', 'events.*' => 'in:member,habit,check,security',
        ]);
        $admin->name = $data['name'];
        $admin->preferences = ['workspace' => $data['workspace'], 'timezone' => $data['timezone'], 'events' => $data['events'] ?? []];
        if (! empty($data['password'])) {
            $admin->password = $data['password'];
            $admin->remember_token = Str::random(60);
            DB::table('sessions')->where('user_id', $admin->id)->where('id', '!=', $request->session()->getId())->delete();
            DB::table('admin_resets')->where('email', $admin->email)->delete();
            $request->session()->regenerate();
        }
        $admin->save();
        Activity::record('security', 'Administrator saved workspace settings');

        return back()->with('notice', 'Changes saved.');
    }

    public function invite(Request $request): RedirectResponse
    {
        abort_unless($request->user()->owner, 403);
        $request->merge(['email' => Str::lower($request->string('email')->toString())]);
        $data = $request->validate(['name' => 'required|string|max:60', 'email' => 'required|email|max:255|unique:administrators,email']);
        $invite = Administrator::create($data + ['password' => Str::random(48)]);
        $token = Password::broker('administrators')->createToken($invite);
        Activity::record('security', 'Admin invitation created');

        return back()->with('invitation', route('password.reset', ['token' => $token, 'email' => $invite->email]));
    }

    public function sessions(Request $request): RedirectResponse
    {
        abort_unless($request->user()->owner, 403);
        DB::table('personal_access_tokens')->where('tokenable_type', (new User)->getMorphClass())->delete();
        Activity::record('security', 'All mobile sessions were reset', null, 'Warning');

        return back()->with('notice','Mobile sessions reset. Members will need to sign in again.');
    }
}
