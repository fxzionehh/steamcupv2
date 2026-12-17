<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Pedido;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Carbon\Carbon;

class ReporteController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date', 'after_or_equal:desde'],
        ]);

        $desde = $request->desde
            ? Carbon::parse($request->desde)->startOfDay()
            : now()->subDays(6)->startOfDay();

        $hasta = $request->hasta
            ? Carbon::parse($request->hasta)->endOfDay()
            : now()->endOfDay();

        $pedidos = Pedido::whereBetween('created_at', [$desde, $hasta]);

        $totalPedidos = (clone $pedidos)->count();

        $pedidosPagados = (clone $pedidos)
            ->where('estado', 'pagado')
            ->count();

        $ingresos = (clone $pedidos)
            ->where('estado', 'pagado')
            ->sum('total');

        $ticketPromedio = (clone $pedidos)
            ->where('estado', 'pagado')
            ->avg('total') ?? 0;

        $porEstado = (clone $pedidos)
            ->select('estado', DB::raw('COUNT(*) as total'))
            ->groupBy('estado')
            ->get();

        $porDia = (clone $pedidos)
            ->select(
                DB::raw('DATE(created_at) as fecha'),
                DB::raw('COUNT(*) as total')
            )
            ->groupBy(DB::raw('DATE(created_at)'))
            ->orderBy('fecha')
            ->get();

        $ingresosPorDia = (clone $pedidos)
            ->where('estado', 'pagado')
            ->select(
                DB::raw('DATE(created_at) as fecha'),
                DB::raw('SUM(total) as total')
            )
            ->groupBy(DB::raw('DATE(created_at)'))
            ->orderBy('fecha')
            ->get();

        $topProductos = DB::table('detalle_pedidos')
            ->join(
                'productos',
                'detalle_pedidos.producto_id',
                '=',
                'productos.id'
            )
            ->join(
                'pedidos',
                'detalle_pedidos.pedido_id',
                '=',
                'pedidos.id'
            )
            ->whereBetween('pedidos.created_at', [$desde, $hasta])
            ->select(
                'productos.nombre',
                DB::raw('SUM(detalle_pedidos.cantidad) as total')
            )
            ->groupBy('productos.id', 'productos.nombre')
            ->orderByDesc('total')
            ->limit(10)
            ->get();

        return Inertia::render('Admin/Reportes/Index', [
            'totalPedidos' => $totalPedidos,
            'pedidosPagados' => $pedidosPagados,
            'ingresos' => $ingresos,
            'ticketPromedio' => round($ticketPromedio),
            'porEstado' => $porEstado,
            'porDia' => $porDia,
            'ingresosPorDia' => $ingresosPorDia,
            'topProductos' => $topProductos,
            'desde' => $desde->format('Y-m-d'),
            'hasta' => $hasta->format('Y-m-d'),
        ]);
    }
}
