<?php

namespace App\Support\RecipeImport;

use DOMDocument;
use Illuminate\Support\Str;

/**
 * Petits outils pour lire le HTML des pages de recettes.
 */
final class Html
{
    /**
     * Charge une page, même mal formée, en UTF-8.
     */
    public static function load(string $html): DOMDocument
    {
        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8"?>'.$html, LIBXML_NONET | LIBXML_NOWARNING | LIBXML_NOERROR);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return $document;
    }

    /**
     * Texte lisible : balises retirées, entités décodées, espaces resserrés.
     */
    public static function text(mixed $value): string
    {
        if (! is_scalar($value)) {
            return '';
        }

        $text = html_entity_decode(strip_tags((string) $value), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return Str::squish(str_replace("\u{00A0}", ' ', $text));
    }
}
