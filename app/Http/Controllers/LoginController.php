<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class LoginController extends Controller{
  
  public function create()
{
    if (Auth::check()) {

        $user = Auth::user();

        if ($user->role?->nombre === 'administrador') {
            return redirect('/dashboard/pedidos');
        }

        if ($user->role?->nombre === 'barista') {
            return redirect('/dashboard/preparacion');
        }

        if ($user->role?->nombre === 'cliente') {
            return redirect('/client');
        }
    }

    return Inertia::render('Login');
}

 public function store(Request $request)
{
    $credentials = $request->validate([
        'email' => ['required', 'email'],
        'password' => ['required'],
    ]);

    if (Auth::attempt($credentials)) {

        $request->session()->regenerate();

        $user = Auth::user();
        $user->loadMissing('role');

     
        if ($user->role?->nombre === 'administrador') {
            return redirect('/dashboard/pedidos');
        }

       
        if ($user->role?->nombre === 'barista') {
            return redirect('/dashboard/preparacion');
        }

       if ($user->role?->nombre === 'cliente') {
            return redirect('/client');
        }

        Auth::logout();

        return redirect('/')
            ->withErrors([
                'email' => 'no tienes permisos',
            ]);
    }

  
    return back()->withErrors([
        'email' => 'credenciales incorrectas',
    ]);
}

   
    public function destroy(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}