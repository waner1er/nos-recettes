<?php

use App\Livewire\Recipes\Create;
use App\Models\Category;
use App\Models\Recipe;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

test('guests are sent to the login page', function () {
    $this->get(route('recipes.create'))->assertRedirect(route('login'));
});

test('a family member can file a new recipe', function () {
    $category = Category::factory()->create(['name' => 'Goûters']);

    Livewire::actingAs(User::factory()->create())
        ->test(Create::class)
        ->set('form.title', 'Crêpes au chocolat')
        ->set('form.categoryId', $category->id)
        ->set('form.difficulty', 'medium')
        ->set('form.duration', '1 h 15')
        ->set('form.servings', 6)
        ->set('form.foundBy', 'Léa')
        ->set('form.source', 'le carnet de Mamie')
        ->set('form.ingredients', "250 g de farine\n\n4 œufs\n")
        ->set('form.steps', "Verse la farine\nAjoute les œufs")
        ->call('save')
        ->assertHasNoErrors()
        ->assertSee('Rangée !')
        ->assertSet('form.title', '');

    $recipe = Recipe::sole();

    expect($recipe)
        ->title->toBe('Crêpes au chocolat')
        ->slug->toBe('crepes-au-chocolat')
        ->duration_minutes->toBe(75)
        ->servings->toBe(6)
        ->found_by->toBe('Léa')
        ->and($recipe->isPublished())->toBeTrue()
        ->and($recipe->ingredients->map->only(['position', 'quantity', 'unit', 'name'])->all())->toBe([
            ['position' => 1, 'quantity' => 250.0, 'unit' => 'g', 'name' => 'de farine'],
            ['position' => 2, 'quantity' => 4.0, 'unit' => null, 'name' => 'œufs'],
        ])
        ->and($recipe->steps->pluck('text')->all())->toBe(['Verse la farine', 'Ajoute les œufs']);
});

test('the photo is stored on the public disk', function () {
    $disk = Storage::fake('public');

    Livewire::actingAs(User::factory()->create())
        ->test(Create::class)
        ->set('form.title', 'Gâteau au yaourt')
        ->set('form.categoryId', Category::factory()->create()->id)
        ->set('form.duration', '45 min')
        ->set('form.ingredients', '3 œufs')
        ->set('form.steps', 'Mélange tout')
        ->set('form.photo', UploadedFile::fake()->image('gateau.jpg'))
        ->call('save')
        ->assertHasNoErrors();

    $disk->assertExists(Recipe::sole()->image_path);
});

test('missing fields are reported under each field', function () {
    Livewire::actingAs(User::factory()->create())
        ->test(Create::class)
        ->set('form.servings', null)
        ->call('save')
        ->assertHasErrors([
            'form.title' => 'required',
            'form.categoryId' => 'required',
            'form.duration' => 'required',
            'form.servings' => 'required',
            'form.ingredients' => 'required',
            'form.steps' => 'required',
        ])
        ->assertSee('Il manque le nom de la recette.');

    $this->assertDatabaseEmpty('recipes');
});

test('invalid values are refused', function (string $field, mixed $value) {
    Livewire::actingAs(User::factory()->create())
        ->test(Create::class)
        ->set("form.{$field}", $value)
        ->call('save')
        ->assertHasErrors("form.{$field}");
})->with([
    'unreadable duration' => ['duration', 'un moment'],
    'unknown category' => ['categoryId', 999],
    'unknown difficulty' => ['difficulty', 'extreme'],
    'too many servings' => ['servings', 21],
    'not a photo' => fn () => ['photo', UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf')],
]);
