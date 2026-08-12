<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserAdminController extends Controller
{
    public function index(): View
    {
        $users = User::query()
            ->orderByRaw("CASE role WHEN 'admin' THEN 1 WHEN 'dapur' THEN 2 ELSE 3 END")
            ->orderBy('name')
            ->paginate(15);

        return view('admin.users.index', [
            'users' => $users,
            'roles' => User::roles(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone_number' => ['nullable', 'string', 'max:32', 'regex:/^\+?[0-9\s-]{8,20}$/'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', Rule::in(User::roles())],
        ]);

        User::query()->create($validated);

        return back()->with('user_saved', 'User baru berhasil ditambahkan.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone_number' => ['nullable', 'string', 'max:32', 'regex:/^\+?[0-9\s-]{8,20}$/'],
            'password' => ['nullable', 'string', 'min:8'],
            'role' => ['required', Rule::in(User::roles())],
        ]);

        if ($request->user()->is($user) && $validated['role'] !== $user->role) {
            return back()->withErrors([
                'role' => 'Role akun sendiri tidak bisa diubah dari halaman ini.',
            ]);
        }

        if (blank($validated['password'] ?? null)) {
            unset($validated['password']);
        }

        $user->update($validated);

        return back()->with('user_saved', "User {$user->name} berhasil diperbarui.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($request->user()->is($user)) {
            return back()->withErrors([
                'user' => 'Akun sendiri tidak bisa dihapus.',
            ]);
        }

        $name = $user->name;
        $user->delete();

        return back()->with('user_saved', "User {$name} berhasil dihapus.");
    }
}
