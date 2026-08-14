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
        $accesorios = Categoria::where('slug', 'accesorios')->first();

        // Limpiamos la tabla antes de re-sembrar, para evitar duplicados
        // de corridas anteriores del seeder (con slugs viejos aleatorios).
        Producto::query()->delete();

        $productos = [
            // ===== SOBRES =====
            ['categoria_id' => $sobres->id, 'nombre' => 'Sobre Base Set', 'slug' => 'sobre-base-set', 'set' => 'Base Set', 'rareza' => null, 'anio' => 1999, 'idioma' => 'inglés', 'tipo_producto' => 'sobre', 'precio' => 4800, 'stock' => 25],
            ['categoria_id' => $sobres->id, 'nombre' => 'Sobre Pokémon 151', 'slug' => 'sobre-pokemon-151', 'set' => 'Pokémon 151', 'rareza' => null, 'anio' => 2023, 'idioma' => 'inglés', 'tipo_producto' => 'sobre', 'precio' => 5500, 'stock' => 55],
            ['categoria_id' => $sobres->id, 'nombre' => 'Sobre Prismatic Evolutions', 'slug' => 'sobre-prismatic-evolutions', 'set' => 'Prismatic Evolutions', 'rareza' => null, 'anio' => 2025, 'idioma' => 'inglés', 'tipo_producto' => 'sobre', 'precio' => 6500, 'stock' => 40],
            ['categoria_id' => $sobres->id, 'nombre' => 'Sobre Surging Sparks', 'slug' => 'sobre-surging-sparks', 'set' => 'Surging Sparks', 'rareza' => null, 'anio' => 2024, 'idioma' => 'inglés', 'tipo_producto' => 'sobre', 'precio' => 5800, 'stock' => 38],
            ['categoria_id' => $sobres->id, 'nombre' => 'Sobre Mega Evolution', 'slug' => 'sobre-mega-evolution', 'set' => 'Mega Evolution', 'rareza' => null, 'anio' => 2026, 'idioma' => 'inglés', 'tipo_producto' => 'sobre', 'precio' => 6200, 'stock' => 30],

            // ===== CAJAS =====
            ['categoria_id' => $cajas->id, 'nombre' => 'Caja Base Set', 'slug' => 'caja-base-set', 'set' => 'Base Set', 'rareza' => null, 'anio' => 1999, 'idioma' => 'inglés', 'tipo_producto' => 'caja', 'precio' => 120000, 'stock' => 6],
            ['categoria_id' => $cajas->id, 'nombre' => 'Caja Pokémon 151', 'slug' => 'caja-pokemon-151', 'set' => 'Pokémon 151', 'rareza' => null, 'anio' => 2023, 'idioma' => 'inglés', 'tipo_producto' => 'caja', 'precio' => 145000, 'stock' => 8],
            ['categoria_id' => $cajas->id, 'nombre' => 'Caja Prismatic Evolutions', 'slug' => 'caja-prismatic-evolutions', 'set' => 'Prismatic Evolutions', 'rareza' => null, 'anio' => 2025, 'idioma' => 'inglés', 'tipo_producto' => 'caja', 'precio' => 165000, 'stock' => 5],
            ['categoria_id' => $cajas->id, 'nombre' => 'Caja Surging Sparks', 'slug' => 'caja-surging-sparks', 'set' => 'Surging Sparks', 'rareza' => null, 'anio' => 2024, 'idioma' => 'inglés', 'tipo_producto' => 'caja', 'precio' => 150000, 'stock' => 6],
            ['categoria_id' => $cajas->id, 'nombre' => 'Caja Mega Evolution', 'slug' => 'caja-mega-evolution', 'set' => 'Mega Evolution', 'rareza' => null, 'anio' => 2026, 'idioma' => 'inglés', 'tipo_producto' => 'caja', 'precio' => 170000, 'stock' => 5],

            // ===== CARTAS: BASE SET =====
            ['categoria_id' => $cartas->id, 'nombre' => 'Alakazam', 'slug' => 'alakazam-base-set', 'set' => 'Base Set', 'rareza' => 'Rara', 'anio' => 1999, 'idioma' => 'inglés', 'tipo_producto' => 'carta', 'precio' => 8000, 'stock' => 5],
            ['categoria_id' => $cartas->id, 'nombre' => 'Blastoise', 'slug' => 'blastoise-base-set', 'set' => 'Base Set', 'rareza' => 'Rara', 'anio' => 1999, 'idioma' => 'inglés', 'tipo_producto' => 'carta', 'precio' => 9500, 'stock' => 4],
            ['categoria_id' => $cartas->id, 'nombre' => 'Charizard', 'slug' => 'charizard-base-set', 'set' => 'Base Set', 'rareza' => 'Ultra Rara', 'anio' => 1999, 'idioma' => 'inglés', 'tipo_producto' => 'carta', 'precio' => 45000, 'stock' => 2],
            ['categoria_id' => $cartas->id, 'nombre' => 'Pikachu (Base Set)', 'slug' => 'pikachu-base-set', 'set' => 'Base Set', 'rareza' => 'Común', 'anio' => 1999, 'idioma' => 'inglés', 'tipo_producto' => 'carta', 'precio' => 1500, 'stock' => 15],
            ['categoria_id' => $cartas->id, 'nombre' => 'Charizard PSA 8', 'slug' => 'psa8-charizard-base-set', 'set' => 'Base Set', 'rareza' => 'Secreto', 'anio' => 1999, 'idioma' => 'inglés', 'tipo_producto' => 'carta', 'precio' => 380000, 'stock' => 1],

            // ===== CARTAS: MEGA EVOLUTION =====
            ['categoria_id' => $cartas->id, 'nombre' => 'Lillie ex', 'slug' => 'lillie-ex-mega-evolution', 'set' => 'Mega Evolution', 'rareza' => 'Ultra Rara', 'anio' => 2026, 'idioma' => 'inglés', 'tipo_producto' => 'carta', 'precio' => 22000, 'stock' => 4],
            ['categoria_id' => $cartas->id, 'nombre' => 'Mega Charizard Y ex', 'slug' => 'mega-charizard-y-ex-mega-evolution', 'set' => 'Mega Evolution', 'rareza' => 'Ultra Rara', 'anio' => 2026, 'idioma' => 'inglés', 'tipo_producto' => 'carta', 'precio' => 38000, 'stock' => 3],
            ['categoria_id' => $cartas->id, 'nombre' => 'Mega Gengar ex', 'slug' => 'mega-gengar-ex-mega-evolution', 'set' => 'Mega Evolution', 'rareza' => 'Ultra Rara', 'anio' => 2026, 'idioma' => 'inglés', 'tipo_producto' => 'carta', 'precio' => 34000, 'stock' => 3],
            ['categoria_id' => $cartas->id, 'nombre' => 'Mimikyu (Equipo Rocket)', 'slug' => 'mimikyuequiporocket-mega-evolution', 'set' => 'Mega Evolution', 'rareza' => 'Rara', 'anio' => 2026, 'idioma' => 'inglés', 'tipo_producto' => 'carta', 'precio' => 9000, 'stock' => 6],
            ['categoria_id' => $cartas->id, 'nombre' => 'Psyduck', 'slug' => 'psyduck-mega-evolution', 'set' => 'Mega Evolution', 'rareza' => 'Común', 'anio' => 2026, 'idioma' => 'inglés', 'tipo_producto' => 'carta', 'precio' => 1300, 'stock' => 20],
            ['categoria_id' => $cartas->id, 'nombre' => 'Scorbunny', 'slug' => 'scorbunny-mega-evolution', 'set' => 'Mega Evolution', 'rareza' => 'Común', 'anio' => 2026, 'idioma' => 'inglés', 'tipo_producto' => 'carta', 'precio' => 1400, 'stock' => 18],

            // ===== CARTAS: POKÉMON 151 =====
            ['categoria_id' => $cartas->id, 'nombre' => 'Charizard ex', 'slug' => 'charizard-ex', 'set' => 'Pokémon 151', 'rareza' => 'Ultra Rara', 'anio' => 2023, 'idioma' => 'inglés', 'tipo_producto' => 'carta', 'precio' => 32000, 'stock' => 2],
            ['categoria_id' => $cartas->id, 'nombre' => 'Erika', 'slug' => 'erika-pokemon-151', 'set' => 'Pokémon 151', 'rareza' => 'Poco Común', 'anio' => 2023, 'idioma' => 'inglés', 'tipo_producto' => 'carta', 'precio' => 2500, 'stock' => 10],
            ['categoria_id' => $cartas->id, 'nombre' => 'Mew ex', 'slug' => 'mew-ex-pokemon-151', 'set' => 'Pokémon 151', 'rareza' => 'Ultra Rara', 'anio' => 2023, 'idioma' => 'inglés', 'tipo_producto' => 'carta', 'precio' => 29000, 'stock' => 3],
            ['categoria_id' => $cartas->id, 'nombre' => 'Pikachu (Pokémon 151)', 'slug' => 'pikachu-pokemon-151', 'set' => 'Pokémon 151', 'rareza' => 'Común', 'anio' => 2023, 'idioma' => 'inglés', 'tipo_producto' => 'carta', 'precio' => 1600, 'stock' => 15],
            ['categoria_id' => $cartas->id, 'nombre' => 'Squirtle', 'slug' => 'squirtle-pokemon-151', 'set' => 'Pokémon 151', 'rareza' => 'Común', 'anio' => 2023, 'idioma' => 'inglés', 'tipo_producto' => 'carta', 'precio' => 1500, 'stock' => 15],

            // ===== CARTAS: PRISMATIC EVOLUTIONS =====
            ['categoria_id' => $cartas->id, 'nombre' => 'Erin (Entrenadora)', 'slug' => 'erin-trainer-prismatic-evolutions', 'set' => 'Prismatic Evolutions', 'rareza' => 'Poco Común', 'anio' => 2025, 'idioma' => 'inglés', 'tipo_producto' => 'carta', 'precio' => 2200, 'stock' => 10],
            ['categoria_id' => $cartas->id, 'nombre' => 'Leafeon ex', 'slug' => 'leafeon-ex-prismatic-evolutions', 'set' => 'Prismatic Evolutions', 'rareza' => 'Ultra Rara', 'anio' => 2025, 'idioma' => 'inglés', 'tipo_producto' => 'carta', 'precio' => 24000, 'stock' => 4],
            ['categoria_id' => $cartas->id, 'nombre' => 'Slowpoke', 'slug' => 'slowpoke-prismatic-evolutions', 'set' => 'Prismatic Evolutions', 'rareza' => 'Común', 'anio' => 2025, 'idioma' => 'inglés', 'tipo_producto' => 'carta', 'precio' => 1300, 'stock' => 18],
            ['categoria_id' => $cartas->id, 'nombre' => 'Umbreon ex', 'slug' => 'umbreon-ex-prismatic-evolutions', 'set' => 'Prismatic Evolutions', 'rareza' => 'Ultra Rara', 'anio' => 2025, 'idioma' => 'inglés', 'tipo_producto' => 'carta', 'precio' => 26000, 'stock' => 3],
            ['categoria_id' => $cartas->id, 'nombre' => 'Sylveon ex', 'slug' => 'sylveon-ex-prismatic-evolutions', 'set' => 'Prismatic Evolutions', 'rareza' => 'Ultra Rara', 'anio' => 2025, 'idioma' => 'inglés', 'tipo_producto' => 'carta', 'precio' => 27000, 'stock' => 3],
            ['categoria_id' => $cartas->id, 'nombre' => 'Espeon ex', 'slug' => 'espeon-ex-prismatic-evolutions', 'set' => 'Prismatic Evolutions', 'rareza' => 'Ultra Rara', 'anio' => 2025, 'idioma' => 'inglés', 'tipo_producto' => 'carta', 'precio' => 25000, 'stock' => 3],
            ['categoria_id' => $cartas->id, 'nombre' => 'Jolteon ex', 'slug' => 'jolteon-ex-prismatic-evolutions', 'set' => 'Prismatic Evolutions', 'rareza' => 'Ultra Rara', 'anio' => 2025, 'idioma' => 'inglés', 'tipo_producto' => 'carta', 'precio' => 24500, 'stock' => 3],
            ['categoria_id' => $cartas->id, 'nombre' => 'Glaceon ex', 'slug' => 'glaceon-ex-prismatic-evolutions', 'set' => 'Prismatic Evolutions', 'rareza' => 'Ultra Rara', 'anio' => 2025, 'idioma' => 'inglés', 'tipo_producto' => 'carta', 'precio' => 23500, 'stock' => 3],
            ['categoria_id' => $cartas->id, 'nombre' => 'Vaporeon ex', 'slug' => 'vaporeon-ex-prismatic-evolutions', 'set' => 'Prismatic Evolutions', 'rareza' => 'Ultra Rara', 'anio' => 2025, 'idioma' => 'inglés', 'tipo_producto' => 'carta', 'precio' => 25500, 'stock' => 3],
            ['categoria_id' => $cartas->id, 'nombre' => 'Flareon ex', 'slug' => 'flareon-ex-prismatic-evolutions', 'set' => 'Prismatic Evolutions', 'rareza' => 'Ultra Rara', 'anio' => 2025, 'idioma' => 'inglés', 'tipo_producto' => 'carta', 'precio' => 24800, 'stock' => 3],

            // ===== CARTAS: SURGING SPARKS =====
            ['categoria_id' => $cartas->id, 'nombre' => 'Eevee', 'slug' => 'eevee-surging-sparks', 'set' => 'Surging Sparks', 'rareza' => 'Común', 'anio' => 2024, 'idioma' => 'inglés', 'tipo_producto' => 'carta', 'precio' => 1300, 'stock' => 15],
            ['categoria_id' => $cartas->id, 'nombre' => 'Dugtrio de Alola', 'slug' => 'dugtriodealola-surging-sparks', 'set' => 'Surging Sparks', 'rareza' => 'Poco Común', 'anio' => 2024, 'idioma' => 'inglés', 'tipo_producto' => 'carta', 'precio' => 3200, 'stock' => 8],
            ['categoria_id' => $cartas->id, 'nombre' => 'Latias ex', 'slug' => 'latias-ex-surging-sparks', 'set' => 'Surging Sparks', 'rareza' => 'Ultra Rara', 'anio' => 2024, 'idioma' => 'inglés', 'tipo_producto' => 'carta', 'precio' => 21000, 'stock' => 4],
            ['categoria_id' => $cartas->id, 'nombre' => 'Milotic ex', 'slug' => 'milotic-ex-surging-sparks', 'set' => 'Surging Sparks', 'rareza' => 'Ultra Rara', 'anio' => 2024, 'idioma' => 'inglés', 'tipo_producto' => 'carta', 'precio' => 20000, 'stock' => 4],
            ['categoria_id' => $cartas->id, 'nombre' => 'Pikachu ex', 'slug' => 'pikachu-ex-surging-sparks', 'set' => 'Surging Sparks', 'rareza' => 'Ultra Rara', 'anio' => 2024, 'idioma' => 'inglés', 'tipo_producto' => 'carta', 'precio' => 26000, 'stock' => 3],

            // ===== CARTAS: OTROS SETS =====
            ['categoria_id' => $cartas->id, 'nombre' => 'Pikachu VMAX', 'slug' => 'pikachu-vmax', 'set' => 'Vivid Voltage', 'rareza' => 'Rara', 'anio' => 2020, 'idioma' => 'inglés', 'tipo_producto' => 'carta', 'precio' => 4500, 'stock' => 6],
            ['categoria_id' => $cartas->id, 'nombre' => 'Gengar VMAX', 'slug' => 'gengar-vmax', 'set' => 'Fusion Strike', 'rareza' => 'Secreto', 'anio' => 2021, 'idioma' => 'inglés', 'tipo_producto' => 'carta', 'precio' => 405000, 'stock' => 1],
            ['categoria_id' => $cartas->id, 'nombre' => 'M. Gyarados EX', 'slug' => 'm-gyarados-ex', 'set' => 'BREAKpoint', 'rareza' => 'Ultra Rara', 'anio' => 2016, 'idioma' => 'inglés', 'tipo_producto' => 'carta', 'precio' => 40000, 'stock' => 2],

            // ===== ACCESORIOS (sin set) =====
            ['categoria_id' => $accesorios->id, 'nombre' => 'Funda Protectora Estándar', 'slug' => 'funda-protectora-estandar', 'set' => null, 'rareza' => null, 'anio' => 2025, 'idioma' => 'español', 'tipo_producto' => 'accesorio', 'precio' => 3200, 'stock' => 60],
            ['categoria_id' => $accesorios->id, 'nombre' => 'Carpeta Coleccionista 9 Bolsillos', 'slug' => 'carpeta-coleccionista-9-bolsillos', 'set' => null, 'rareza' => null, 'anio' => 2025, 'idioma' => 'español', 'tipo_producto' => 'accesorio', 'precio' => 9500, 'stock' => 25],
        ];

        foreach ($productos as $producto) {
            $producto['descripcion'] = $producto['descripcion'] ?? ($producto['set']
                ? "Producto oficial del set {$producto['set']}."
                : 'Accesorio para el cuidado y organización de tu colección.');

            Producto::create($producto);
        }
    }
}
