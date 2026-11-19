<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Support\PasswordPolicy;

/** Akun saya: ganti password sendiri (owner maupun admin). */
class ProfileController extends Controller
{
    public function edit(Request $request)
    {
        return view('profil.edit', ['user' => $request->user()]);
    }

    public function updatePassword(Request $request)
    {
        $v = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password'         => ['required', 'confirmed', PasswordPolicy::rule()],
        ], PasswordPolicy::messages());

        $request->user()->update(['password' => $v['password']]);

        return redirect()->route('profil.edit')->with('ok', 'Password berhasil diganti.');
    }
}
