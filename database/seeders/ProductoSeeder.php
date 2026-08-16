<?php

namespace Database\Seeders;

use App\Models\Categoria;
use App\Models\Producto;
use Illuminate\Database\Seeder;

class ProductoSeeder extends Seeder
{
    public function run(): void
    {
        $sobres = Categoria::where('slug', 'sobres')->first();
        $cajas = Categoria::where('slug', 'cajas')->first();
        $cartas = Categoria::where('slug', 'cartas-individuales')->first();
        $graduadas = Categoria::where('slug', 'cartas-graduadas')->first();
        $accesorios = Categoria::where('slug', 'accesorios')->first();
        $figuras = Categoria::where('slug', 'figuras')->first();

        // Limpiamos la tabla antes de re-sembrar, para evitar duplicados
        // de corridas anteriores del seeder (con slugs viejos aleatorios).
        Producto::query()->delete();

        $productos = [
            // ===== SOBRES =====
            ['categoria_id' => $sobres->id, 'nombre' => 'Sobre Base Set', 'slug' => 'sobre-base-set', 'set' => 'Base Set', 'rareza' => null, 'anio' => 1999, 'idioma' => 'inglés', 'tipo_producto' => 'sobre', 'precio' => 4800, 'stock' => 25],
            ['categoria_id' => $sobres->id, 'nombre' => 'Sobre Pokémon 151', 'slug' => 'sobre-pokemon-151', 'set' => 'Pokémon 151', 'rareza' => null, 'anio' => 2023, 'idioma' => 'inglés', 'tipo_producto' => 'sobre', 'precio' => 5500, 'stock' => 155],
            ['categoria_id' => $sobres->id, 'nombre' => 'Sobre Prismatic Evolutions', 'slug' => 'sobre-prismatic-evolutions', 'set' => 'Prismatic Evolutions', 'rareza' => null, 'anio' => 2025, 'idioma' => 'inglés', 'tipo_producto' => 'sobre', 'precio' => 6500, 'stock' => 640],
            ['categoria_id' => $sobres->id, 'nombre' => 'Sobre Surging Sparks', 'slug' => 'sobre-surging-sparks', 'set' => 'Surging Sparks', 'rareza' => null, 'anio' => 2024, 'idioma' => 'inglés', 'tipo_producto' => 'sobre', 'precio' => 5800, 'stock' => 338],
            ['categoria_id' => $sobres->id, 'nombre' => 'Sobre Mega Evolution', 'slug' => 'sobre-mega-evolution', 'set' => 'Mega Evolution', 'rareza' => null, 'anio' => 2026, 'idioma' => 'inglés', 'tipo_producto' => 'sobre', 'precio' => 6200, 'stock' => 430],

            // ===== CAJAS =====
            ['categoria_id' => $cajas->id, 'nombre' => 'Caja Base Set', 'slug' => 'caja-base-set', 'set' => 'Base Set', 'rareza' => null, 'anio' => 1999, 'idioma' => 'inglés', 'tipo_producto' => 'caja', 'precio' => 120000, 'stock' => 16],
            ['categoria_id' => $cajas->id, 'nombre' => 'Caja Pokémon 151', 'slug' => 'caja-pokemon-151', 'set' => 'Pokémon 151', 'rareza' => null, 'anio' => 2023, 'idioma' => 'inglés', 'tipo_producto' => 'caja', 'precio' => 145000, 'stock' => 18],
            ['categoria_id' => $cajas->id, 'nombre' => 'Caja Prismatic Evolutions', 'slug' => 'caja-prismatic-evolutions', 'set' => 'Prismatic Evolutions', 'rareza' => null, 'anio' => 2025, 'idioma' => 'inglés', 'tipo_producto' => 'caja', 'precio' => 165000, 'stock' => 15],
            ['categoria_id' => $cajas->id, 'nombre' => 'Caja Surging Sparks', 'slug' => 'caja-surging-sparks', 'set' => 'Surging Sparks', 'rareza' => null, 'anio' => 2024, 'idioma' => 'inglés', 'tipo_producto' => 'caja', 'precio' => 150000, 'stock' => 61],
            ['categoria_id' => $cajas->id, 'nombre' => 'Caja Mega Evolution', 'slug' => 'caja-mega-evolution', 'set' => 'Mega Evolution', 'rareza' => null, 'anio' => 2026, 'idioma' => 'inglés', 'tipo_producto' => 'caja', 'precio' => 170000, 'stock' => 57],

            // ===== CARTAS: BASE SET =====
            ['categoria_id' => $cartas->id, 'nombre' => 'Alakazam', 'slug' => 'alakazam-base-set', 'set' => 'Base Set', 'rareza' => 'Rara', 'anio' => 1999, 'idioma' => 'inglés', 'tipo_producto' => 'carta', 'precio' => 8000, 'stock' => 33],
            ['categoria_id' => $cartas->id, 'nombre' => 'Blastoise', 'slug' => 'blastoise-base-set', 'set' => 'Base Set', 'rareza' => 'Rara', 'anio' => 1999, 'idioma' => 'inglés', 'tipo_producto' => 'carta', 'precio' => 9500, 'stock' => 69],
            ['categoria_id' => $cartas->id, 'nombre' => 'Charizard', 'slug' => 'charizard-base-set', 'set' => 'Base Set', 'rareza' => 'Ultra Rara', 'anio' => 1999, 'idioma' => 'inglés', 'tipo_producto' => 'carta', 'precio' => 45000, 'stock' => 26],
            ['categoria_id' => $cartas->id, 'nombre' => 'Pikachu (Base Set)', 'slug' => 'pikachu-base-set', 'set' => 'Base Set', 'rareza' => 'Común', 'anio' => 1999, 'idioma' => 'inglés', 'tipo_producto' => 'carta', 'precio' => 1500, 'stock' => 15],

            // ===== CARTAS: MEGA EVOLUTION =====
            ['categoria_id' => $cartas->id, 'nombre' => 'Lillie ex', 'slug' => 'lillie-ex-mega-evolution', 'set' => 'Mega Evolution', 'rareza' => 'Ultra Rara', 'anio' => 2026, 'idioma' => 'inglés', 'tipo_producto' => 'carta', 'precio' => 22000, 'stock' => 42],
            ['categoria_id' => $cartas->id, 'nombre' => 'Mega Charizard Y ex', 'slug' => 'mega-charizard-y-ex-mega-evolution', 'set' => 'Mega Evolution', 'rareza' => 'Ultra Rara', 'anio' => 2026, 'idioma' => 'inglés', 'tipo_producto' => 'carta', 'precio' => 38000, 'stock' => 87],
            ['categoria_id' => $cartas->id, 'nombre' => 'Mega Gengar ex', 'slug' => 'mega-gengar-ex-mega-evolution', 'set' => 'Mega Evolution', 'rareza' => 'Ultra Rara', 'anio' => 2026, 'idioma' => 'inglés', 'tipo_producto' => 'carta', 'precio' => 34000, 'stock' => 55],
            ['categoria_id' => $cartas->id, 'nombre' => 'Mimikyu (Equipo Rocket)', 'slug' => 'mimikyuequiporocket-mega-evolution', 'set' => 'Mega Evolution', 'rareza' => 'Rara', 'anio' => 2026, 'idioma' => 'inglés', 'tipo_producto' => 'carta', 'precio' => 9000, 'stock' => 28],
            ['categoria_id' => $cartas->id, 'nombre' => 'Psyduck', 'slug' => 'psyduck-mega-evolution', 'set' => 'Mega Evolution', 'rareza' => 'Común', 'anio' => 2026, 'idioma' => 'inglés', 'tipo_producto' => 'carta', 'precio' => 1300, 'stock' => 20],
            ['categoria_id' => $cartas->id, 'nombre' => 'Scorbunny', 'slug' => 'scorbunny-mega-evolution', 'set' => 'Mega Evolution', 'rareza' => 'Común', 'anio' => 2026, 'idioma' => 'inglés', 'tipo_producto' => 'carta', 'precio' => 1400, 'stock' => 18],

            // ===== CARTAS: POKÉMON 151 =====
            ['categoria_id' => $cartas->id, 'nombre' => 'Charizard ex', 'slug' => 'charizard-ex', 'set' => 'Pokémon 151', 'rareza' => 'Ultra Rara', 'anio' => 2023, 'idioma' => 'inglés', 'tipo_producto' => 'carta', 'precio' => 32000, 'stock' => 27],
            ['categoria_id' => $cartas->id, 'nombre' => 'Erika', 'slug' => 'erika-pokemon-151', 'set' => 'Pokémon 151', 'rareza' => 'Poco Común', 'anio' => 2023, 'idioma' => 'inglés', 'tipo_producto' => 'carta', 'precio' => 2500, 'stock' => 10],
            ['categoria_id' => $cartas->id, 'nombre' => 'Mew ex', 'slug' => 'mew-ex-pokemon-151', 'set' => 'Pokémon 151', 'rareza' => 'Ultra Rara', 'anio' => 2023, 'idioma' => 'inglés', 'tipo_producto' => 'carta', 'precio' => 29000, 'stock' => 23],
            ['categoria_id' => $cartas->id, 'nombre' => 'Pikachu (Pokémon 151)', 'slug' => 'pikachu-pokemon-151', 'set' => 'Pokémon 151', 'rareza' => 'Común', 'anio' => 2023, 'idioma' => 'inglés', 'tipo_producto' => 'carta', 'precio' => 1600, 'stock' => 15],
            ['categoria_id' => $cartas->id, 'nombre' => 'Squirtle', 'slug' => 'squirtle-pokemon-151', 'set' => 'Pokémon 151', 'rareza' => 'Común', 'anio' => 2023, 'idioma' => 'inglés', 'tipo_producto' => 'carta', 'precio' => 1500, 'stock' => 15],

            // ===== CARTAS: PRISMATIC EVOLUTIONS =====
            ['categoria_id' => $cartas->id, 'nombre' => 'Erin (Entrenadora)', 'slug' => 'erin-trainer-prismatic-evolutions', 'set' => 'Prismatic Evolutions', 'rareza' => 'Poco Común', 'anio' => 2025, 'idioma' => 'inglés', 'tipo_producto' => 'carta', 'precio' => 2200, 'stock' => 19],
            ['categoria_id' => $cartas->id, 'nombre' => 'Leafeon ex', 'slug' => 'leafeon-ex-prismatic-evolutions', 'set' => 'Prismatic Evolutions', 'rareza' => 'Ultra Rara', 'anio' => 2025, 'idioma' => 'inglés', 'tipo_producto' => 'carta', 'precio' => 24000, 'stock' => 14],
            ['categoria_id' => $cartas->id, 'nombre' => 'Slowpoke', 'slug' => 'slowpoke-prismatic-evolutions', 'set' => 'Prismatic Evolutions', 'rareza' => 'Común', 'anio' => 2025, 'idioma' => 'inglés', 'tipo_producto' => 'carta', 'precio' => 1300, 'stock' => 18],
            ['categoria_id' => $cartas->id, 'nombre' => 'Umbreon ex', 'slug' => 'umbreon-ex-prismatic-evolutions', 'set' => 'Prismatic Evolutions', 'rareza' => 'Ultra Rara', 'anio' => 2025, 'idioma' => 'inglés', 'tipo_producto' => 'carta', 'precio' => 26000, 'stock' => 32],
            ['categoria_id' => $cartas->id, 'nombre' => 'Sylveon ex', 'slug' => 'sylveon-ex-prismatic-evolutions', 'set' => 'Prismatic Evolutions', 'rareza' => 'Ultra Rara', 'anio' => 2025, 'idioma' => 'inglés', 'tipo_producto' => 'carta', 'precio' => 27000, 'stock' => 32],
            ['categoria_id' => $cartas->id, 'nombre' => 'Espeon ex', 'slug' => 'espeon-ex-prismatic-evolutions', 'set' => 'Prismatic Evolutions', 'rareza' => 'Ultra Rara', 'anio' => 2025, 'idioma' => 'inglés', 'tipo_producto' => 'carta', 'precio' => 25000, 'stock' => 39],
            ['categoria_id' => $cartas->id, 'nombre' => 'Jolteon ex', 'slug' => 'jolteon-ex-prismatic-evolutions', 'set' => 'Prismatic Evolutions', 'rareza' => 'Ultra Rara', 'anio' => 2025, 'idioma' => 'inglés', 'tipo_producto' => 'carta', 'precio' => 24500, 'stock' => 32],
            ['categoria_id' => $cartas->id, 'nombre' => 'Glaceon ex', 'slug' => 'glaceon-ex-prismatic-evolutions', 'set' => 'Prismatic Evolutions', 'rareza' => 'Ultra Rara', 'anio' => 2025, 'idioma' => 'inglés', 'tipo_producto' => 'carta', 'precio' => 23500, 'stock' => 36],
            ['categoria_id' => $cartas->id, 'nombre' => 'Vaporeon ex', 'slug' => 'vaporeon-ex-prismatic-evolutions', 'set' => 'Prismatic Evolutions', 'rareza' => 'Ultra Rara', 'anio' => 2025, 'idioma' => 'inglés', 'tipo_producto' => 'carta', 'precio' => 25500, 'stock' => 31],
            ['categoria_id' => $cartas->id, 'nombre' => 'Flareon ex', 'slug' => 'flareon-ex-prismatic-evolutions', 'set' => 'Prismatic Evolutions', 'rareza' => 'Ultra Rara', 'anio' => 2025, 'idioma' => 'inglés', 'tipo_producto' => 'carta', 'precio' => 24800, 'stock' => 38],

            // ===== CARTAS: SURGING SPARKS =====
            ['categoria_id' => $cartas->id, 'nombre' => 'Eevee', 'slug' => 'eevee-surging-sparks', 'set' => 'Surging Sparks', 'rareza' => 'Común', 'anio' => 2024, 'idioma' => 'inglés', 'tipo_producto' => 'carta', 'precio' => 1300, 'stock' => 15],
            ['categoria_id' => $cartas->id, 'nombre' => 'Dugtrio de Alola', 'slug' => 'dugtriodealola-surging-sparks', 'set' => 'Surging Sparks', 'rareza' => 'Poco Común', 'anio' => 2024, 'idioma' => 'inglés', 'tipo_producto' => 'carta', 'precio' => 3200, 'stock' => 81],
            ['categoria_id' => $cartas->id, 'nombre' => 'Latias ex', 'slug' => 'latias-ex-surging-sparks', 'set' => 'Surging Sparks', 'rareza' => 'Ultra Rara', 'anio' => 2024, 'idioma' => 'inglés', 'tipo_producto' => 'carta', 'precio' => 21000, 'stock' => 10],
            ['categoria_id' => $cartas->id, 'nombre' => 'Milotic ex', 'slug' => 'milotic-ex-surging-sparks', 'set' => 'Surging Sparks', 'rareza' => 'Ultra Rara', 'anio' => 2024, 'idioma' => 'inglés', 'tipo_producto' => 'carta', 'precio' => 20000, 'stock' => 43],
            ['categoria_id' => $cartas->id, 'nombre' => 'Pikachu ex', 'slug' => 'pikachu-ex-surging-sparks', 'set' => 'Surging Sparks', 'rareza' => 'Ultra Rara', 'anio' => 2024, 'idioma' => 'inglés', 'tipo_producto' => 'carta', 'precio' => 26000, 'stock' => 32],

            // ===== CARTAS: OTROS SETS =====
            ['categoria_id' => $cartas->id, 'nombre' => 'Pikachu VMAX', 'slug' => 'pikachu-vmax', 'set' => 'Vivid Voltage', 'rareza' => 'Rara', 'anio' => 2020, 'idioma' => 'inglés', 'tipo_producto' => 'carta', 'precio' => 4500, 'stock' => 9],
            ['categoria_id' => $cartas->id, 'nombre' => 'Gengar VMAX', 'slug' => 'gengar-vmax', 'set' => 'Fusion Strike', 'rareza' => 'Secreto', 'anio' => 2021, 'idioma' => 'inglés', 'tipo_producto' => 'carta', 'precio' => 405000, 'stock' => 17],
            ['categoria_id' => $cartas->id, 'nombre' => 'M. Gyarados EX', 'slug' => 'm-gyarados-ex', 'set' => 'BREAKpoint', 'rareza' => 'Ultra Rara', 'anio' => 2016, 'idioma' => 'inglés', 'tipo_producto' => 'carta', 'precio' => 40000, 'stock' => 15],

            // ===== ACCESORIOS (sin set) =====
            ['categoria_id' => $accesorios->id, 'nombre' => 'Funda Protectora Estándar', 'slug' => 'funda-protectora-estandar', 'set' => null, 'rareza' => null, 'anio' => 2025, 'idioma' => 'español', 'tipo_producto' => 'accesorio', 'precio' => 3200, 'stock' => 60],
            ['categoria_id' => $accesorios->id, 'nombre' => 'Carpeta Coleccionista 9 Bolsillos', 'slug' => 'carpeta-coleccionista-9-bolsillos', 'set' => null, 'rareza' => null, 'anio' => 2025, 'idioma' => 'español', 'tipo_producto' => 'accesorio', 'precio' => 9500, 'stock' => 25],

            // ===== FIGURAS (sin set) =====
            ['categoria_id' => $figuras->id, 'nombre' => 'Figura Pikachu', 'slug' => 'figura-pikachu', 'set' => null, 'rareza' => null, 'anio' => 2025, 'idioma' => 'español', 'tipo_producto' => 'figura', 'precio' => 11700, 'stock' => 60],
            ['categoria_id' => $figuras->id, 'nombre' => 'Figura Eevee', 'slug' => 'figura-eevee', 'set' => null, 'rareza' => null, 'anio' => 2025, 'idioma' => 'español', 'tipo_producto' => 'figura', 'precio' => 10300, 'stock' => 60],
            ['categoria_id' => $figuras->id, 'nombre' => 'Figura Charmander', 'slug' => 'figura-charmander', 'set' => null, 'rareza' => null, 'anio' => 2025, 'idioma' => 'español', 'tipo_producto' => 'figura', 'precio' => 10900, 'stock' => 60],
            ['categoria_id' => $figuras->id, 'nombre' => 'Figura Gengar', 'slug' => 'figura-gengar', 'set' => null, 'rareza' => null, 'anio' => 2025, 'idioma' => 'español', 'tipo_producto' => 'figura', 'precio' => 12500, 'stock' => 60],
            ['categoria_id' => $figuras->id, 'nombre' => 'Figura Growlithe', 'slug' => 'figura-growlithe', 'set' => null, 'rareza' => null, 'anio' => 2025, 'idioma' => 'español', 'tipo_producto' => 'figura', 'precio' => 10500, 'stock' => 60],
            ['categoria_id' => $figuras->id, 'nombre' => 'Figura Mew', 'slug' => 'figura-mew', 'set' => null, 'rareza' => null, 'anio' => 2025, 'idioma' => 'español', 'tipo_producto' => 'figura', 'precio' => 13200, 'stock' => 60],
            ['categoria_id' => $figuras->id, 'nombre' => 'Figura Squirtle', 'slug' => 'figura-squirtle', 'set' => null, 'rareza' => null, 'anio' => 2025, 'idioma' => 'español', 'tipo_producto' => 'figura', 'precio' => 10900, 'stock' => 60],

            // ===== CARTAS GRADUADAS (PSA) =====
            ['categoria_id' => $graduadas->id,'nombre' => 'Charizard Base Set PSA 8','slug' => 'charizard','set' => 'Base Set','rareza' => 'PSA 8','anio' => 1999,'idioma' => 'español','tipo_producto' => 'carta','precio' => 380000,'stock' => 21],
            ['categoria_id' => $graduadas->id,'nombre' => 'Pikachu Van Gogh Edición Especial PSA 10','slug' => 'psa10-pikachu-edicion-vangogh','set' => 'Promos','rareza' => 'PSA 10','anio' => 2023,'idioma' => 'inglés','tipo_producto' => 'carta','precio' => 185000,'stock' => 13],
            ['categoria_id' => $graduadas->id,'nombre' => 'Charizard Shiny PSA 10','slug' => 'psa10-charizard-shiny','set' => 'Shiny Star V','rareza' => 'PSA 10','anio' => 2020,'idioma' => 'japonés','tipo_producto' => 'carta','precio' => 130000,'stock' => 17],
            ['categoria_id' => $graduadas->id,'nombre' => 'Venusaur & Snivy GX PSA 10','slug' => 'psa10-venusaur-snivy-gx','set' => 'Unified Minds','rareza' => 'PSA 10','anio' => 2019,'idioma' => 'inglés','tipo_producto' => 'carta','precio' => 98000,'stock' => 29],
            ['categoria_id' => $graduadas->id,'nombre' => 'Salamence EX PSA 10','slug' => 'psa10-salamence-ex','set' => 'Mega Evolution','rareza' => 'PSA 10','anio' => 2025,'idioma' => 'inglés','tipo_producto' => 'carta','precio' => 116000,'stock' => 23],
            ['categoria_id' => $graduadas->id,'nombre' => 'Mewtwo & Mew GX PSA 10','slug' => 'psa10-mewtwo-mew-gx','set' => 'Miracle Twin','rareza' => 'PSA 10','anio' => 2019,'idioma' => 'japonés','tipo_producto' => 'carta','precio' => 67000,'stock' => 15],
        ];

        foreach ($productos as $producto) {
            $producto['descripcion'] = $producto['descripcion'] ?? ($producto['set']
                ? "Producto oficial del set {$producto['set']}."
                : 'Producto para exhibición de tu colección.');

            Producto::create($producto);
        }
    }
}
