<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    /** Old /profile page: change password is a popup in the layout now. */
    public function edit(): RedirectResponse
    {
        return redirect()->route('dashboard');
    }

    /** Change the signed-in user's own password. */
    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'current_password.current_password' => 'Your current password is incorrect.',
            'password.confirmed' => 'The new password confirmation does not match.',
        ]);

        // The User model casts "password" => "hashed", so assign the plain value.
        $request->user()->forceFill(['password' => $data['password']])->save();

        return back()->with('ok', 'Your password has been changed.');
    }
}
