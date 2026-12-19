<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Producto;
use App\Models\Insumo;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ProductoController extends Controller
{
   
    public function index()
    {
        return Inertia::render('Admin/Productos/Index', [
            'productos' => Producto::orderBy('nombre')->get(),
            'insumos' => Insumo::orderBy('nombre')->get(),
        ]);
    }

   
    public function edit($id)
    {
        $producto = Producto::find($id);

        if (!$producto) {
            return response()->json([
                'error' => 'No encontrado',
            ], 404);
        }

        return response()->json($producto);
    }


    public function store(Request $request)
    {
        $id = $request->id;

        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:100', 'not_regex:/[0-9]/', 'regex:/[\pL]/u'],
            'precio_nano' => 'required|numeric|min:0',
            'precio_mini' => 'required|numeric|min:0',
            'precio_normal' => 'required|numeric|min:0',
            'precio_max' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:0',
        ], [
            'nombre.required' => 'El nombre del producto es obligatorio.',
            'nombre.not_regex' => 'El nombre del producto no puede contener números.',
            'nombre.regex' => 'El nombre del producto debe contener letras válidas.',
            'precio_nano.min' => 'El precio no puede ser negativo.',
            'precio_mini.min' => 'El precio no puede ser negativo.',
            'precio_normal.min' => 'El precio no puede ser negativo.',
            'precio_max.min' => 'El precio no puede ser negativo.',
            'stock.min' => 'El stock no puede ser negativo.',
        ]);

        if ($id) {

            $producto = Producto::findOrFail($id);

            $producto->nombre = $validated['nombre'];
            $producto->precio_nano = $validated['precio_nano'];
            $producto->precio_mini = $validated['precio_mini'];
            $producto->precio_normal = $validated['precio_normal'];
            $producto->precio_max = $validated['precio_max'];
            $producto->stock = $validated['stock'];

            $producto->save();
        } else {

            $producto = new Producto();

            $producto->nombre = $validated['nombre'];
            $producto->precio_nano = $validated['precio_nano'];
            $producto->precio_mini = $validated['precio_mini'];
            $producto->precio_normal = $validated['precio_normal'];
            $producto->precio_max = $validated['precio_max'];
            $producto->stock = $validated['stock'];

            $producto->save();
        }

        return back()->with('success', $id ? 'Producto actualizado correctamente.' : 'Producto creado correctamente.');
    }


    public function destroy(Producto $producto)
    {
        $producto->stock = 0;
        $producto->save();

        return back()->with('success', 'El producto quedó en estado sin stock.');
    }
}