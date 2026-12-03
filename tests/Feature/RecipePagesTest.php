<?php

use App\Models\Category;
use App\Models\Ingredient;
use App\Models\Recipe;
use App\Models\Step;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

test('the summary lists published recipes only, in the order they were added', function () {
    Recipe::factory()->create(['title' => 'Les crêpes']);
    Recipe::factory()->draft()->create(['title' => 'Brouillon secret']);
    Recipe::factory()->scheduled()->create(['title' => 'Recette de demain']);
    Recipe::factory()->create(['title' => 'Quiche lorraine']);

    $this->get(route('home'))
        ->assertOk()
        ->assertSeeInOrder(['01', 'Les crêpes', '02', 'Quiche lorraine'])
        ->assertDontSee('Brouillon secret')
        ->assertDontSee('Recette de demain');
});

test('each summary row carries an accent-free search key and its category for the client-side filter', function () {
    $category = Category::factory()->create(['name' => 'Goûters']);
    Recipe::factory()->for($category)->create(['title' => 'Les Crêpes']);

    $this->get(route('home'))
        ->assertSee('data-search="les crepes"', escape: false)
        ->assertSee('data-category="'.$category->slug.'"', escape: false);
});

test('the category tabs show how many published recipes they hold', function () {
    $desserts = Category::factory()->create(['name' => 'Desserts', 'sort_order' => 1]);
    $plats = Category::factory()->create(['name' => 'Plats', 'sort_order' => 2]);
    Recipe::factory()->for($desserts)->count(2)->create();
    Recipe::factory()->for($plats)->draft()->create();

    $this->get(route('home'))
        ->assertViewHas('tabs', fn ($tabs) => $tabs->pluck('count', 'label')->all() === ['Tout' => 2, 'Desserts' => 2, 'Plats' => 0]);
});

test('a published recipe card shows its ingredients with their rounding rule and its steps', function () {
    $recipe = Recipe::factory()->create(['title' => 'Les crêpes']);
    $recipe->ingredients()->create(['position' => 1, 'quantity' => 250, 'unit' => 'g', 'name' => 'de farine']);
    $recipe->ingredients()->create(['position' => 2, 'quantity' => 1, 'unit' => 'pincée', 'name' => 'de sel']);
    $recipe->steps()->create(['position' => 1, 'text' => 'Fais cuire les crêpes.', 'needs_adult' => true]);

    $this->get(route('recipes.show', $recipe))
        ->assertOk()
        ->assertSee('data-quantity="250" data-step="5" data-unit="g"', escape: false)
        ->assertSee('1 pincée')
        ->assertSee('Fais cuire les crêpes.')
        ->assertSee('Avec un adulte');
});

test('an unpublished recipe card is not found', function (string $state) {
    $recipe = Recipe::factory()->{$state}()->create();

    $this->get(route('recipes.show', $recipe))->assertNotFound();
})->with(['draft', 'scheduled']);

test('only signed-in family members see the rating buttons', function () {
    $recipe = Recipe::factory()->create();

    $this->get(route('recipes.show', $recipe))->assertDontSee(route('recipes.rate', $recipe));

    $this->actingAs(User::factory()->create())
        ->get(route('recipes.show', $recipe))
        ->assertSee(route('recipes.rate', $recipe));
});

test('a family member can rate a recipe', function () {
    $recipe = Recipe::factory()->create(['rating' => 0]);

    $this->actingAs(User::factory()->create())
        ->post(route('recipes.rate', $recipe), ['rating' => 4])
        ->assertRedirect(route('recipes.show', $recipe).'#note');

    expect($recipe->fresh()->rating)->toBe(4);
});

test('a guest cannot rate a recipe', function () {
    $recipe = Recipe::factory()->create(['rating' => 2]);

    $this->post(route('recipes.rate', $recipe), ['rating' => 5])->assertRedirect(route('login'));

    expect($recipe->fresh()->rating)->toBe(2);
});

test('a rating outside 1 to 5 is refused', function (mixed $rating) {
    $recipe = Recipe::factory()->create(['rating' => 2]);

    $this->actingAs(User::factory()->create())
        ->post(route('recipes.rate', $recipe), ['rating' => $rating])
        ->assertSessionHasErrors('rating');

    expect($recipe->fresh()->rating)->toBe(2);
})->with(['zero' => 0, 'six' => 6, 'not a number' => 'beaucoup']);

test('only signed-in family members see the delete button on the summary', function () {
    $recipe = Recipe::factory()->create();

    $this->get(route('home'))->assertDontSee('data-delete-recipe', escape: false);

    $this->actingAs(User::factory()->create())
        ->get(route('home'))
        ->assertSee('data-delete-recipe', escape: false)
        ->assertSee('data-action="'.route('recipes.destroy', $recipe).'"', escape: false);
});

