<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function index()
    {
        return view('admin.admins', [
            'admins' => User::where('is_admin', true)->orderBy('email')->get(),
            'pending' => Setting::adminInvites(),
        ]);
    }

    public function store(Request $request)
    {
        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);
        $email = $request->validate(['email' => ['required', 'email', 'max:190']])['email'];

        if ($user = User::where('email', $email)->first()) {
            $user->forceFill(['is_admin' => true])->save();

            return back()->with('success', "$email is now an admin.");
        }

        Setting::putAdminInvites(array_merge(Setting::adminInvites(), [$email]));

        return back()->with('success', "$email will become an admin as soon as they sign up.");
    }

    public function destroy(Request $request, User $user)
    {
        abort_if($user->is($request->user()), 422, 'You cannot remove your own admin rights.');
        $user->forceFill(['is_admin' => false])->save();

        return back()->with('success', "{$user->email} is no longer an admin.");
    }

    public function cancelInvite(Request $request)
    {
        $email = strtolower(trim((string) $request->input('email')));
        Setting::putAdminInvites(array_diff(Setting::adminInvites(), [$email]));

        return back()->with('success', "Invite for $email removed.");
    }
}
