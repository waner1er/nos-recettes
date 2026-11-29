<?php

use App\Models\Category;
use App\Models\Recipe;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Storage;

test('a slug is generated from the title when none is given', function () {
    $recipe = Recipe::factory()->create(['title' => 'Crème brûlée à la vanille']);

    expect($recipe->slug)->toBe('creme-brulee-a-la-vanille');
});

test('a numeric suffix is added when the generated slug is already taken', function () {
    Recipe::factory()->create(['title' => 'Tarte aux pommes']);

    $duplicate = Recipe::factory()->create(['title' => 'Tarte aux pommes']);

    expect($duplicate->slug)->toBe('tarte-aux-pommes-2');
});

test('an explicit slug is kept', function () {
    $recipe = Recipe::factory()->create(['title' => 'Tarte aux pommes', 'slug' => 'tarte-de-mamie']);

    expect($recipe->slug)->toBe('tarte-de-mamie');
});

test('clearing the slug of an existing recipe regenerates it without colliding with itself', function () {
    $recipe = Recipe::factory()->create(['title' => 'Quiche lorraine']);

    $recipe->update(['slug' => '']);

    expect($recipe->fresh()->slug)->toBe('quiche-lorraine');
});

test('only recipes whose publication date has passed are published', function () {
    $published = Recipe::factory()->create(['published_at' => now()->subDay()]);
    $draft = Recipe::factory()->draft()->create();
    $scheduled = Recipe::factory()->scheduled()->create();

    expect(Recipe::published()->pluck('id')->all())->toBe([$published->id])
        ->and($published->isPublished())->toBeTrue()
        ->and($draft->isPublished())->toBeFalse()
        ->and($scheduled->isPublished())->toBeFalse();
});

test('the favorite scope only returns favorite recipes', function () {
    $favorite = Recipe::factory()->favorite()->create();
    Recipe::factory()->create();

    expect(Recipe::favorite()->pluck('id')->all())->toBe([$favorite->id]);
});

test('the card number follows the order in which published recipes were added', function () {
    $first = Recipe::factory()->create();
    Recipe::factory()->draft()->create();
    $second = Recipe::factory()->create();

    expect($first->sequenceNumber())->toBe('01')
        ->and($second->sequenceNumber())->toBe('02');
});

test('durations are shown the French way', function () {
    $recipe = Recipe::factory()->make(['duration_minutes' => 30, 'rest_minutes' => 60]);

    expect($recipe->duration_label)->toBe('30 min')
        ->and($recipe->rest_label)->toBe('1 h');
});

test('the image url points to the public disk and is null without an image', function () {
    Storage::fake('public');

    $withImage = Recipe::factory()->make(['image_path' => 'recipes/tarte.jpg']);
    $withoutImage = Recipe::factory()->make(['image_path' => null]);

    expect($withImage->image_url)->toBe(Storage::disk('public')->url('recipes/tarte.jpg'))
        ->and($withoutImage->image_url)->toBeNull();
});

test('a category that still has recipes cannot be deleted', function () {
    $category = Category::factory()->create();
    Recipe::factory()->for($category)->create();

    expect(fn () => $category->delete())->toThrow(QueryException::class);
});

test('deleting a recipe removes its ingredients and steps', function () {
    $recipe = Recipe::factory()->hasIngredients(2)->hasSteps(2)->create();

    $recipe->delete();

    $this->assertDatabaseEmpty('ingredients');
    $this->assertDatabaseEmpty('steps');
});
