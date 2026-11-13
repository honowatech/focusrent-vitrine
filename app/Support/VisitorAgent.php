<?php

namespace App\Support;

/**
 * Reconnaissance des robots (moteurs, aperçus de liens) d'après l'agent utilisateur :
 * exclus des statistiques de visites et du rapport des recherches.
 */
class VisitorAgent
{
    public static function isBot(?string $agent): bool
    {
        $agent = (string) $agent;

        return $agent === '' || (bool) preg_match('/bot|crawl|spider|slurp|preview|facebookexternalhit|whatsapp|telegram/i', $agent);
    }
}
