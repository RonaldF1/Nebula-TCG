<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ReportController extends Controller
{
    /**
     * Estados que cuentan como "venta real" para los reportes.
     * Pedidos pendientes, cancelados o con pago fallido no suman.
     */
    private const ESTADOS_VENTA_VALIDA = [
        Order::ESTADO_PAGADO,
        Order::ESTADO_PROCESANDO,
        Order::ESTADO_COMPLETADO,
    ];

    // =========================================================
    // ==================  VENTAS POR MES  ======================
    // =========================================================

    public function ventasPorMes(): View
    {
        $datos = $this->obtenerVentasPorMes();

        return view('admin.reportes.ventas-por-mes', compact('datos'));
    }

    public function pdfVentasPorMes(): Response
    {
        $datos = $this->obtenerVentasPorMes();

        $pdf = Pdf::loadView('admin.reportes.pdf.ventas-por-mes', compact('datos'));

        return $pdf->download('nebula-tcg-ventas-por-mes.pdf');
    }

    private function obtenerVentasPorMes(): Collection
    {
        // strftime funciona con SQLite. Si el proyecto migra a MySQL
        // más adelante, esta línea debe cambiar a DATE_FORMAT(created_at, '%Y-%m').
        return Order::whereIn('estado', self::ESTADOS_VENTA_VALIDA)
            ->selectRaw("strftime('%Y-%m', created_at) as mes")
            ->selectRaw('COUNT(*) as cantidad_pedidos')
            ->selectRaw('SUM(total) as total_ventas')
            ->groupBy('mes')
            ->orderByDesc('mes')
            ->get();
    }

    // =========================================================
    // ================  VENTAS POR CLIENTE  ====================
    // =========================================================

    public function ventasPorCliente(): View
    {
        $datos = $this->obtenerVentasPorCliente();

        return view('admin.reportes.ventas-por-cliente', compact('datos'));
    }

    public function pdfVentasPorCliente(): Response
    {
        $datos = $this->obtenerVentasPorCliente();

        $pdf = Pdf::loadView('admin.reportes.pdf.ventas-por-cliente', compact('datos'));

        return $pdf->download('nebula-tcg-ventas-por-cliente.pdf');
    }

    private function obtenerVentasPorCliente(): Collection
    {
        return Order::whereIn('estado', self::ESTADOS_VENTA_VALIDA)
            ->with('user:id,name,email')
            ->selectRaw('user_id')
            ->selectRaw('COUNT(*) as cantidad_pedidos')
            ->selectRaw('SUM(total) as total_gastado')
            ->groupBy('user_id')
            ->orderByDesc('total_gastado')
            ->get();
    }
}
