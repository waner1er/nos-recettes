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
}
