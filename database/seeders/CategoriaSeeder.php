<?php

namespace Database\Seeders;

use App\Models\Categoria;
use Illuminate\Database\Seeder;

class CategoriaSeeder extends Seeder
{
    public function run(): void
    {
        $categorias = [
            ['nombre' => 'Sobres', 'slug' => 'sobres', 'descripcion' => 'Sobres individuales (booster packs) de distintos sets.'],
            ['nombre' => 'Cajas', 'slug' => 'cajas', 'descripcion' => 'Cajas de sobres (booster boxes) para coleccionistas.'],
            ['nombre' => 'Cartas Individuales', 'slug' => 'cartas-individuales', 'descripcion' => 'Cartas sueltas, incluyendo ediciones raras y especiales.'],
            ['nombre' => 'Cartas Graduadas (PSA)', 'slug' => 'cartas-graduadas', 'descripcion' => 'Cartas autenticadas y graduadas profesionalmente por PSA.'],
            ['nombre' => 'Accesorios', 'slug' => 'accesorios', 'descripcion' => 'Fundas, carpetas, dados y otros accesorios para tu colección.'],
            ['nombre' => 'Figuras', 'slug' => 'figuras', 'descripcion' => 'Figuras coleccionables para tu colección.'],
        ];

        foreach ($categorias as $categoria) {
            Categoria::updateOrCreate(['slug' => $categoria['slug']], $categoria);
        }
    }
}
