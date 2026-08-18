<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Producto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\View\View;

class ProductoController extends Controller
{
    /**
     * Cuántos productos recordar en la cookie.
     */
    private const MAX_VISTOS_RECIENTES = 8;

    /**
     * Listado del catálogo con búsqueda y filtros avanzados.
     */
    public function index(Request $request): View
    {
        $query = Producto::query()->with('categoria');

        if ($request->filled('nombre')) {
            $query->where('nombre', 'like', '%'.$request->input('nombre').'%');
        }

        if ($request->filled('categoria_id')) {
            $query->where('categoria_id', $request->input('categoria_id'));
        }

        if ($request->filled('categoria')) {
            $query->whereHas('categoria', function ($q) use ($request) {
                $q->where('slug', $request->input('categoria'));
            });
        }

        // Filtro rápido para cartas graduadas PSA
        if ($request->boolean('solo_psa')) {
            $query->where(function ($q) {
                $q->where('rareza', 'like', 'PSA%')
                  ->orWhereHas('categoria', function ($c) {
                      $c->where('slug', 'cartas-graduadas');
                  });
            });
        }

        if ($request->filled('set')) {
            $query->where('set', $request->input('set'));
        }

        if ($request->filled('rareza')) {
            $query->where('rareza', $request->input('rareza'));
        }

        if ($request->filled('precio_min')) {
            $query->where('precio', '>=', $request->input('precio_min'));
        }
        if ($request->filled('precio_max')) {
            $query->where('precio', '<=', $request->input('precio_max'));
        }

        $productos = $query->orderBy('nombre')->paginate(12)->withQueryString();

        $categorias = Categoria::orderBy('nombre')->get();
        $sets = Producto::whereNotNull('set')->distinct()->orderBy('set')->pluck('set');

        // Separación de rarezas para facilitar su selección en el filtro
        $rarezasGraduadas = Producto::whereNotNull('rareza')
            ->where('rareza', 'like', 'PSA%')
            ->distinct()
            ->orderBy('rareza')
            ->pluck('rareza');

        $rarezasEstandar = Producto::whereNotNull('rareza')
            ->where('rareza', 'not like', 'PSA%')
            ->distinct()
            ->orderBy('rareza')
            ->pluck('rareza');

        $rarezas = Producto::whereNotNull('rareza')->distinct()->orderBy('rareza')->pluck('rareza');

        return view('catalogo.index', compact(
            'productos', 
            'categorias', 
            'sets', 
            'rarezas', 
            'rarezasGraduadas', 
            'rarezasEstandar'
        ));
    }

    /**
     * Detalle de un producto. Registra el producto en la cookie de
     * "vistos recientemente".
     */
    public function show(Request $request, Producto $producto): View
    {
        $producto->load('categoria');

        $this->registrarVistaReciente($request, $producto);

        return view('catalogo.show', compact('producto'));
    }

    /**
     * Actualiza la cookie 'recently_viewed' con el id del producto visto,
     * dejándolo primero en la lista y sin duplicados, limitado a
     * MAX_VISTOS_RECIENTES elementos.
     */
    private function registrarVistaReciente(Request $request, Producto $producto): void
    {
        $vistos = json_decode($request->cookie('recently_viewed', '[]'), true);
        $vistos = is_array($vistos) ? $vistos : [];

        // Quitar el producto si ya estaba (para no repetirlo) y ponerlo primero
        $vistos = array_values(array_diff($vistos, [$producto->id]));
        array_unshift($vistos, $producto->id);

        // Limitar cantidad
        $vistos = array_slice($vistos, 0, self::MAX_VISTOS_RECIENTES);

        Cookie::queue(cookie(
            name: 'recently_viewed',
            value: json_encode($vistos),
            minutes: 1440, // 1 día, como pide el plan
            path: null,
            domain: null,
            secure: app()->isProduction(), // en local (http) no forzamos HTTPS
            httpOnly: true,
        ));
    }
}