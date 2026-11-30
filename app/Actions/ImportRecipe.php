<?php

namespace App\Actions;

use App\Support\RecipeImport\Html;
use App\Support\RecipeImport\HtmlRecipeExtractor;
use App\Support\RecipeImport\ImportedRecipe;
use App\Support\RecipeImport\JsonLdRecipeExtractor;
use App\Support\RecipeImport\PlainTextRecipeParser;
use DOMXPath;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Lit une recette trouvée ailleurs (page web, texte collé, PDF, photo) et en fait
 * un brouillon pour préremplir le formulaire. Tout se fait sur la machine,
 * avec des règles fixes : pas d'IA, pas de service extérieur (hors la page visitée).
 */
class ImportRecipe
{
    /**
     * Dossier où sont rangées les photos téléchargées, sur le disque "public".
     */
    public const string IMAGE_DIRECTORY = 'recipes/imports';

    private const int MAX_PAGE_BYTES = 3 * 1024 * 1024;

    private const int MAX_IMAGE_BYTES = 5 * 1024 * 1024;

    /**
     * @var array<string, string>
     */
    private const array IMAGE_EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];

    public function __construct(
        private JsonLdRecipeExtractor $jsonLdExtractor,
        private HtmlRecipeExtractor $htmlExtractor,
        private PlainTextRecipeParser $plainTextParser,
    ) {}

    public function fromUrl(string $url): ImportedRecipe
    {
        try {
            $response = $this->http()->accept('text/html,application/xhtml+xml')->get($url);
        } catch (ConnectionException) {
            $this->fail("La page ne répond pas. Vérifie l'adresse.");
        }

        if (in_array($response->status(), [401, 403, 429, 503], true)) {
            $this->fail('Ce site refuse les lectures automatiques. Ouvre la page dans ton navigateur, '
                .'enregistre-la (Ctrl+S) et envoie le fichier .html ici, ou copie-colle le texte de la recette.');
        }

        if ($response->failed()) {
            $this->fail("La page ne s'ouvre pas (erreur {$response->status()}).");
        }

        return $this->fromHtml($response->body(), source: $url, baseUrl: $url);
    }

    /**
     * Page web : la fiche JSON-LD si elle existe, sinon la lecture de secours du HTML.
     */
    private function fromHtml(string $html, string $source, ?string $baseUrl): ImportedRecipe
    {
        if (strlen($html) > self::MAX_PAGE_BYTES) {
            $this->fail('Cette page est trop lourde pour être lue.');
        }

        $structured = $this->jsonLdExtractor->extract($html);

        if ($structured !== null && $structured->steps !== [] && $this->hasQuantities($structured->ingredients)) {
            return $this->finish($structured, source: $source, baseUrl: $baseUrl);
        }

        $fromPage = $this->htmlExtractor->extract($html);

        return $this->finish($this->complete($structured, $fromPage), source: $source, baseUrl: $baseUrl);
    }

    /**
     * Fiche JSON-LD incomplète (pas d'étapes, ingrédients sans quantités) : on la complète
     * avec ce que la lecture de la page a trouvé, sans perdre ce que la fiche donnait.
     */
    private function complete(?ImportedRecipe $structured, ?ImportedRecipe $fromPage): ?ImportedRecipe
    {
        if ($structured === null || $fromPage === null) {
            return $structured ?? $fromPage;
        }

        $usePageIngredients = $fromPage->ingredients !== []
            && (! $this->hasQuantities($structured->ingredients) || $structured->ingredients === []);

        return $structured->with([
            'title' => $structured->title !== '' ? $structured->title : $fromPage->title,
            'ingredients' => $usePageIngredients ? $fromPage->ingredients : $structured->ingredients,
            'steps' => $structured->steps !== [] ? $structured->steps : $fromPage->steps,
            'durationMinutes' => $structured->durationMinutes ?? $fromPage->durationMinutes,
            'servings' => $structured->servings ?? $fromPage->servings,
            'imageUrl' => $structured->imageUrl ?? $fromPage->imageUrl,
        ]);
    }

    /**
     * Au moins un ingrédient avec une quantité en tête (« 250 g de farine », pas seulement « Farine »).
     *
     * @param  list<string>  $ingredients
     */
    private function hasQuantities(array $ingredients): bool
    {
        return array_filter($ingredients, PlainTextRecipeParser::looksLikeIngredient(...)) !== [];
    }

    /**
     * Adresse d'origine d'une page enregistrée depuis le navigateur (lien canonique ou og:url).
     */
    private function savedPageUrl(string $html): ?string
    {
        $xpath = new DOMXPath(Html::load($html));

        foreach (['//link[@rel="canonical"]/@href', '//meta[@property="og:url"]/@content'] as $query) {
            $url = trim((string) ($xpath->evaluate('string('.$query.')')));

            if (preg_match('#^https?://#i', $url)) {
                return $url;
            }
        }

        return null;
    }

    public function fromText(string $text): ImportedRecipe
    {
        return $this->finish($this->plainTextParser->parse($text), source: 'un texte collé');
    }

    public function fromFile(UploadedFile $file): ImportedRecipe
    {
        $mimeType = (string) $file->getMimeType();
        $source = $file->getClientOriginalName() ?: 'un fichier';

        if (in_array($mimeType, ['text/html', 'application/xhtml+xml'], true)) {
            $html = (string) file_get_contents((string) $file->getRealPath());

            return $this->fromHtml($html, source: $source, baseUrl: $this->savedPageUrl($html));
        }

        $text = match (true) {
            $mimeType === 'application/pdf' => $this->pdfText($file),
            str_starts_with($mimeType, 'image/') => $this->photoText($file),
            default => $this->fail('Ce fichier ne se lit pas : envoie une page enregistrée (.html), un PDF ou une photo.'),
        };

        return $this->finish($this->plainTextParser->parse($text), source: $source);
    }

    /**
     * Texte d'un PDF, avec l'outil pdftotext (paquet poppler-utils).
     */
    private function pdfText(UploadedFile $file): string
    {
        $result = Process::timeout(30)->run(['pdftotext', '-enc', 'UTF-8', $file->getRealPath(), '-']);

        if ($result->failed()) {
            $this->fail('Impossible de lire ce PDF.');
        }

        if (trim($result->output()) === '') {
            $this->fail("Ce PDF ne contient pas de texte (c'est peut-être un scan) : essaie avec une photo de la page.");
        }

        return $result->output();
    }

    /**
     * Texte d'une photo, avec la reconnaissance de caractères Tesseract, en français.
     */
    private function photoText(UploadedFile $file): string
    {
        $result = Process::timeout(60)->run(['tesseract', $file->getRealPath(), 'stdout', '-l', 'fra']);

        if ($result->exitCode() === 127) {
            $this->fail("La lecture des photos n'est pas installée sur cet ordinateur (il manque Tesseract).");
        }

        if ($result->failed()) {
            $this->fail('Impossible de lire cette photo.');
        }

        return $result->output();
    }

    private function finish(?ImportedRecipe $draft, string $source, ?string $baseUrl = null): ImportedRecipe
    {
        if ($draft === null || ! $draft->isUsable()) {
            $this->fail('Pas de recette trouvée là-dedans. Tu peux aussi copier son texte et le coller.');
        }

        $imageUrl = $draft->imageUrl !== null ? $this->absoluteUrl($draft->imageUrl, $baseUrl ?? '') : null;

        return $draft->with([
            'source' => $source,
            'imageUrl' => $imageUrl,
            'imagePath' => $imageUrl !== null ? $this->downloadImage($imageUrl) : null,
        ]);
    }

    /**
     * Télécharge la photo de la recette ; si ça échoue, on fait sans.
     */
    private function downloadImage(string $url): ?string
    {
        try {
            $response = $this->http()->get($url);
        } catch (ConnectionException) {
            return null;
        }

        $mimeType = strtolower(trim(explode(';', (string) $response->header('Content-Type'))[0]));
        $extension = self::IMAGE_EXTENSIONS[$mimeType] ?? null;

        if (! $response->successful() || $extension === null || strlen($response->body()) > self::MAX_IMAGE_BYTES) {
            return null;
        }

        $path = self::IMAGE_DIRECTORY.'/'.Str::random(40).'.'.$extension;
        Storage::disk('public')->put($path, $response->body());

        return $path;
    }

    private function absoluteUrl(string $url, string $baseUrl): ?string
    {
        $base = parse_url($baseUrl);
        $scheme = $base['scheme'] ?? 'https';

        $absolute = match (true) {
            (bool) preg_match('#^https?://#i', $url) => $url,
            str_starts_with($url, '//') => "{$scheme}:{$url}",
            str_starts_with($url, '/') && isset($base['host']) => "{$scheme}://{$base['host']}".(isset($base['port']) ? ":{$base['port']}" : '').$url,
            default => null,
        };

        return $absolute !== null && filter_var($absolute, FILTER_VALIDATE_URL) ? $absolute : null;
    }

    private function http(): PendingRequest
    {
        return Http::timeout(10)
            ->connectTimeout(5)
            ->withUserAgent('Mozilla/5.0 (X11; Linux x86_64) BoiteARecettes/1.0');
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['source' => $message])->errorBag('import');
    }
}
