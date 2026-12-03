<?php

namespace App\Support\RecipeImport;

use Illuminate\Support\Str;

/**
 * Recolle les lignes qu'une page imprimée coupe en plusieurs morceaux (texte lu sur une photo) :
 * « 1 génoise de / 28 x 18 cm environ » redevient une seule ligne, une étape écrite
 * sur six lignes redevient une seule phrase. Les lignes vides entre deux paragraphes restent.
 */
class WrappedLines
{
    /**
     * Petits mots après lesquels une ligne ne peut pas s'arrêter.
     *
     * @var list<string>
     */
    private const array LINKING_WORDS = [
        'de', 'des', 'du', "d'", 'la', 'le', 'les', "l'", 'un', 'une', 'à', 'au', 'aux',
        'en', 'et', 'ou', 'sur', 'sous', 'pour', 'avec', 'dans', 'par', 'puis', 'qui', 'que',
    ];

    public static function join(string $text): string
    {
        $lines = [];
        $blankSincePrevious = false;

        foreach (preg_split('/\R/u', $text) ?: [] as $rawLine) {
            $line = self::withoutOcrNoise($rawLine);

            if ($line === '' || ! self::hasARealWord($line)) {
                $blankSincePrevious = $lines !== [];

                continue;
            }

            if ($lines !== [] && self::continues(end($lines), $line)) {
                $lines[array_key_last($lines)] = self::glue(end($lines), $line);
            } else {
                if ($blankSincePrevious) {
                    $lines[] = '';
                }

                $lines[] = $line;
            }

            $blankSincePrevious = false;
        }

        return implode("\n", $lines);
    }

    /**
     * La ligne suivante continue-t-elle la précédente ?
     */
    private static function continues(string $previous, string $line): bool
    {
        if ($previous === '') {
            return false;
        }

        $lastWord = mb_strtolower((string) Str::afterLast($previous, ' '));

        return str_ends_with($previous, '-')
            || str_ends_with($previous, ',')
            || in_array($lastWord, self::LINKING_WORDS, true)
            || (bool) preg_match('/^\p{Ll}/u', $line)
            // « (page 86) » complète l'ingrédient d'au-dessus.
            || (bool) preg_match('/^\([^()]*\)[.,]?$/u', $line)
            // « POUR 12 » / « PERSONNES » : les portions écrites sur deux lignes.
            || (preg_match('/\bpour\s+\d{1,2}$/iu', $previous) && preg_match('/^(?:personnes?|parts?|portions?)\b/iu', $line));
    }

    /**
     * Une ligne sans aucun mot de 4 lettres (« + œr sr ! ») est un dessin ou un bord de page mal lu.
     */
    private static function hasARealWord(string $line): bool
    {
        return (bool) preg_match('/\p{L}{4,}/u', $line) || PlainTextRecipeParser::looksLikeIngredient($line);
    }

    /**
     * Colle deux morceaux ; un mot coupé par un tiret (« pâtis- / serie ») est ressoudé.
     */
    private static function glue(string $previous, string $line): string
    {
        if (preg_match('/\p{L}-$/u', $previous)) {
            return mb_substr($previous, 0, -1).$line;
        }

        return "{$previous} {$line}";
    }

    /**
     * Retire les traits et symboles que la lecture d'une photo met parfois en début de ligne
     * (bord de cadre, puce dessinée, parenthèse devant une quantité).
     */
    private static function withoutOcrNoise(string $line): string
    {
        $line = Str::squish(str_replace("\u{00A0}", ' ', $line));

        return trim(preg_replace(['/^(?:[|¦©®°~_\\\\\/]\s*)+/u', '/^[()]\s+(?=\d)/u'], '', $line) ?? $line);
    }
}
