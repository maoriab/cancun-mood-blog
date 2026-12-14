<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Usuarios que pueden entrar al panel. Esta sección solo la ven los administradores
 * (Gate "manage-users"); los demás usuarios solo escriben artículos.
 */
class UserController extends Controller
{
    public function index(): View
    {
        return view('admin.users.index', [
            'users' => User::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|lowercase|email|max:255|unique:users,email',
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [], $this->attributes());

        User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
        ])->forceFill([
            'email_verified_at' => now(),
            'is_admin' => $request->boolean('is_admin'),
        ])->save();

        return redirect()->route('admin.users.index')->with('success', 'Usuario creado. Ya puede entrar con su correo y contraseña.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'confirmed', Password::min(8)],
        ], [], $this->attributes());

        $isAdmin = $request->boolean('is_admin');

        if ($user->is_admin && ! $isAdmin) {
            if ($user->is($request->user())) {
                return back()->withErrors(['is_admin' => 'No puedes quitarte a ti mismo el permiso de administrador.']);
            }
            if (User::where('is_admin', true)->count() <= 1) {
                return back()->withErrors(['is_admin' => 'Tiene que quedar al menos un administrador.']);
            }
        }

        $user->name = $data['name'];
        $user->email = $data['email'];
        $user->is_admin = $isAdmin;

        // Si se deja vacía, se conserva la contraseña actual.
        if (! empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }

        $user->save();

        return redirect()->route('admin.users.index')->with('success', 'Usuario actualizado.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->withErrors(['user' => 'No puedes eliminar tu propio usuario.']);
        }

        if (User::count() <= 1) {
            return back()->withErrors(['user' => 'Tiene que quedar al menos un usuario.']);
        }

        // Sus artículos se quedan; solo pierden el autor (user_id queda vacío).
        $user->delete();

        return redirect()->route('admin.users.index')->with('success', 'Usuario eliminado.');
    }

    private function attributes(): array
    {
        return ['name' => 'nombre', 'email' => 'correo', 'password' => 'contraseña'];
    }
}
