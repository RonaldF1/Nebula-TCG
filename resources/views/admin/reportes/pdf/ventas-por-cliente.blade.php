<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <style>
        body { 
            font-family: "DejaVu Sans", sans-serif; 
            font-size: 12px; 
            color: #1e293b; 
        }
        h1 { font-size: 18px; margin-bottom: 4px; }
        p.subtitulo { color: #64748b; margin-top: 0; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 8px; border-bottom: 1px solid #cbd5e1; text-align: left; }
        th { background-color: #eaf4fb; }
        td.numero, th.numero { text-align: right; }
        tfoot td { font-weight: bold; border-top: 2px solid #1e293b; }
    </style>
</head>
<body>
    <h1>Nebula TCG — Reporte de Ventas por Cliente</h1>
    <p class="subtitulo">Generado el {{ now()->format('d/m/Y H:i') }}</p>

    <table>
        <thead>
            <tr>
                <th>Cliente</th>
                <th>Correo</th>
                <th class="numero">Pedidos</th>
                <th class="numero">Total gastado</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($datos as $fila)
                <tr>
                    <td>{{ $fila->user->name ?? 'Usuario eliminado' }}</td>
                    <td>{{ $fila->user->email ?? '—' }}</td>
                    <td class="numero">{{ $fila->cantidad_pedidos }}</td>
                    <td class="numero">&#8353;{{ number_format($fila->total_gastado, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="4">No hay ventas registradas.</td></tr>
            @endforelse
        </tbody>
        @if ($datos->isNotEmpty())
            <tfoot>
                <tr>
                    <td colspan="2">Total general</td>
                    <td class="numero">{{ $datos->sum('cantidad_pedidos') }}</td>
                    <td class="numero">&#8353;{{ number_format($datos->sum('total_gastado'), 2) }}</td>
                </tr>
            </tfoot>
        @endif
    </table>
</body>
</html>