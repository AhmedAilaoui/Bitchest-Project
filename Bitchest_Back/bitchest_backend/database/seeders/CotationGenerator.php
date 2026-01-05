<?php

/**
 * Générateur de cotations pour les cryptomonnaies
 * Utilise les noms pour générer des valeurs déterministes mais pseudo-aléatoires
 */

namespace Database\Seeders;

class CotationGenerator
{
    /**
     * Renvoie la valeur de mise sur le marché de la crypto monnaie
     * @param string $cryptoname Le nom de la crypto monnaie
     * @return int
     */
    public static function getFirstCotation(string $cryptoname): int
    {
        return ord(substr($cryptoname, 0, 1)) + rand(0, 10);
    }

    /**
     * Renvoie la variation de cotation de la crypto monnaie sur un jour
     * @param string $cryptoname Le nom de la crypto monnaie
     * @return float
     */
    public static function getCotationFor(string $cryptoname): float
    {
        return ((rand(0, 99) > 40) ? 1 : -1) * ((rand(0, 99) > 49) ? ord(substr($cryptoname, 0, 1)) : ord(substr($cryptoname, -1))) * (rand(1, 10) * .01);
    }
}
