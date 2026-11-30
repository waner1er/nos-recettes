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
        ->set('form.ingredients', "250 g de farine\n\n4 œufs\n")
        ->set('form.steps', "Verse la farine\nAjoute les œufs")
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('recipes.show', 'crepes-au-chocolat'));

    $recipe = Recipe::sole();

    expect($recipe)
        ->title->toBe('Crêpes au chocolat')
        ->slug->toBe('crepes-au-chocolat')
        ->duration_minutes->toBe(75)
        ->servings->toBe(6)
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
        ->assertSee('Il manque le nom de la recette.')
        ->assertSee('Il manque 6 choses sur la fiche')
        ->assertSeeHtml('href="#moment"')
        ->assertDispatched('recipe-form-invalid');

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

test('a recipe that looks like one already in the box is flagged, then can still be filed', function () {
    $category = Category::factory()->create();
    $existing = Recipe::factory()->for($category)->create(['title' => 'Cookies aux pépites de chocolat et fleur de sel']);
    Recipe::factory()->for($category)->create(['title' => 'Pâtes à la sicilienne']);

    Livewire::actingAs(User::factory()->create())
        ->test(Create::class)
        ->set('form.title', 'Cookies moelleux aux pépites de chocolat')
        ->assertSee('Attention, cette recette semble déjà exister')
        ->assertSeeHtml('<dialog')
        ->assertSee($existing->title)
        ->assertSee(route('recipes.show', $existing))
        ->assertDontSee('Pâtes à la sicilienne')
        ->set('form.categoryId', $category->id)
        ->set('form.duration', '20 min')
        ->set('form.ingredients', '250 g de farine')
        ->set('form.steps', 'Mélange tout')
        ->call('save')
        ->assertHasNoErrors();

    expect(Recipe::count())->toBe(3);
});

test('a recipe with a new name raises no alert', function () {
    Recipe::factory()->create(['title' => 'Cookies aux pépites de chocolat']);

    Livewire::actingAs(User::factory()->create())
        ->test(Create::class)
        ->set('form.title', 'Lasagnes aux épinards')
        ->assertDontSee('Attention, cette recette semble déjà exister');
});
