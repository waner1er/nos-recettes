<?php

use App\Models\Recipe;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->workspace = sys_get_temp_dir().'/site-export-'.uniqid();
    $this->output = "{$this->workspace}/dist";

    fakeBuiltSiteAssets("{$this->workspace}/public");
});

afterEach(function () {
    File::deleteDirectory($this->workspace);
});

test('the summary and every published recipe are exported as html pages', function () {
    $crepes = Recipe::factory()->create(['title' => 'Les crêpes']);
    Recipe::factory()->draft()->create(['title' => 'Brouillon secret']);

    $this->artisan('site:export', ['--output' => $this->output])->assertSuccessful();

    expect("{$this->output}/index.html")->toBeFile()
        ->and("{$this->output}/recettes/{$crepes->slug}.html")->toBeFile()
        ->and(File::files("{$this->output}/recettes"))->toHaveCount(1)
        ->and(File::get("{$this->output}/index.html"))->not->toContain('Brouillon secret')
        ->and("{$this->output}/.nojekyll")->toBeFile();
});

test('exported pages only use relative links so the site works from any folder', function () {
    $crepes = Recipe::factory()->create(['title' => 'Les crêpes']);

    $this->artisan('site:export', ['--output' => $this->output])->assertSuccessful();

    $index = File::get("{$this->output}/index.html");
    $card = File::get("{$this->output}/recettes/{$crepes->slug}.html");

    expect($index)
        ->toContain('href="./recettes/les-crepes.html"')
        ->toContain('href="./build/assets/site.css"')
        ->toContain('href="./favicon.svg"')
        ->not->toContain('boite-a-recettes.export')
        ->not->toContain(config('app.url'))
        ->and($card)
        ->toContain('href="../index.html"')
        ->toContain('src="../build/assets/site.js"');
});

test('exported pages contain nothing that needs the local server', function () {
    $crepes = Recipe::factory()->create();

    $this->artisan('site:export', ['--output' => $this->output])->assertSuccessful();

    $pages = File::get("{$this->output}/index.html").File::get("{$this->output}/recettes/{$crepes->slug}.html");

    expect($pages)
        ->not->toContain('Ajouter une recette')
        ->not->toContain('name="_token"')
        ->not->toContain('/note')
        ->not->toContain('livewire');
});

test('only the public site assets are copied, with font paths made relative', function () {
    Recipe::factory()->create();

    $this->artisan('site:export', ['--output' => $this->output])->assertSuccessful();

    expect("{$this->output}/build/assets/site.js")->toBeFile()
        ->and("{$this->output}/build/assets/anybody.woff2")->toBeFile()
        ->and("{$this->output}/build/assets/app.css")->not->toBeFile()
        ->and(File::get("{$this->output}/build/assets/site.css"))->toBe('@font-face{src:url(../assets/anybody.woff2)}');
});

test('recipe photos are copied next to the pages', function () {
    $disk = Storage::fake('public');
    $path = UploadedFile::fake()->image('crepes.jpg')->store('recipes', 'public');
    $crepes = Recipe::factory()->create(['image_path' => $path]);

    $this->artisan('site:export', ['--output' => $this->output])->assertSuccessful();

    expect("{$this->output}/storage/{$path}")->toBeFile()
        ->and(File::get("{$this->output}/storage/{$path}"))->toBe($disk->get($path))
        ->and(File::get("{$this->output}/recettes/{$crepes->slug}.html"))->toContain('src="../storage/'.$path.'"');
});

test('step images are copied next to the pages', function () {
    $disk = Storage::fake('public');
    $path = UploadedFile::fake()->image('pate.jpg')->store('recipes/etapes', 'public');
    $recipe = Recipe::factory()->create();
    $recipe->steps()->create(['position' => 1, 'text' => 'Fais la pâte.', 'image_path' => $path]);

    $this->artisan('site:export', ['--output' => $this->output])->assertSuccessful();

    expect(File::get("{$this->output}/storage/{$path}"))->toBe($disk->get($path))
        ->and(File::get("{$this->output}/recettes/{$recipe->slug}.html"))->toContain('src="../storage/'.$path.'"');
});

test('a new export replaces the previous one', function () {
    $recipe = Recipe::factory()->create(['title' => 'Ancienne recette']);
    $this->artisan('site:export', ['--output' => $this->output])->assertSuccessful();

    $recipe->update(['published_at' => null]);
    $this->artisan('site:export', ['--output' => $this->output])->assertSuccessful();

    expect("{$this->output}/recettes/ancienne-recette.html")->not->toBeFile();
});

test('a folder that does not come from an export is never emptied', function () {
    File::ensureDirectoryExists($this->output);
    File::put("{$this->output}/important.txt", 'à garder');

    $this->artisan('site:export', ['--output' => $this->output])->assertFailed();

    expect(File::get("{$this->output}/important.txt"))->toBe('à garder');
});

test('the export stops when the assets have not been built', function () {
    File::delete(public_path('build/manifest.json'));

    $this->artisan('site:export', ['--output' => $this->output])
        ->expectsOutputToContain('npm run build')
        ->assertFailed();

    expect($this->output)->not->toBeDirectory();
});

test('the local site is back to normal after an export', function () {
    $recipe = Recipe::factory()->create();

    $this->artisan('site:export', ['--output' => $this->output])->assertSuccessful();

    expect(route('home'))->toBe(config('app.url'))
        ->and(config('site.static_export'))->toBeFalse();
});

test('the export contains the public site only, never the back office', function () {
    $crepes = Recipe::factory()->create();

    $this->artisan('site:export', ['--output' => $this->output])->assertSuccessful();

    $exportedFiles = collect(File::allFiles($this->output, hidden: true))
        ->map(fn (SplFileInfo $file): string => str_replace('\\', '/', $file->getRelativePathname()))
        ->reject(fn (string $path): bool => str_starts_with($path, 'build/') || str_starts_with($path, 'storage/'))
        ->sort()
        ->values()
        ->all();

    $pages = File::get("{$this->output}/index.html").File::get("{$this->output}/recettes/{$crepes->slug}.html");

    expect($exportedFiles)->toBe([
        '.boite-a-recettes-export',
        '.nojekyll',
        'favicon.svg',
        'index.html',
        "recettes/{$crepes->slug}.html",
    ])->and($pages)
        ->not->toContain('login')
        ->not->toContain('connexion')
        ->not->toContain('dashboard')
        ->not->toContain('settings')
        ->not->toContain('recettes/ajouter');
});
