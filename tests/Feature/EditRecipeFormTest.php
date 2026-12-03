<?php

use App\Livewire\Recipes\Edit;
use App\Models\Category;
use App\Models\Recipe;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

function recipeWithContents(array $attributes = []): Recipe
{
    $recipe = Recipe::factory()->create([
        'title' => 'Crêpes',
        'duration_minutes' => 75,
        'published_at' => now()->subDay(),
        ...$attributes,
    ]);
    $recipe->ingredients()->createMany([
        ['position' => 1, 'quantity' => 250, 'unit' => 'g', 'name' => 'de farine'],
        ['position' => 2, 'quantity' => 4, 'unit' => null, 'name' => 'œufs'],
    ]);
    $recipe->steps()->createMany([
        ['position' => 1, 'text' => 'Verse la farine', 'needs_adult' => false],
        ['position' => 2, 'text' => 'Fais cuire à la poêle', 'needs_adult' => true],
    ]);

    return $recipe;
}

test('guests are sent to the login page', function () {
    $this->get(route('recipes.edit', Recipe::factory()->create()))->assertRedirect(route('login'));
});

test('the form is filled with the existing recipe', function () {
    $recipe = recipeWithContents();

    Livewire::actingAs(User::factory()->create())
        ->test(Edit::class, ['recipe' => $recipe])
        ->assertSet('form.title', 'Crêpes')
        ->assertSet('form.categoryId', $recipe->category_id)
        ->assertSet('form.duration', '1 h 15')
        ->assertSet('form.ingredients', "250 g de farine\n4 œufs")
        ->assertSet('form.steps', "Verse la farine\nFais cuire à la poêle");
});

test('a family member can update a recipe', function () {
    $recipe = recipeWithContents();
    $category = Category::factory()->create();

    Livewire::actingAs(User::factory()->create())
        ->test(Edit::class, ['recipe' => $recipe])
        ->set('form.title', 'Crêpes de Mamie')
        ->set('form.categoryId', $category->id)
        ->set('form.duration', '30 min')
        ->set('form.ingredients', "300 g de farine\n4 œufs\n1 pincée de sel")
        ->set('form.steps', "Verse la farine\nFais cuire à la poêle\nRégale-toi")
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('recipes.show', $recipe));

    $recipe->refresh();

    expect($recipe)
        ->title->toBe('Crêpes de Mamie')
        ->slug->toBe('crepes')
        ->category_id->toBe($category->id)
        ->duration_minutes->toBe(30)
        ->and($recipe->ingredients->map->only(['position', 'quantity', 'unit', 'name'])->all())->toBe([
            ['position' => 1, 'quantity' => 300.0, 'unit' => 'g', 'name' => 'de farine'],
            ['position' => 2, 'quantity' => 4.0, 'unit' => null, 'name' => 'œufs'],
            ['position' => 3, 'quantity' => 1.0, 'unit' => 'pincée', 'name' => 'de sel'],
        ])
        ->and($recipe->steps->map->only(['text', 'needs_adult'])->all())->toBe([
            ['text' => 'Verse la farine', 'needs_adult' => false],
            ['text' => 'Fais cuire à la poêle', 'needs_adult' => true],
            ['text' => 'Régale-toi', 'needs_adult' => false],
        ]);
});

test('a new photo replaces the old one', function () {
    $disk = Storage::fake('public');
    $oldPath = UploadedFile::fake()->image('old.jpg')->store('recipes', 'public');
    $recipe = recipeWithContents(['image_path' => $oldPath]);

    Livewire::actingAs(User::factory()->create())
        ->test(Edit::class, ['recipe' => $recipe])
        ->set('form.photo', UploadedFile::fake()->image('new.jpg'))
        ->call('save')
        ->assertHasNoErrors();

    $newPath = $recipe->refresh()->image_path;

    expect($newPath)->not->toBe($oldPath);
    $disk->assertExists($newPath);
    $disk->assertMissing($oldPath);
});

test('the photo can be removed', function () {
    $disk = Storage::fake('public');
    $oldPath = UploadedFile::fake()->image('old.jpg')->store('recipes', 'public');
    $recipe = recipeWithContents(['image_path' => $oldPath]);

    Livewire::actingAs(User::factory()->create())
        ->test(Edit::class, ['recipe' => $recipe])
        ->set('form.removePhoto', true)
        ->call('save')
        ->assertHasNoErrors();

    expect($recipe->refresh()->image_path)->toBeNull();
    $disk->assertMissing($oldPath);
});