test('a family member can delete a recipe with its ingredients, steps and photo', function () {
    Storage::fake('public');
    Storage::disk('public')->put('recipes/crepes.jpg', 'photo');
    $recipe = Recipe::factory()->create(['title' => 'Les crêpes', 'image_path' => 'recipes/crepes.jpg']);
    $recipe->ingredients()->create(['position' => 1, 'quantity' => 250, 'unit' => 'g', 'name' => 'de farine']);
    $recipe->steps()->create(['position' => 1, 'text' => 'Mélange tout.']);

    $this->actingAs(User::factory()->create())
        ->delete(route('recipes.destroy', $recipe))
        ->assertRedirect(route('home'))
        ->assertSessionHas('status', '« Les crêpes » a été retirée de la boîte.');

    expect(Recipe::find($recipe->id))->toBeNull()
        ->and(Ingredient::where('recipe_id', $recipe->id)->exists())->toBeFalse()
        ->and(Step::where('recipe_id', $recipe->id)->exists())->toBeFalse();
    Storage::disk('public')->assertMissing('recipes/crepes.jpg');
});

test('a guest cannot delete a recipe', function () {
    $recipe = Recipe::factory()->create();

    $this->delete(route('recipes.destroy', $recipe))->assertRedirect(route('login'));

    expect($recipe->fresh())->not->toBeNull();
});

test('the recipe card confirms a recipe that was just filed or updated', function (string $saved, string $expected) {
    $recipe = Recipe::factory()->create();

    $this->get(route('recipes.show', $recipe))->assertDontSee($expected);

    $this->withSession(['recipe-saved' => $saved])
        ->get(route('recipes.show', $recipe))
        ->assertSee($expected);
})->with([
    'filed' => ['created', 'Rangée !'],
    'updated' => ['updated', 'Corrigée !'],
]);

test('a step image is shown on its step only, with no empty frame for the others', function () {
    Storage::fake('public');
    $recipe = Recipe::factory()->create();
    $recipe->steps()->createMany([
        ['position' => 1, 'text' => 'Coupe les tomates.'],
        ['position' => 2, 'text' => 'Fais la pâte.', 'image_path' => 'recipes/etapes/pate.jpg'],
    ]);

    $stepsHtml = Str::between($this->get(route('recipes.show', $recipe))->getContent(), 'id="t-etapes"', 'data-all-done');

    expect(substr_count($stepsHtml, '<img'))->toBe(1)
        ->and(Str::after($stepsHtml, 'Fais la pâte.'))->toContain(Storage::disk('public')->url('recipes/etapes/pate.jpg'));
});

test('the summary offers a filter for each theme of the published recipes, with its count', function () {
    $harryPotter = Tag::factory()->create(['name' => 'Harry Potter']);
    $secret = Tag::factory()->create(['name' => 'Secret']);
    Recipe::factory()->count(2)->hasAttached($harryPotter)->create();
    Recipe::factory()->draft()->hasAttached($secret)->create();

    $this->get(route('home'))
        ->assertViewHas('themes', fn ($themes) => $themes->pluck('count', 'label')->all() === ['Harry Potter' => 2])
        ->assertSee('data-theme-filter="harry-potter"', escape: false)
        ->assertSee('data-themes="harry-potter"', escape: false)
        ->assertDontSee('Secret');
});

test('a recipe card links each of its themes to the summary filter', function () {
    $recipe = Recipe::factory()->hasAttached(Tag::factory()->state(['name' => 'Harry Potter']))->create();

    $this->get(route('recipes.show', $recipe))
        ->assertSee('href="'.route('home').'#theme-harry-potter"', escape: false)
        ->assertSee('Harry Potter');
});

test('deleting a recipe also removes its step images and the themes it was alone in', function () {
    Storage::fake('public');
    Storage::disk('public')->put('recipes/etapes/pate.jpg', 'image');
    $sharedTheme = Tag::factory()->create(['name' => 'Noël']);
    Recipe::factory()->hasAttached($sharedTheme)->create();
    $recipe = Recipe::factory()->hasAttached($sharedTheme)->hasAttached(Tag::factory()->state(['name' => 'Harry Potter']))->create();
    $recipe->steps()->create(['position' => 1, 'text' => 'Fais la pâte.', 'image_path' => 'recipes/etapes/pate.jpg']);

    $this->actingAs(User::factory()->create())
        ->delete(route('recipes.destroy', $recipe))
        ->assertRedirect(route('home'));

    Storage::disk('public')->assertMissing('recipes/etapes/pate.jpg');
    expect(Tag::pluck('name')->all())->toBe(['Noël']);
});
