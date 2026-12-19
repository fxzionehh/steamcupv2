<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class PerfilController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $user->loadMissing('role');

        $seccion = $request->query('seccion', 'datos');
        if (!in_array($seccion, ['datos', 'password'], true)) {
            $seccion = 'datos';
        }

        return Inertia::render('Perfil/Index', [
            'seccion' => $seccion,
            'perfil' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'rol' => $user->role?->nombre ?? 'Usuario',
            ],
        ]);
    }

    public function updateNombre(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'not_regex:/[0-9]/', 'regex:/[\pL]/u'],
            'email' => [
                'nullable',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
        ], [
            'name.required' => 'El nombre es obligatorio.',
            'name.not_regex' => 'El nombre no puede contener números.',
            'name.regex' => 'El nombre debe contener letras válidas.',
            'email.email' => 'Ingresa un correo electrónico válido.',
            'email.unique' => 'Este correo electrónico ya está registrado en otra cuenta.',
        ]);

        $user->name = trim($validated['name']);

        if (!empty($validated['email'])) {
            $user->email = strtolower(trim($validated['email']));
        }

        $user->save();

        return back()->with('success', 'Datos actualizados correctamente.');
    }

    public function updatePassword(Request $request)
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'current_password.required' => 'Ingresa tu contraseña actual.',
            'current_password.current_password' => 'La contraseña actual es incorrecta.',
            'password.required' => 'Ingresa tu nueva contraseña.',
            'password.min' => 'La nueva contraseña debe tener al menos 8 caracteres.',
            'password.confirmed' => 'Las contraseñas nuevas no coinciden.',
        ]);

        $user = $request->user();
        $user->password = Hash::make($validated['password']);
        $user->save();

        return back()->with('success', 'Contraseña actualizada correctamente.');
    }
}
