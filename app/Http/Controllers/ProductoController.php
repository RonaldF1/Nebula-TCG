<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Producto;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProductoController extends Controller
{
    private const MAX_VISTOS_RECIENTES = 8;

    // =========================================================
    // ============ VISTAS PÚBLICAS (catálogo) ================
    // =========================================================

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
        $rarezas = Producto::whereNotNull('rareza')->distinct()->orderBy('rareza')->pluck('rareza');

        return view('catalogo.index', compact('productos', 'categorias', 'sets', 'rarezas'));
    }

    public function show(Request $request, Producto $producto): View
    {
        $producto->load('categoria');

        $this->registrarVistaReciente($request, $producto);

        return view('catalogo.show', compact('producto'));
    }

    private function registrarVistaReciente(Request $request, Producto $producto): void
    {
        $vistos = json_decode($request->cookie('recently_viewed', '[]'), true);
        $vistos = is_array($vistos) ? $vistos : [];

        $vistos = array_values(array_diff($vistos, [$producto->id]));
        array_unshift($vistos, $producto->id);
        $vistos = array_slice($vistos, 0, self::MAX_VISTOS_RECIENTES);

        Cookie::queue(cookie(
            name: 'recently_viewed',
            value: json_encode($vistos),
            minutes: 1440,
            path: null,
            domain: null,
            secure: app()->isProduction(),
            httpOnly: true,
        ));
    }

    // =========================================================
    // ============ ADMINISTRACIÓN (CRUD) ======================
    // Todas estas rutas están protegidas por el middleware 'admin'
    // =========================================================

    /**
     * Panel de administración: tabla con todos los productos.
     */
    public function adminIndex(Request $request): View
    {
        $productos = Producto::with('categoria')
            ->orderBy('nombre')
            ->paginate(20)
            ->withQueryString();

        return view('admin.productos.index', compact('productos'));
    }

    /**
     * Formulario para crear un producto nuevo.
     */
    public function create(): View
    {
        $categorias = Categoria::orderBy('nombre')->get();

        return view('admin.productos.create_or_edit', [
            'producto' => new Producto(),
            'categorias' => $categorias,
            'modo' => 'crear',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $this->validarDatos($request);
        $datos['slug'] = $this->generarSlugUnico($datos['nombre']);

        if ($request->hasFile('imagen_archivo')) {
            $datos['imagen'] = $request->file('imagen_archivo')->store('productos', 'public');
        }

        Producto::create($datos);

        return redirect()
            ->route('admin.productos.index')
            ->with('status', 'Producto creado correctamente.');
    }

    /**
     * Formulario para editar un producto existente.
     */
    public function edit(Producto $producto): View
    {
        $categorias = Categoria::orderBy('nombre')->get();

        return view('admin.productos.create_or_edit', [
            'producto' => $producto,
            'categorias' => $categorias,
            'modo' => 'editar',
        ]);
    }

    public function update(Request $request, Producto $producto): RedirectResponse
    {
        $datos = $this->validarDatos($request, $producto->id);

        // Solo regeneramos el slug si cambió el nombre
        if ($datos['nombre'] !== $producto->nombre) {
            $datos['slug'] = $this->generarSlugUnico($datos['nombre'], $producto->id);
        }

        if ($request->hasFile('imagen_archivo')) {
            // Borramos la imagen anterior si existía y estaba en storage
            if ($producto->imagen) {
                Storage::disk('public')->delete($producto->imagen);
            }
            $datos['imagen'] = $request->file('imagen_archivo')->store('productos', 'public');
        }

        $producto->update($datos);

        return redirect()
            ->route('admin.productos.index')
            ->with('status', 'Producto actualizado correctamente.');
    }

    public function destroy(Producto $producto): RedirectResponse
    {
        if ($producto->imagen) {
            Storage::disk('public')->delete($producto->imagen);
        }

        $producto->delete();

        return redirect()
            ->route('admin.productos.index')
            ->with('status', 'Producto eliminado.');
    }

    /**
     * Reglas de validación compartidas entre store() y update().
     */
    private function validarDatos(Request $request, ?int $ignorarId = null): array
    {
        $reglaSlugUnico = $ignorarId
            ? "unique:productos,slug,{$ignorarId}"
            : 'unique:productos,slug';

        $validado = $request->validate([
            'categoria_id' => ['required', 'exists:categorias,id'],
            'nombre' => ['required', 'string', 'max:255'],
            'descripcion' => ['nullable', 'string'],
            'precio' => ['required', 'numeric', 'min:0'],
            'stock' => ['required', 'integer', 'min:0'],
            'set' => ['nullable', 'string', 'max:255'],
            'rareza' => ['nullable', 'string', 'max:255'],
            'anio' => ['nullable', 'integer', 'min:1990', 'max:2100'],
            'idioma' => ['required', 'string', 'max:255'],
            'tipo_producto' => ['required', 'string', 'max:255'],
            'imagen_archivo' => ['nullable', 'image', 'max:4096'],
        ]);

        unset($validado['imagen_archivo']);

        return $validado;
    }

    /**
     * Genera un slug único a partir del nombre (agregando -2, -3... si hace falta).
     */
    private function generarSlugUnico(string $nombre, ?int $ignorarId = null): string
    {
        $base = Str::slug($nombre);
        $slug = $base;
        $contador = 2;

        while (
            Producto::where('slug', $slug)
                ->when($ignorarId, fn ($q) => $q->where('id', '!=', $ignorarId))
                ->exists()
        ) {
            $slug = $base.'-'.$contador;
            $contador++;
        }

        return $slug;
    }
}
