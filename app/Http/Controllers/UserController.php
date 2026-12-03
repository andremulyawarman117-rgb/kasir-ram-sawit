<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\RamAktif;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index()
    {
        $data = User::dalamRam()->orderBy('role')->orderBy('name')->get();
        return view('users.index', compact('data'));
    }

    public function create()
    {
        return view('users.form', ['user' => new User(['role' => 'kasir', 'is_active' => true])]);
    }

    public function store(Request $r)
    {
        $d = $r->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
        ]);
        User::create($d + ['ram_id' => RamAktif::id(), 'is_active' => true]);
        return redirect()->route('users.index')->with('ok', 'Pengguna dibuat.');
    }

    public function edit(User $user)
    {
        return view('users.form', compact('user'));
    }

    public function update(Request $r, User $user)
    {
        $d = $r->validate([
            'name' => 'required|string|max:100',
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => 'nullable|string|min:8',
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
        ]);

        // Jangan sampai pemilik mengunci / menurunkan dirinya sendiri
        if ($user->id === $r->user()->id) {
            $d['role'] = $user->role;
            $aktif = true;
        } else {
            $aktif = $r->boolean('is_active');
        }

        if (empty($d['password'])) unset($d['password']);
        $user->update($d + ['is_active' => $aktif]);

        return redirect()->route('users.index')->with('ok', 'Pengguna diperbarui.');
    }
}
