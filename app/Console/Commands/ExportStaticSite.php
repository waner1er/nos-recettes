<?php

namespace App\Console\Commands;

use App\Http\Controllers\RecipeController;
use App\Models\Recipe;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Vite;

/**
 * Génère le site public en pur HTML/CSS/JS pour GitHub Pages.
 *
 * Toutes les URL sont relatives : le site fonctionne à la racine d'un domaine,
 * dans un sous-dossier (username.github.io/depot) ou ouvert directement depuis le disque.
 */
#[Signature('site:export {--output=dist : Dossier de sortie, relatif à la racine du projet}')]
#[Description('Génère le site statique (HTML, CSS, JS) à publier sur GitHub Pages')]
class ExportStaticSite extends Command
{
    /**
     * Racine fictive utilisée pendant le rendu, remplacée ensuite par des chemins relatifs.
     */
    private const string EXPORT_ROOT = 'https://boite-a-recettes.export';

    /**
     * Fichier témoin : on ne vide jamais un dossier qui n'a pas été créé par cette commande.
     */
    private const string MARKER_FILE = '.boite-a-recettes-export';

    /**
     * Points d'entrée Vite utilisés par le site public.
     *
     * @var list<string>
     */
    private const array VITE_ENTRIES = ['resources/css/site.css', 'resources/js/site.js'];

    public function handle(Filesystem $files): int
    {
        $output = $this->outputPath();
        $manifestPath = public_path('build/manifest.json');

        if (! $files->exists($manifestPath)) {
            $this->components->error('Les assets ne sont pas compilés : lance d\'abord « npm run build ».');

            return self::FAILURE;
        }

        if (! $this->prepareOutputDirectory($files, $output)) {
            return self::FAILURE;
        }

        $originalRoot = config('app.url');
        $storageUrl = rtrim(Storage::disk('public')->url(''), '/');

        try {
            $this->switchToExportMode();

            $recipes = Recipe::query()->published()->with('steps')->orderBy('id')->get();
            $controller = app(RecipeController::class);

            $this->writePage($files, $output, 'index.html', $controller->index()->render(), $storageUrl);

            foreach ($recipes as $recipe) {
                $this->writePage($files, $output, "recettes/{$recipe->slug}.html", $controller->show($recipe)->render(), $storageUrl);
            }

            $this->copyBuildAssets($files, $manifestPath, $output);
            $copiedImages = $this->copyRecipeImages($files, $recipes, $output);
            $this->copyPublicFiles($files, $output);
        } finally {
            $this->leaveExportMode($originalRoot);
        }

        $files->put("{$output}/.nojekyll", '');
        $files->put("{$output}/".self::MARKER_FILE, now()->toIso8601String());

        $this->components->info(sprintf(
            'Site exporté dans %s : %d %s, %d %s.',
            $output,
            $recipes->count(),
            str('recette')->plural($recipes->count()),
            $copiedImages,
            str('image')->plural($copiedImages),
        ));

        return self::SUCCESS;
    }

    private function outputPath(): string
    {
        $output = (string) $this->option('output');

        return rtrim(str_starts_with($output, '/') ? $output : base_path($output), '/');
    }

    /**
     * Vide le dossier de sortie s'il vient d'un export précédent, refuse sinon.
     */
    private function prepareOutputDirectory(Filesystem $files, string $output): bool
    {
        $isEmptyOrMissing = ! $files->isDirectory($output) || $files->isEmptyDirectory($output, ignoreDotFiles: false);

        if (! $isEmptyOrMissing && ! $files->exists("{$output}/".self::MARKER_FILE)) {
            $this->components->error("Le dossier {$output} n'est pas vide et ne vient pas d'un export : choisis-en un autre avec --output.");

            return false;
        }

        $files->deleteDirectory($output);
        $files->ensureDirectoryExists($output);

        return true;
    }

    /**
     * Rendu « comme en ligne » : pas de lien d'ajout ni de note, assets compilés,
     * toutes les URL générées sous une racine fictive facile à remplacer.
     */
    private function switchToExportMode(): void
    {
        config(['site.static_export' => true]);
        URL::forceRootUrl(self::EXPORT_ROOT);
        Vite::useHotFile(storage_path('framework/site-export.hot'));
    }

