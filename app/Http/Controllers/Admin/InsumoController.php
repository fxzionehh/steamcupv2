<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Insumo;
use Illuminate\Http\Request;
use Inertia\Inertia;

class InsumoController extends Controller
{

    public function index()
    {
        return Inertia::render('Admin/Insumos/Index', [
            'insumos' => Insumo::orderBy('nombre')->get(),
        ]);
    }


    public function edit($id)
    {
        $insumo = Insumo::find($id);

        if (!$insumo) {
            return response()->json([
                'error' => 'No encontrado',
            ], 404);
        }

        return response()->json($insumo);
    }

 
    public function store(Request $request)
    {
        $id = $request->id;
        $insumoExistente = $id ? Insumo::findOrFail($id) : null;

        $nombreRules = ['required', 'string', 'max:100', 'regex:/[\pL]/u'];
        if (!$insumoExistente || $request->nombre !== $insumoExistente->nombre) {
            $nombreRules[] = 'not_regex:/[0-9]/';
        }

        $validated = $request->validate([
            'nombre' => $nombreRules,
            'stock' => 'required|integer|min:0',
        ], [
            'nombre.required' => 'El nombre del insumo es obligatorio.',
            'nombre.not_regex' => 'El nombre del insumo no puede contener números.',
            'nombre.regex' => 'El nombre del insumo debe contener letras válidas.',
            'stock.required' => 'El stock es obligatorio.',
            'stock.min' => 'El stock no puede ser negativo.',
        ]);

        if ($insumoExistente) {
            $insumoExistente->nombre = $validated['nombre'];
            $insumoExistente->stock = $validated['stock'];

            $insumoExistente->save();
        } else {
            $insumo = new Insumo();

            $insumo->nombre = $validated['nombre'];
            $insumo->stock = $validated['stock'];

            $insumo->save();
        }

        return back()->with('success', $id ? 'Insumo actualizado correctamente.' : 'Insumo creado correctamente.');
    }


    public function destroy(Insumo $insumo)
    {
        $insumo->stock = 0;
        $insumo->save();

        return back()->with('success', 'El insumo quedó en estado sin stock.');
    }
}