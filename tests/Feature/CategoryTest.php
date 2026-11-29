<?php

use App\Models\Category;

test('a slug is generated from the name', function () {
    $category = Category::factory()->create(['name' => 'Apéritifs dînatoires']);

    expect($category->slug)->toBe('aperitifs-dinatoires');
});

test('categories are ordered by position then by name', function () {
    Category::factory()->create(['name' => 'Desserts', 'sort_order' => 2]);
    Category::factory()->create(['name' => 'Plats', 'sort_order' => 1]);
    Category::factory()->create(['name' => 'Entrées', 'sort_order' => 1]);

    expect(Category::ordered()->pluck('name')->all())->toBe(['Entrées', 'Plats', 'Desserts']);
});