    private function leaveExportMode(mixed $originalRoot): void
    {
        config(['site.static_export' => false]);
        URL::forceRootUrl($originalRoot);
        Vite::useHotFile(public_path('hot'));
    }

    /**
     * @param  string  $storageUrl  URL publique réelle du disque des photos, ramenée vers le dossier storage/ exporté.
     */
    private function writePage(Filesystem $files, string $output, string $relativePath, string $html, string $storageUrl): void
    {
        $html = str_replace($storageUrl.'/', self::EXPORT_ROOT.'/storage/', $html);

        $files->ensureDirectoryExists(dirname("{$output}/{$relativePath}"));
        $files->put("{$output}/{$relativePath}", $this->makeUrlsRelative($html, substr_count($relativePath, '/')));
    }

    /**
     * Remplace la racine fictive par « ./ » ou « ../ » et pointe les pages vers leur fichier .html.
     */
    private function makeUrlsRelative(string $html, int $depth): string
    {
        $prefix = $depth === 0 ? './' : str_repeat('../', $depth);
        $root = 'https?://'.preg_quote((string) parse_url(self::EXPORT_ROOT, PHP_URL_HOST), '#');

        $html = preg_replace("#{$root}/recettes/([a-z0-9-]+)(?=[\"'\#])#", '{{ROOT}}recettes/$1.html', $html) ?? $html;
        $html = preg_replace("#{$root}/?(?=[\"'\#])#", '{{ROOT}}index.html', $html) ?? $html;
        $html = preg_replace("#{$root}/#", '{{ROOT}}', $html) ?? $html;

        return str_replace('{{ROOT}}', $prefix, $html);
    }

    /**
     * Copie uniquement les fichiers compilés du site public (CSS, JS, polices).
     */
    private function copyBuildAssets(Filesystem $files, string $manifestPath, string $output): void
    {
        /** @var array<string, array{file: string, css?: list<string>, assets?: list<string>}> $manifest */
        $manifest = json_decode($files->get($manifestPath), true, flags: JSON_THROW_ON_ERROR);

        collect(self::VITE_ENTRIES)
            ->flatMap(fn (string $entry): array => [
                $manifest[$entry]['file'],
                ...$manifest[$entry]['css'] ?? [],
                ...$manifest[$entry]['assets'] ?? [],
            ])
            ->unique()
            ->each(function (string $asset) use ($files, $output): void {
                $files->ensureDirectoryExists(dirname("{$output}/build/{$asset}"));

                $contents = $files->get(public_path("build/{$asset}"));

                // Vite référence les polices en absolu (/build/…) : on les rend relatives au fichier CSS.
                if (str_ends_with($asset, '.css')) {
                    $depth = substr_count($asset, '/');
                    $contents = str_replace('url(/build/', 'url('.str_repeat('../', $depth), $contents);
                }

                $files->put("{$output}/build/{$asset}", $contents);
            });
    }

    /**
     * Copie les photos des recettes et les images de leurs étapes.
     *
     * @param  iterable<Recipe>  $recipes
     */
    private function copyRecipeImages(Filesystem $files, iterable $recipes, string $output): int
    {
        $disk = Storage::disk('public');
        $copied = 0;

        $imagePaths = collect($recipes)
            ->flatMap(fn (Recipe $recipe): array => [$recipe->image_path, ...$recipe->steps->pluck('image_path')])
            ->filter()
            ->unique();

        foreach ($imagePaths as $imagePath) {
            if (! $disk->exists($imagePath)) {
                continue;
            }

            $files->ensureDirectoryExists(dirname("{$output}/storage/{$imagePath}"));
            $files->put("{$output}/storage/{$imagePath}", (string) $disk->get($imagePath));
            $copied++;
        }

        return $copied;
    }

    private function copyPublicFiles(Filesystem $files, string $output): void
    {
        foreach (['favicon.ico', 'favicon.svg', 'apple-touch-icon.png'] as $file) {
            if ($files->exists(public_path($file))) {
                $files->copy(public_path($file), "{$output}/{$file}");
            }
        }
    }
}
