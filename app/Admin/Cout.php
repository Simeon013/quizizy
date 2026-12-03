<?php

namespace App\Admin;

/** Coût estimé d'appels à l'API, d'après les prix de config('eureka.atelier.prix'). */
class Cout
{
    /** En dollars, ou null si le prix du modèle n'est pas connu. */
    public static function estimer(string $modele, int $entree, int $sortie): ?float
    {
        $prix = config("eureka.atelier.prix.{$modele}");
        if (! $prix) {
            return null;
        }

        return round(($entree * $prix[0] + $sortie * $prix[1]) / 1_000_000, 4);
    }
}
