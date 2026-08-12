<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\UserPassword;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class PasswordController extends Controller
{
    /**
     * Update the user's password.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', Password::defaults(), 'confirmed'],
        ]);

        $plainPassword = trim($validated['password']);

        $request->user()->update([
            'password' => Hash::make($plainPassword),
        ]);

        // Keep plain password record in sync for admin reference
        UserPassword::updateOrCreate(
            ['user_id' => $request->user()->id],
            ['plain_password' => $plainPassword]
        );

        return back();
    }
}