test('the photo is kept when nothing is sent', function () {
    $disk = Storage::fake('public');
    $path = UploadedFile::fake()->image('old.jpg')->store('recipes', 'public');
    $recipe = recipeWithContents(['image_path' => $path]);

    Livewire::actingAs(User::factory()->create())
        ->test(Edit::class, ['recipe' => $recipe])
        ->set('form.title', 'Crêpes légères')
        ->call('save')
        ->assertHasNoErrors();

    expect($recipe->refresh()->image_path)->toBe($path);
    $disk->assertExists($path);
});

test('invalid changes are refused', function () {
    $recipe = recipeWithContents();

    Livewire::actingAs(User::factory()->create())
        ->test(Edit::class, ['recipe' => $recipe])
        ->set('form.title', '')
        ->set('form.duration', 'un moment')
        ->call('save')
        ->assertHasErrors(['form.title' => 'required', 'form.duration'])
        ->assertSee('Il manque 2 choses sur la fiche')
        ->assertDispatched('recipe-form-invalid');

    expect($recipe->refresh()->title)->toBe('Crêpes');
});

test('the edit link is shown to family members only', function () {
    $recipe = recipeWithContents();

    $this->get(route('recipes.show', $recipe))->assertDontSee(route('recipes.edit', $recipe));
    $this->actingAs(User::factory()->create())
        ->get(route('recipes.show', $recipe))
        ->assertSee(route('recipes.edit', $recipe));
});

test('a recipe being edited is not flagged as a copy of itself', function () {
    $recipe = recipeWithContents();

    Livewire::actingAs(User::factory()->create())
        ->test(Edit::class, ['recipe' => $recipe])
        ->assertDontSee('Attention, cette recette semble déjà exister');
});

test('renaming a recipe like another one raises the alert', function () {
    $recipe = recipeWithContents();
    Recipe::factory()->create(['title' => 'Gaufres au sucre']);

    Livewire::actingAs(User::factory()->create())
        ->test(Edit::class, ['recipe' => $recipe])
        ->set('form.title', 'Gaufres au sucre glace')
        ->assertSee('Attention, cette recette semble déjà exister');
});

test('step images can be kept, replaced or removed', function () {
    $disk = Storage::fake('public');
    $recipe = recipeWithContents();
    [$removed, $kept, $replaced] = collect(['a.jpg', 'b.jpg', 'c.jpg'])
        ->map(fn (string $name): string => UploadedFile::fake()->image($name)->store('recipes/etapes', 'public'))
        ->all();
    $recipe->steps()->delete();
    $recipe->steps()->createMany([
        ['position' => 1, 'text' => 'Verse la farine', 'image_path' => $removed],
        ['position' => 2, 'text' => 'Ajoute les œufs', 'image_path' => $kept],
        ['position' => 3, 'text' => 'Fais cuire', 'image_path' => $replaced],
    ]);

    Livewire::actingAs(User::factory()->create())
        ->test(Edit::class, ['recipe' => $recipe->refresh()])
        ->assertSet('form.stepImagePaths', [$removed, $kept, $replaced])
        ->set('form.stepImagePaths.0', null)
        ->set('form.stepPhotos.2', UploadedFile::fake()->image('new.jpg'))
        ->call('save')
        ->assertHasNoErrors();

    $imagePaths = $recipe->steps()->pluck('image_path')->all();

    expect($imagePaths[0])->toBeNull()
        ->and($imagePaths[1])->toBe($kept)
        ->and($imagePaths[2])->not->toBeIn([null, $replaced]);
    $disk->assertMissing($removed);
    $disk->assertExists($kept);
    $disk->assertMissing($replaced);
    $disk->assertExists($imagePaths[2]);
});

test('an image that does not belong to the recipe cannot be attached to a step', function () {
    $disk = Storage::fake('public');
    $otherPath = UploadedFile::fake()->image('other.jpg')->store('recipes/etapes', 'public');
    recipeWithContents(['title' => 'Autre recette'])->steps()->first()->update(['image_path' => $otherPath]);
    $recipe = recipeWithContents();

    Livewire::actingAs(User::factory()->create())
        ->test(Edit::class, ['recipe' => $recipe])
        ->set('form.stepImagePaths.0', $otherPath)
        ->call('save')
        ->assertHasNoErrors();

    expect($recipe->steps()->first()->image_path)->toBeNull();
    $disk->assertExists($otherPath);
});

test('themes can be changed, and a theme left without recipes disappears', function () {
    $recipe = recipeWithContents();
    $recipe->tags()->attach(Tag::factory()->create(['name' => 'Noël']));

    Livewire::actingAs(User::factory()->create())
        ->test(Edit::class, ['recipe' => $recipe])
        ->assertSet('form.tags', ['Noël'])
        ->set('form.tags', ['Harry Potter'])
        ->call('save')
        ->assertHasNoErrors();

    expect($recipe->tags()->pluck('name')->all())->toBe(['Harry Potter'])
        ->and(Tag::pluck('name')->all())->toBe(['Harry Potter']);
});
