<?php

use App\Actions\ImportRecipe;
use App\Livewire\Recipes\Create;
use App\Models\Category;
use App\Models\Recipe;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

function importFixture(string $name): string
{
    return file_get_contents(__DIR__.'/../Fixtures/recipe-import/'.$name);
}

beforeEach(function () {
    Storage::fake('public');
});

test('only signed-in family members see the import button on the summary', function () {
    $this->get(route('home'))->assertDontSee('data-import-open', escape: false);

    $this->actingAs(User::factory()->create())
        ->get(route('home'))
        ->assertSee('data-import-open', escape: false)
        ->assertSee(route('recipes.import'));
});

test('a guest cannot import a recipe', function () {
    $this->post(route('recipes.import'), ['text' => 'Crêpes'])->assertRedirect(route('login'));
});

test('a recipe page is imported into a prefilled form, photo included', function () {
    $desserts = Category::factory()->create(['name' => 'Desserts']);
    Http::fake([
        'cuisine.test/crepes' => Http::response(importFixture('jsonld-simple.html')),
        'cuisine.test/images/crepes.jpg' => Http::response('jpeg', 200, ['Content-Type' => 'image/jpeg']),
    ]);
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('recipes.import'), ['url' => 'https://cuisine.test/crepes'])
        ->assertRedirect(route('recipes.create'));

    $component = Livewire::actingAs($user)->test(Create::class)
        ->assertSet('importedFrom', 'https://cuisine.test/crepes')
        ->assertSet('form.title', 'Crêpes faciles & rapides')
        ->assertSet('form.categoryId', $desserts->id)
        ->assertSet('form.duration', '1 h 15')
        ->assertSet('form.servings', 6)
        ->assertSet('form.ingredients', "250 g de farine\n4 œufs\n50 cl de lait\n1 pincée de sel")
        ->assertSee('Recette importée depuis https://cuisine.test/crepes')
        ->assertSee('alt="Photo trouvée avec la recette"', escape: false);

    $imagePath = $component->get('form.importedImagePath');
    expect($imagePath)->toStartWith(ImportRecipe::IMAGE_DIRECTORY.'/');
    Storage::disk('public')->assertExists($imagePath);

    $component->call('save')->assertHasNoErrors();

    expect(Recipe::sole())
        ->title->toBe('Crêpes faciles & rapides')
        ->image_path->toBe($imagePath);
});

test('the import draft is used only once', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('recipes.import'), ['text' => importFixture('recette.txt')]);

    Livewire::actingAs($user)->test(Create::class)->assertSet('form.title', 'Gâteau au yaourt');
    Livewire::actingAs($user)->test(Create::class)->assertSet('form.title', '')->assertSet('importedFrom', null);
});

test('a page without a recipe sends the member back with a message', function () {
    Http::fake(['*' => Http::response('<html><body><h1>Mentions légales</h1><p>Rien à manger ici.</p></body></html>')]);

    $this->actingAs(User::factory()->create())
        ->from(route('home'))
        ->post(route('recipes.import'), ['url' => 'https://cuisine.test/mentions'])
        ->assertRedirect(route('home'))
        ->assertSessionHasErrorsIn('import', 'source');

    expect(session()->has('recipe-import'))->toBeFalse();
});

test('a page that does not open is reported', function () {
    Http::fake(['*' => Http::response('Introuvable', 404)]);

    $this->actingAs(User::factory()->create())
        ->post(route('recipes.import'), ['url' => 'https://cuisine.test/disparue'])
        ->assertSessionHasErrorsIn('import', ['source' => "La page ne s'ouvre pas (erreur 404)."]);
});

test('an import needs a source', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('recipes.import'), [])
        ->assertSessionHasErrorsIn('import', 'url');
});

test('a PDF recipe is read through pdftotext', function () {
    Process::fake(['*pdftotext*' => Process::result(output: importFixture('recette.txt'))]);
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('recipes.import'), ['files' => [UploadedFile::fake()->create('gateau.pdf', 20, 'application/pdf')]])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('recipes.create'));

    Process::assertRan(fn ($process): bool => $process->command[0] === 'pdftotext');
    Livewire::actingAs($user)->test(Create::class)
        ->assertSet('form.title', 'Gâteau au yaourt')
        ->assertSet('form.duration', '45 min')
        ->assertSet('importedFrom', 'gateau.pdf');
});

test('a scanned PDF without text is reported', function () {
    Process::fake(['*pdftotext*' => Process::result(output: "  \n")]);

    $this->actingAs(User::factory()->create())
        ->post(route('recipes.import'), ['files' => [UploadedFile::fake()->create('scan.pdf', 20, 'application/pdf')]])
        ->assertSessionHasErrorsIn('import', 'source');
});

test('a photo of a recipe is read through tesseract in French', function () {
    Process::fake(['*tesseract*' => Process::result(output: importFixture('recette-sans-sections.txt'))]);
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('recipes.import'), ['files' => [UploadedFile::fake()->image('page.jpg')]])
        ->assertRedirect(route('recipes.create'));

    Process::assertRan(fn ($process): bool => $process->command[0] === 'tesseract' && in_array('fra', $process->command, true));
    Livewire::actingAs($user)->test(Create::class)->assertSet('form.title', 'Soupe de potiron');
});

