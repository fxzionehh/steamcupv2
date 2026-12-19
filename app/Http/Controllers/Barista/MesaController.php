<?php

namespace App\Http\Controllers\Barista;

use App\Http\Controllers\Controller;
use App\Models\Mesa;
use App\Models\Producto;
use App\Models\Pedido;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class MesaController extends Controller
{
  
    public function index()
    {
        return Inertia::render('Admin/Mesas/Index', [
            'mesas' => Mesa::orderBy('numero')->get()
        ]);
    }

  
public function show($id, Request $request)
{
    $mesa = Mesa::findOrFail($id);

    if (!$request->token || $request->token !== $mesa->qr_token) {
        abort(403, 'Error');
    }

    $productos = Producto::select(
        'id',
        'nombre',
        'precio_nano',
        'precio_mini',
        'precio_normal',
        'precio_max',
        'stock'
    )->orderBy('nombre')->get();

    $pedidoActual = Pedido::with('detalles.producto')
    ->where('mesa_id', $mesa->id)
    ->whereIn('estado', ['pendiente', 'en_preparacion', 'listo'])
    ->latest()
    ->first();

// Comprobar si este navegador realizó el pedido actual
$pedidoCliente = session('pedido_mesa_' . $mesa->id);

$esClienteDelPedido = $pedidoActual &&
    $pedidoCliente == $pedidoActual->id;

// Puede pedir si la mesa está libre o si es el cliente que hizo el pedido
$puedePedir = $mesa->estado === 'libre' || $esClienteDelPedido;

return Inertia::render('Client/Index', [
    'mesaActual'   => $mesa,
    'productos'    => $productos,
    'pedidoActual' => $esClienteDelPedido ? $pedidoActual : null,
    'puedePedir'   => $puedePedir,
]);
}

    public function store(Request $request)
    {
        $id = $request->id;

        $validated = $request->validate([
            'numero' => [
                'required',
                'integer',
                'min:1',
                Rule::unique('mesas', 'numero')->ignore($id),
            ],
        ], [
            'numero.required' => 'El número de mesa es obligatorio.',
            'numero.integer' => 'El número de mesa debe ser un número entero.',
            'numero.min' => 'El número de mesa debe ser mayor o igual a 1 (no se permiten números negativos).',
            'numero.unique' => 'Ya existe una mesa con ese número.',
        ]);

        if ($id) {
            $mesa = Mesa::findOrFail($id);
            $mesa->numero = (int) $validated['numero'];

            if (!$mesa->qr_token) {
                $mesa->qr_token = Str::random(20);
            }

            $mesa->save();

        } else {
            $mesa = new Mesa();
            $mesa->numero = (int) $validated['numero'];
            $mesa->qr_token = Str::random(20);
            $mesa->save();

        }

        return back();
    }


   public function destroy($id)
{
    $mesa = Mesa::findOrFail($id);
    $mesa->delete();

    return back();
}
}