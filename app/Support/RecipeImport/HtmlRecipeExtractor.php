<?php

namespace App\Support\RecipeImport;

use DOMElement;
use DOMNode;
use DOMXPath;
use Illuminate\Support\Str;

/**
 * Secours pour les pages sans fiche JSON-LD, dans l'ordre :
 * 1. les listes placées sous un titre « Ingrédients » / « Préparation » ;
 * 2. le bloc qui contient le plus de lignes commençant par une quantité
 *    (les ingrédients), suivi des paragraphes jusqu'au titre suivant (les étapes) ;
 * 3. le texte visible de la page, passé au parseur de texte brut.
 */
class HtmlRecipeExtractor
{
    private const string HEADINGS = '//*[self::h1 or self::h2 or self::h3 or self::h4 or self::h5 or self::h6]';

    private const string INGREDIENTS_HEADING = '/^(les\s+)?ingredients?\b/';

    private const string STEPS_HEADING = '/^(la\s+|les\s+)?(preparation|etapes?|instructions?|deroulement|realisation)\b/';

    /**
     * Titres qui marquent la fin de la recette : suggestions, commentaires, conseils…
     */
    private const string END_HEADING = '/aimer|commentaire|avis|discut|partag|newsletter|a lire|lire aussi|similaire|suggestion|astuce|conseil|variante|conservation|a propos|auteur|reponse/';

    /**
     * Blocs à ne jamais lire comme des étapes : commentaires des lecteurs, légendes de photos.
     */
    private const string SKIPPED_ANCESTOR = "ancestor-or-self::*[not(self::html or self::body or self::main or self::article)][contains(@id, 'comment') or contains(@class, 'comment') or contains(@class, 'caption') or self::figcaption]";

    private const int MIN_INGREDIENT_LINES = 3;

    private const int MAX_STEP_LINES = 40;

    public function __construct(private PlainTextRecipeParser $plainTextParser) {}

    public function extract(string $html): ?ImportedRecipe
    {
        $xpath = new DOMXPath(Html::load($html));

        $title = $this->firstText($xpath, '//h1')
            ?? $this->attribute($xpath, '//meta[@property="og:title"]', 'content')
            ?? $this->firstText($xpath, '//title')
            ?? '';
        $imageUrl = $this->attribute($xpath, '//meta[@property="og:image"]', 'content')
            ?? $this->attribute($xpath, '//meta[@name="twitter:image"]', 'content')
            ?? $this->attribute($xpath, '//link[@rel="image_src"]', 'href');

        $this->removeClutter($xpath);
        $imageUrl ??= $this->contentImageUrl($xpath, $title);

        $pageDetails = $this->plainTextParser->parse($this->visibleText($xpath));
        $draft = $this->fromHeadedLists($xpath) ?? $this->fromIngredientBlock($xpath) ?? $pageDetails;

        if (! $draft->isUsable()) {
            return null;
        }

        return $draft->with([
            'title' => $title !== '' ? $title : $draft->title,
            'imageUrl' => $imageUrl,
            'durationMinutes' => $draft->durationMinutes ?? $pageDetails->durationMinutes,
            'servings' => $draft->servings ?? $pageDetails->servings,
        ]);
    }

    /**
     * Listes sous des titres « Ingrédients » et « Préparation ».
     */
    private function fromHeadedLists(DOMXPath $xpath): ?ImportedRecipe
    {
        $ingredientList = $this->listAfterHeading($xpath, self::INGREDIENTS_HEADING);

        if ($ingredientList === null) {
            return null;
        }

        $stepsHeading = $this->heading($xpath, self::STEPS_HEADING);

        return new ImportedRecipe(
            ingredients: $this->ingredientLines($this->lines($xpath, $ingredientList)),
            steps: $stepsHeading !== null
                ? $this->linesAfter($xpath, $stepsHeading, crossHeadings: true)
                : $this->linesAfter($xpath, $ingredientList),
        );
    }

    /**
     * Bloc le plus riche en quantités (« 800 g d'épinards »), puis les paragraphes qui le suivent.
     */
    private function fromIngredientBlock(DOMXPath $xpath): ?ImportedRecipe
    {
        $bestBlock = null;
        $bestScore = self::MIN_INGREDIENT_LINES - 1;

        foreach ($this->nodes($xpath, '//body//*[self::p or self::ul or self::ol]') as $block) {
            $score = count(array_filter($this->lines($xpath, $block), PlainTextRecipeParser::looksLikeIngredient(...)));

            if ($score > $bestScore) {
                $bestBlock = $block;
                $bestScore = $score;
            }
        }

        if ($bestBlock === null) {
            return null;
        }

        return new ImportedRecipe(
            ingredients: $this->ingredientLines($this->lines($xpath, $bestBlock)),
            steps: $this->linesAfter($xpath, $bestBlock),
        );
    }

    /**
     * Première liste placée juste sous un titre correspondant au motif (sans autre titre entre les deux).
     */
    private function listAfterHeading(DOMXPath $xpath, string $pattern): ?DOMNode
    {
        foreach ($this->nodes($xpath, self::HEADINGS) as $heading) {
            if (! preg_match($pattern, $this->headingLabel($heading))) {
                continue;
            }

            $next = $this->nodes($xpath, 'following::*[self::ul or self::ol or self::h1 or self::h2 or self::h3 or self::h4 or self::h5 or self::h6][1]', $heading)[0] ?? null;

            if ($next !== null && in_array(strtolower($next->nodeName), ['ul', 'ol'], true) && $this->lines($xpath, $next) !== []) {
                return $next;
            }
        }

        return null;
    }

    private function heading(DOMXPath $xpath, string $pattern): ?DOMNode
    {
        foreach ($this->nodes($xpath, self::HEADINGS) as $heading) {
            if (preg_match($pattern, $this->headingLabel($heading))) {
                return $heading;
            }
        }

        return null;
    }