test('a photo taken sideways by a phone is turned upright before it is read', function () {
    $sizeReadByTesseract = null;
    Process::fake(['*tesseract*' => function ($process) use (&$sizeReadByTesseract) {
        $sizeReadByTesseract = array_slice(getimagesize($process->command[1]), 0, 2);

        return Process::result(output: importFixture('recette-sans-sections.txt'));
    }]);
    $sidewaysPhoto = UploadedFile::fake()->createWithContent('page.jpg', importFixture('photo-couchee.jpg'));

    $this->actingAs(User::factory()->create())
        ->post(route('recipes.import'), ['files' => [$sidewaysPhoto]])
        ->assertRedirect(route('recipes.create'));

    expect($sizeReadByTesseract)->toBe([20, 40]);
});

test('a photo cannot be read when tesseract is not installed', function () {
    Process::fake(['*tesseract*' => Process::result(exitCode: 127)]);

    $this->actingAs(User::factory()->create())
        ->post(route('recipes.import'), ['files' => [UploadedFile::fake()->image('page.jpg')]])
        ->assertSessionHasErrorsIn('import', ['source' => "La lecture des photos n'est pas installée sur cet ordinateur (il manque Tesseract)."]);
});

test('a site that refuses automatic reading suggests saving the page instead', function () {
    Http::fake(['*' => Http::response('Accès refusé', 403)]);

    $this->actingAs(User::factory()->create())
        ->post(route('recipes.import'), ['url' => 'https://protege.test/lasagnes'])
        ->assertSessionHasErrorsIn('import', ['source' => 'Ce site refuse les lectures automatiques. Ouvre la page dans ton navigateur, enregistre-la (Ctrl+S) et envoie le fichier .html ici, ou copie-colle le texte de la recette.']);
});

test('a page saved from the browser is imported, its photo found from its original address', function () {
    Http::fake(['cuisine.test/images/crepes.jpg' => Http::response('jpeg', 200, ['Content-Type' => 'image/jpeg'])]);
    $savedPage = str_replace('<head>', '<head><link rel="canonical" href="https://cuisine.test/crepes">', importFixture('jsonld-simple.html'));
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('recipes.import'), ['files' => [UploadedFile::fake()->createWithContent('crepes.html', $savedPage)]])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('recipes.create'));

    $component = Livewire::actingAs($user)->test(Create::class)
        ->assertSet('form.title', 'Crêpes faciles & rapides')
        ->assertSet('importedFrom', 'crepes.html');

    Http::assertSent(fn ($request): bool => $request->url() === 'https://cuisine.test/images/crepes.jpg');
    Storage::disk('public')->assertExists($component->get('form.importedImagePath'));
});

test('an incomplete recipe card is completed with the ingredients and steps written in the page', function () {
    Http::fake(['blog.test/uploads/gratin.webp' => Http::response('webp', 200, ['Content-Type' => 'image/webp'])]);
    $plats = Category::factory()->create(['name' => 'Plats']);
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('recipes.import'), ['files' => [UploadedFile::fake()->createWithContent('gratin.html', importFixture('jsonld-incomplete.html'))]])
        ->assertSessionHasNoErrors();

    Livewire::actingAs($user)->test(Create::class)
        ->assertSet('form.title', 'Gratin dauphinois')
        ->assertSet('form.categoryId', $plats->id)
        ->assertSet('form.servings', 6)
        ->assertSet('form.duration', '1 h 20')
        ->assertSet('form.ingredients', "1 kg de pommes de terre\n50 cl de crème\n1 gousse d'ail")
        ->assertSet('form.steps', implode("\n", [
            'Épluche les pommes de terre et coupe-les en fines rondelles.',
            "Frotte le plat avec l'ail.",
            'Range les rondelles dans le plat et verse la crème.',
            'Enfourne 1 heure à 160 °C.',
        ]));
});

test('the photos of a recipe printed on several pages are read in order and kept for cutting step images', function () {
    $pages = ["| 1 GÂTEAU DES SORCIERS\n\n150 g de pâte à sucre\n\nDémoulez la génoise sur une grande assiette.", 'Étalez la pâte à sucre sur le gâteau.'];
    $readPages = 0;
    Process::fake(['*tesseract*' => function () use ($pages, &$readPages) {
        return Process::result(output: $pages[$readPages++]);
    }]);
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('recipes.import'), ['files' => [UploadedFile::fake()->image('page-1.jpg'), UploadedFile::fake()->image('page-2.jpg')]])
        ->assertRedirect(route('recipes.create'));

    $component = Livewire::actingAs($user)->test(Create::class)
        ->assertSet('form.title', 'Gâteau des sorciers')
        ->assertSet('form.steps', "Démoulez la génoise sur une grande assiette.\nÉtalez la pâte à sucre sur le gâteau.")
        ->assertSee('Prendre dans la page');

    $pagePaths = $component->get('form.pagePhotoPaths');
    expect($pagePaths)->toHaveCount(2);
    foreach ($pagePaths as $pagePath) {
        expect($pagePath)->toStartWith(ImportRecipe::PAGE_DIRECTORY.'/');
        Storage::disk('public')->assertExists($pagePath);
    }
});

test('several files at once must all be photos of pages', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('recipes.import'), ['files' => [UploadedFile::fake()->image('page-1.jpg'), UploadedFile::fake()->create('suite.pdf', 20, 'application/pdf')]])
        ->assertSessionHasErrorsIn('import', ['source' => "Pour plusieurs fichiers à la fois, envoie seulement les photos des pages d'une même recette."]);
});
