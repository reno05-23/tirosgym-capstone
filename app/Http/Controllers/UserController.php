<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\PasswordPolicy;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Kelola Akun (khusus Owner): tambah, ubah, hapus akun owner/admin. */
class UserController extends Controller
{
    public function index()
    {
        return view('akun.index', ['users' => User::orderBy('role')->orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $v = $request->validate([
            'name'     => ['required', 'string', 'max:100'],
            'email'    => ['required', 'email', 'max:150', 'unique:users,email'],
            'role'     => ['required', Rule::in(array_keys(User::ROLES))],
            'password' => ['required', 'confirmed', PasswordPolicy::rule()],
        ], PasswordPolicy::messages());

        User::create($v);

        return redirect()->route('akun.index')->with('ok', 'Akun ' . $v['name'] . ' ditambahkan.');
    }

    public function edit(User $akun)
    {
        return view('akun.edit', ['u' => $akun]);
    }

    public function update(Request $request, User $akun)
    {
        $v = $request->validate([
            'name'     => ['required', 'string', 'max:100'],
            'email'    => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($akun->id)],
            'role'     => ['required', Rule::in(array_keys(User::ROLES))],
            'password' => ['nullable', 'confirmed', PasswordPolicy::rule()],
        ], PasswordPolicy::messages());

        // Minimal harus ada satu Owner supaya sistem tidak terkunci
        if ($akun->isOwner() && $v['role'] !== User::ROLE_OWNER
            && User::where('role', User::ROLE_OWNER)->where('id', '!=', $akun->id)->doesntExist()) {
            throw ValidationException::withMessages(['role' => 'Harus ada minimal satu akun Owner.']);
        }

        if (empty($v['password'])) {
            unset($v['password']);
        }
        $akun->update($v);

        return redirect()->route('akun.index')->with('ok', 'Akun ' . $akun->name . ' diperbarui.');
    }

    public function destroy(Request $request, User $akun)
    {
        if ($akun->id === $request->user()->id) {
            return back()->withErrors(['akun' => 'Akun yang sedang dipakai tidak bisa dihapus.']);
        }
        if ($akun->isOwner() && User::where('role', User::ROLE_OWNER)->where('id', '!=', $akun->id)->doesntExist()) {
            return back()->withErrors(['akun' => 'Owner terakhir tidak bisa dihapus.']);
        }

        $akun->delete();

        return redirect()->route('akun.index')->with('ok', 'Akun dihapus.');
    }
}
