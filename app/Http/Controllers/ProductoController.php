<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Producto;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductoController extends Controller
{
    /**
     * Listado del catálogo con búsqueda y filtros avanzados.
     */
    public function index(Request $request): View
    {
        $query = Producto::query()->with('categoria');

        // Búsqueda por nombre
        if ($request->filled('nombre')) {
            $query->where('nombre', 'like', '%'.$request->input('nombre').'%');
        }

        // Filtro por categoría (por id, viene del <select> del panel de filtros)
        if ($request->filled('categoria_id')) {
            $query->where('categoria_id', $request->input('categoria_id'));
        }

        // Filtro por categoría (por slug, para links directos desde el home: ?categoria=cartas-individuales)
        if ($request->filled('categoria')) {
            $query->whereHas('categoria', function ($q) use ($request) {
                $q->where('slug', $request->input('categoria'));
            });
        }

        // Filtro por set
        if ($request->filled('set')) {
            $query->where('set', $request->input('set'));
        }

        // Filtro por rareza
        if ($request->filled('rareza')) {
            $query->where('rareza', $request->input('rareza'));
        }

        // Rango de precio
        if ($request->filled('precio_min')) {
            $query->where('precio', '>=', $request->input('precio_min'));
        }
        if ($request->filled('precio_max')) {
            $query->where('precio', '<=', $request->input('precio_max'));
        }

        $productos = $query->orderBy('nombre')->paginate(12)->withQueryString();

        // Datos para llenar los selects del formulario de filtros
        $categorias = Categoria::orderBy('nombre')->get();
        $sets = Producto::whereNotNull('set')->distinct()->orderBy('set')->pluck('set');
        $rarezas = Producto::whereNotNull('rareza')->distinct()->orderBy('rareza')->pluck('rareza');

        return view('catalogo.index', compact('productos', 'categorias', 'sets', 'rarezas'));
    }

    /**
     * Detalle de un producto.
     */
    public function show(Producto $producto): View
    {
        $producto->load('categoria');

        return view('catalogo.show', compact('producto'));
    }
}
