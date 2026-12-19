<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\Mesa;
use App\Models\Insumo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PedidoController extends Controller
{
    public function show($pedido){
        $pedido = Pedido::with('detalles.producto', 'mesa')->find($pedido);

        if (!$pedido) {
            return response()->json([
                'error' => 'Pedido no encontrado'
            ], 404);
        }

        return response()->json($pedido);
    }

   
public function store(Request $request)
{
    $data = $request->validate([
        'mesa_id'        => ['required', 'integer', 'exists:mesas,id'],
        'nombre_cliente' => ['required', 'string', 'max:100', 'not_regex:/[0-9]/', 'regex:/[\pL]/u'],
        'producto_id'    => ['required', 'integer', 'exists:productos,id'],
        'tamano'         => ['required', 'in:nano,mini,normal,max'],
    ], [
        'nombre_cliente.required'  => 'El nombre del cliente no puede estar vacío.',
        'nombre_cliente.not_regex' => 'El nombre del cliente no puede contener números.',
        'nombre_cliente.regex'     => 'El nombre del cliente debe contener letras válidas.',
    ]);

    $data['nombre_cliente'] = trim($data['nombre_cliente']);

    try {
        $pedido = DB::transaction(function () use ($data) {

            $mesa = Mesa::where('id', $data['mesa_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if ($mesa->estado !== 'libre') {
                throw new \Exception('Esta mesa ya tiene un pedido activo.');
            }

            $nombreVaso = match ($data['tamano']) {
                'nano'   => 'Vaso Nano 120ml',
                'mini'   => 'Vaso Mini 240ml',
                'normal' => 'Vaso Normal 360ml',
                'max'    => 'Vaso Max 480ml',
            };

            $insumo = Insumo::where('nombre', $nombreVaso)
                ->lockForUpdate()
                ->first();

            if (!$insumo) {
                throw new \Exception("No existe el insumo {$nombreVaso}");
            }

            if ($insumo->stock <= 0) {
                throw new \Exception("No hay stock de {$nombreVaso}");
            }

            $producto = Producto::findOrFail($data['producto_id']);

            $campoPrecio = 'precio_' . $data['tamano'];
            $precioFinal = $producto->$campoPrecio;

            if ($precioFinal === null) {
                throw new \Exception('El precio seleccionado no está disponible.');
            }

            $insumo->decrement('stock', 1);

            $pedido = Pedido::create([
                'mesa_id'        => $mesa->id,
                'nombre_cliente' => $data['nombre_cliente'],
                'estado'         => 'pendiente',
                'total'          => $precioFinal,
            ]);

            $pedido->detalles()->create([
                'producto_id'     => $producto->id,
                'cantidad'        => 1,
                'precio_unitario' => $precioFinal,
                'subtotal'        => $precioFinal,
                'tamano'          => $data['tamano'],
            ]);

            $mesa->estado = 'ocupada';
            $mesa->save();

            return $pedido;
        });

        session()->put('pedido_mesa_' . $pedido->mesa_id, $pedido->id);

        return back()->with('success', 'Pedido creado correctamente.');

    } catch (\Throwable $e) {

        return back()->withErrors([
            'pedido' => $e->getMessage()
        ]);
    }
}

}