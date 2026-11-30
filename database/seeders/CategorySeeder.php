<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Catégories de la maquette, dans l'ordre des onglets du sommaire.
     */
    public function run(): void
    {
        collect(['Petit-déj', 'Plats', 'Desserts', 'Goûters', 'Bases'])
            ->each(fn (string $name, int $position) => Category::firstOrCreate(
                ['name' => $name],
                ['sort_order' => $position],
            ));
    }
}
