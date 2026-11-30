<?php

namespace App\Support;

/**
 * Conversion entre une durée en minutes et son écriture « à la française » (« 1 h 30 »).
 */
final class Duration
{
    /**
     * Formate une durée : « 20 min », « 1 h », « 1 h 30 ».
     */
    public static function format(int $minutes): string
    {
        $hours = intdiv($minutes, 60);
        $rest = $minutes % 60;

        if ($hours === 0) {
            return "{$rest} min";
        }

        return $rest === 0 ? "{$hours} h" : sprintf('%d h %02d', $hours, $rest);
    }

    /**
     * Lit une durée saisie librement : « 45 », « 30 min », « 1 h », « 1h30 », « 2 heures ».
     * Renvoie null si la saisie n'est pas comprise.
     */
    public static function parse(string $value): ?int
    {
        $normalized = mb_strtolower(trim($value));

        if (preg_match('/^(\d{1,3})\s*(?:min|mn|minutes?)?$/u', $normalized, $matches)) {
            return (int) $matches[1];
        }

        if (preg_match('/^(\d{1,2})\s*(?:h|heures?)\s*(?:(\d{1,2})\s*(?:min|mn|minutes?)?)?$/u', $normalized, $matches)) {
            return (int) $matches[1] * 60 + (int) ($matches[2] ?? 0);
        }

        return null;
    }

    /**
     * Lit une durée au format ISO 8601 des sites de recettes : « PT1H15M », « PT45M », « P0DT2H ».
     * Renvoie null si le format n'est pas reconnu ou si la durée est nulle.
     */
    public static function fromIso8601(string $value): ?int
    {
        if (! preg_match('/^P(?:(\d+)D)?(?:T(?:(\d+)H)?(?:(\d+)M)?(?:\d+(?:\.\d+)?S)?)?$/i', trim($value), $matches)) {
            return null;
        }

        $minutes = (int) ($matches[1] ?? 0) * 1440 + (int) ($matches[2] ?? 0) * 60 + (int) ($matches[3] ?? 0);

        return $minutes > 0 ? $minutes : null;
    }
}
