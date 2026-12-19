<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;

class UsuarioController extends Controller
{

    public function index()
    {

        $roles = Role::all();
   //dd($roles);
        return Inertia::render('Admin/Usuarios/Index', [
            'usuarios' => User::with('role')->orderBy('name')->get(),
            'roles'    => Role::all(),
        ]);
    }

  
    public function edit($id)
    {
        $usuario = User::find($id);
        return $usuario 
            ? response()->json($usuario) 
            : response()->json(['error' => 'Usuario no encontrado'], 404);
    }

  
    public function store(Request $request)
    {
        $id = $request->id;

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'not_regex:/[0-9]/', 'regex:/[\pL]/u'],
            'email' => [
                'required',
                'email',
                Rule::unique('users', 'email')->ignore($id),
            ],
            'role_id' => 'required|exists:roles,id',
            'password' => $id
                ? 'nullable|string|min:8|confirmed'
                : 'required|string|min:8|confirmed',
        ], [
            'name.required' => 'El nombre es obligatorio.',
            'name.not_regex' => 'El nombre no puede contener números.',
            'name.regex' => 'El nombre debe contener letras válidas.',
            'email.required' => 'El correo electrónico es obligatorio.',
            'email.email' => 'Ingresa un correo electrónico válido.',
            'email.unique' => 'Este correo electrónico ya está registrado.',
            'role_id.required' => 'Debes seleccionar un rol.',
            'password.required' => 'La contraseña es obligatoria.',
            'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
            'password.confirmed' => 'Las contraseñas no coinciden.',
        ]);

        $rolSeleccionado = Role::find($validated['role_id']);

        if ($rolSeleccionado && strtolower($rolSeleccionado->nombre) === 'administrador') {
            $existeAdmin = User::whereHas('role', function ($query) {
                $query->whereRaw('LOWER(nombre) = ?', ['administrador']);
            })
                ->when($id, fn ($query) => $query->where('id', '!=', $id))
                ->exists();

            if ($existeAdmin) {
                return back()->withErrors([
                    'role_id' => 'Ya existe un administrador. No se puede crear otro segundo administrador.',
                ]);
            }
        }

        if ($id) {
            $usuario = User::with('role')->findOrFail($id);

            $usuario->name = $validated['name'];
            $usuario->email = $validated['email'];
            $usuario->role_id = $validated['role_id'];

            if (!empty($validated['password'])) {
                $usuario->password = Hash::make($validated['password']);
            }

            $usuario->save();
        } else {
            $usuario = new User();

            $usuario->name = $validated['name'];
            $usuario->email = $validated['email'];
            $usuario->role_id = $validated['role_id'];
            $usuario->password = Hash::make($validated['password']);

            $usuario->save();
        }

        return back()->with('success', $id ? 'Usuario actualizado correctamente.' : 'Usuario creado correctamente.');
    }

    public function destroy(User $usuario)
    {
        $usuario->load('role');

        if (strtolower($usuario->role?->nombre ?? '') === 'administrador') {
            return back()
                ->withErrors(['error' => 'El usuario administrador nunca se puede eliminar.'])
                ->with('error', 'El usuario administrador nunca se puede eliminar.');
        }

        $usuario->delete();

        return back()->with('success', 'Usuario eliminado correctamente.');
    }
}