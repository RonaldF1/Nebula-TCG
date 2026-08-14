<?php

namespace Database\Factories;

use App\Models\Categoria;
use App\Models\Producto;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Producto>
 */
class ProductoFactory extends Factory
{
    protected $model = Producto::class;

    public function definition(): array
    {
        $nombre = fake()->unique()->words(3, true);

        return [
            'categoria_id' => Categoria::factory(),
            'nombre' => ucfirst($nombre),
            'slug' => Str::slug($nombre).'-'.fake()->unique()->numberBetween(1000, 9999),
            'descripcion' => fake()->sentence(),
            'precio' => fake()->randomFloat(2, 500, 50000),
            'stock' => fake()->numberBetween(5, 50),
            'imagen' => null,
            'set' => null,
            'rareza' => null,
            'anio' => null,
            'idioma' => 'español',
            'tipo_producto' => 'carta',
        ];
    }

    public function sinStock(): static
    {
        return $this->state(fn (array $attributes) => [
            'stock' => 0,
        ]);
    }
}
