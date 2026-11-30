<?php

namespace App\Support\RecipeImport;

use App\Support\Duration;
use Illuminate\Support\Str;

/**
 * Découpe le texte brut d'une recette (collé, sorti d'un PDF ou d'une photo)
 * en titre, ingrédients, étapes, portions et durée, avec des règles simples :
 * titres de section (« Ingrédients », « Préparation »), lignes qui commencent
 * par une quantité ou une puce, lignes numérotées.
 */
class PlainTextRecipeParser
{
    private const string BULLET = '/^[-–—•*·●▪◦○►✓]\s*/u';

    private const string NUMBERED = '/^(?:[ée]tape\s*)?\d{1,2}\s*[.)\-–:]\s*(?=\S)/iu';

    private const string STEP_HEADING = '/^[ée]tape\s*\d{1,2}\s*:?$/iu';

    private const string QUANTITY = '/^(?:\d+(?:[.,]\d+)?|\d+\/\d+|[½¼¾⅓⅔])\s*\S/u';

    public function parse(string $text): ImportedRecipe
    {
        $title = '';
        $ingredients = [];
        $steps = [];
        $section = null;
        $stepsAreNumbered = false;
        $startNewStep = false;
        $servings = null;
        $totalMinutes = null;
        $preparationMinutes = null;
        $cookingMinutes = null;

        foreach (preg_split('/\R/u', $text) ?: [] as $rawLine) {
            $line = Str::squish(str_replace("\u{00A0}", ' ', $rawLine));

            if ($line === '') {
                continue;
            }

            $plain = Str::of($line)->ascii()->lower()->trim(" \t:.")->toString();

            $lineServings = self::servingsIn($line);
            $isServingsLine = $lineServings !== null;
            $servings ??= $lineServings;

            // « Préparation : 30 min », ou plusieurs sur une ligne : « Préparation : 30 min - Cuisson : 1 h ».
            if (mb_strlen($plain) < 120 && preg_match_all('/(?:^|[-–|,;]\s*)(temps\s+total|total|temps\s+de\s+preparation|preparation|temps\s+de\s+cuisson|cuisson|temps)\s*:\s*([^-–|,;]+)/u', $plain, $timings, PREG_SET_ORDER)) {
                $readATime = false;

                foreach ($timings as [, $label, $value]) {
                    $minutes = $this->minutes($value);

                    if ($minutes === null) {
                        continue;
                    }

                    // Seule la première mention compte : une page peut citer d'autres recettes plus bas.
                    match (true) {
                        str_contains($label, 'cuisson') => $cookingMinutes ??= $minutes,
                        str_contains($label, 'preparation') => $preparationMinutes ??= $minutes,
                        default => $totalMinutes ??= $minutes,
                    };
                    $readATime = true;
                }

                if ($readATime) {
                    continue;
                }
            }

            if (mb_strlen($plain) < 50 && preg_match('/^(?:les\s+)?ingredients?\b/u', $plain)) {
                $section = 'ingredients';

                continue;
            }

            if (mb_strlen($plain) < 40 && preg_match('/^(?:la\s+|les\s+)?(?:preparation|etapes?(?!\s*\d)|instructions?|deroulement|realisation)\b/u', $plain)) {
                $section = 'steps';

                continue;
            }

            if ($isServingsLine && mb_strlen($line) < 40) {
                continue;
            }

            if (preg_match(self::STEP_HEADING, $line)) {
                $section = 'steps';
                $stepsAreNumbered = true;
                $startNewStep = true;

                continue;
            }

            if ($title === '' && $section === null && ! preg_match(self::QUANTITY, $line) && ! preg_match(self::BULLET, $line)) {
                $title = $line;

                continue;
            }

            $isNumbered = (bool) preg_match(self::NUMBERED, $line);

            if ($section === 'ingredients' || ($section === null && ! $isNumbered && self::looksLikeIngredient($line))) {
                $ingredients[] = $this->withoutBullet($line);

                continue;
            }

            // Sans titre de section, une phrase qui suit les ingrédients est une étape ;
            // avant eux, c'est le petit texte de présentation, qu'on laisse de côté.
            if ($section === null && ! $isNumbered && ($ingredients === [] || ! $this->looksLikeSentence($line))) {
                continue;
            }

            $text = $this->withoutBullet(preg_replace(self::NUMBERED, '', $line) ?? $line);

            if ($isNumbered || $startNewStep || ! $stepsAreNumbered || $steps === []) {
                $stepsAreNumbered = $stepsAreNumbered || $isNumbered;
                $startNewStep = false;
                $steps[] = $text;

                continue;
            }

            // Ligne coupée en deux (PDF, photo) : elle continue l'étape numérotée précédente.
            $steps[array_key_last($steps)] .= ' '.$text;
        }

        return new ImportedRecipe(
            title: $title,
            ingredients: array_values(array_filter($ingredients)),
            steps: array_values(array_filter($steps)),
            durationMinutes: $totalMinutes ?? (($preparationMinutes ?? 0) + ($cookingMinutes ?? 0) ?: null),
            servings: $servings,
        );
    }

    /**
     * Ligne qui ressemble à un ingrédient : une puce, ou une quantité en tête (« 250 g de farine »).
     */
    public static function looksLikeIngredient(string $line): bool
    {
        return (bool) (preg_match(self::BULLET, $line) || preg_match(self::QUANTITY, $line));
    }

    /**
     * Ligne qui ressemble à une phrase d'instruction plutôt qu'à un ingrédient.
     */
    private function looksLikeSentence(string $line): bool
    {
        return (bool) preg_match('/[.!…]$/u', $line) || mb_strlen($line) > 80;
    }

    /**
     * Nombre de personnes écrit dans une ligne : « Pour 4 personnes », « 6 parts », « Personnes : 4 ».
     */
    public static function servingsIn(string $line): ?int
    {
        if (preg_match('/(?:^|\bpour\s*:?\s*|\s)(\d{1,2})(?:\s*(?:à|a|-|–)\s*\d{1,2})?\s*(?:personnes?|pers\b\.?|parts?|portions?|convives?|gourmands?)\b/iu', $line, $matches)) {
            return (int) $matches[1];
        }

        if (preg_match('/\b(?:personnes?|portions?|parts?|nombre\s+de\s+personnes)\s*:\s*(\d{1,2})\b/iu', $line, $matches)) {
            return (int) $matches[1];
        }

        return null;
    }

    /**
     * « 20 min », « 1h15 », « 1 heure 30 minutes » : on cherche la première durée lisible.
     */
    private function minutes(string $value): ?int
    {
        if (! preg_match('/\d{1,2}\s*h(?:eures?)?\s*\d{0,2}|\d{1,3}\s*(?:min|mn)/u', $value, $matches)) {
            return null;
        }

        return Duration::parse(preg_replace('/\s*(?:min|mn)$/u', ' min', trim($matches[0])) ?? $matches[0]);
    }

    private function withoutBullet(string $line): string
    {
        return trim(preg_replace(self::BULLET, '', $line) ?? $line);
    }
}