    private function headingLabel(DOMNode $heading): string
    {
        return Str::of(Html::text($heading->textContent))->ascii()->lower()->toString();
    }

    /**
     * Paragraphes et puces qui suivent un bloc, sans commentaires ni légendes. On s'arrête
     * au prochain titre, ou seulement à un titre de fin (« Vous aimerez aussi ») quand les
     * étapes peuvent continuer sous des sous-titres (« Montage des lasagnes »).
     *
     * @return list<string>
     */
    private function linesAfter(DOMXPath $xpath, DOMNode $block, bool $crossHeadings = false): array
    {
        $lines = [];
        $query = 'following::*[self::p[not(ancestor::li)] or self::li or self::h1 or self::h2 or self::h3 or self::h4 or self::h5 or self::h6]';

        foreach ($this->nodes($xpath, $query, $block) as $node) {
            if (preg_match('/^h[1-6]$/i', $node->nodeName)) {
                if (! $crossHeadings || preg_match(self::END_HEADING, $this->headingLabel($node))) {
                    break;
                }

                continue;
            }

            if ((int) $xpath->evaluate('count('.self::SKIPPED_ANCESTOR.')', $node) > 0) {
                continue;
            }

            array_push($lines, ...$this->lines($xpath, $node));

            if (count($lines) >= self::MAX_STEP_LINES) {
                break;
            }
        }

        return $lines;
    }

    /**
     * Lignes d'un bloc : ses puces pour une liste, ses lignes (<br>) pour un paragraphe.
     *
     * @return list<string>
     */
    private function lines(DOMXPath $xpath, DOMNode $block): array
    {
        $texts = in_array(strtolower($block->nodeName), ['ul', 'ol'], true)
            ? array_map(fn (DOMNode $item): string => $item->textContent, $this->nodes($xpath, './/li', $block))
            : (preg_split('/\R/u', $block->textContent) ?: []);

        return array_values(array_filter(array_map(Html::text(...), $texts), fn (string $line): bool => $line !== ''));
    }

    /**
     * Ingrédients sans la ligne « 4 personnes » que certains sites glissent dans la liste.
     *
     * @param  list<string>  $lines
     * @return list<string>
     */
    private function ingredientLines(array $lines): array
    {
        return array_values(array_filter(
            $lines,
            fn (string $line): bool => PlainTextRecipeParser::servingsIn($line) === null || mb_strlen($line) >= 40,
        ));
    }

    /**
     * Retire menus, en-tête, pied de page et scripts ; les <br> deviennent des retours à la ligne.
     */
    private function removeClutter(DOMXPath $xpath): void
    {
        foreach ($this->nodes($xpath, '//script | //style | //noscript | //nav | //header | //footer | //aside | //form') as $node) {
            $node->parentNode?->removeChild($node);
        }

        foreach ($this->nodes($xpath, '//br') as $lineBreak) {
            $lineBreak->parentNode?->replaceChild($lineBreak->ownerDocument?->createTextNode("\n") ?? $lineBreak, $lineBreak);
        }
    }

    /**
     * Photo de la recette dans le contenu : de préférence une image dont le nom
     * rappelle le titre (« LasagnesEpinard.jpg »), sinon la première vraie photo.
     */
    private function contentImageUrl(DOMXPath $xpath, string $title): ?string
    {
        $titleWords = collect(preg_split('/[^a-z]+/', Str::of($title)->ascii()->lower()->toString()) ?: [])
            ->filter(fn (string $word): bool => strlen($word) > 3);
        $firstPhoto = null;

        foreach ($this->nodes($xpath, '//body//img') as $image) {
            if (! $image instanceof DOMElement) {
                continue;
            }

            $source = trim($image->getAttribute('src') ?: $image->getAttribute('data-src'));
            $label = strtolower($source.' '.$image->getAttribute('class').' '.$image->getAttribute('alt'));

            if (! preg_match('/\.(?:jpe?g|png|webp)(?:\?|$)/i', $source) || str_contains($label, 'logo')) {
                continue;
            }

            if ($titleWords->contains(fn (string $word): bool => str_contains($label, $word))) {
                return $source;
            }

            $firstPhoto ??= $source;
        }

        return $firstPhoto;
    }

    /**
     * Texte de la page, une ligne par bloc ou par <br>.
     */
    private function visibleText(DOMXPath $xpath): string
    {
        $lines = [];

        foreach ($this->nodes($xpath, '//body//*[self::h1 or self::h2 or self::h3 or self::h4 or self::p or self::li]') as $block) {
            array_push($lines, ...$this->lines($xpath, $block));
        }

        return implode("\n", $lines);
    }

    /**
     * Résultat d'une requête XPath, sans les nœuds d'espace de noms.
     *
     * @return list<DOMNode>
     */
    private function nodes(DOMXPath $xpath, string $query, ?DOMNode $context = null): array
    {
        $nodes = [];

        foreach ($xpath->query($query, $context) ?: [] as $node) {
            if ($node instanceof DOMNode) {
                $nodes[] = $node;
            }
        }

        return $nodes;
    }

    private function firstText(DOMXPath $xpath, string $query): ?string
    {
        $node = $this->nodes($xpath, $query)[0] ?? null;
        $text = $node !== null ? Html::text($node->textContent) : '';

        return $text !== '' ? $text : null;
    }

    private function attribute(DOMXPath $xpath, string $query, string $attribute): ?string
    {
        $node = $this->nodes($xpath, $query)[0] ?? null;
        $value = $node instanceof DOMElement ? trim($node->getAttribute($attribute)) : '';

        return $value !== '' ? $value : null;
    }
}
