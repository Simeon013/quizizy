<?php

namespace App\Support;

use Illuminate\Support\Facades\File;
use InvalidArgumentException;

/**
 * Les images des questions (drapeaux…), rangées dans resources/illustrations.
 *
 * Le navigateur reçoit l'image avant d'avoir répondu : son adresse et son
 * contenu ne doivent pas trahir la réponse. Le fichier source s'appelle
 * « bj.svg » et ses identifiants internes « bj-a » : on publie donc une copie
 * dont le nom est une empreinte et dont les identifiants sont renommés.
 */
class Illustrations
{
    public const DOSSIER_PUBLIC = 'illustrations';

    /** Publie l'image et rend son chemin public (« illustrations/<empreinte>.svg »). */
    public static function publier(string $source): string
    {
        $chemin = resource_path('illustrations/'.$source);
        if (! str_ends_with($source, '.svg') || str_contains($source, '..') || ! is_file($chemin)) {
            throw new InvalidArgumentException("Illustration introuvable : {$source}");
        }

        $svg = self::neutraliser(File::get($chemin));
        $empreinte = substr(sha1($svg), 0, 16);
        $public = self::DOSSIER_PUBLIC.'/'.$empreinte.'.svg';

        $cible = public_path($public);
        if (! is_file($cible)) {
            File::ensureDirectoryExists(dirname($cible));
            File::put($cible, $svg);
        }

        return $public;
    }

    /** Retire tout ce qui nomme le pays : commentaires, titres, identifiants. */
    public static function neutraliser(string $svg): string
    {
        $svg = preg_replace('/<!--.*?-->/s', '', $svg);
        $svg = preg_replace('#<(title|desc|metadata)\b.*?</\1>#s', '', $svg);

        // Identifiants renommés d'après le dessin lui-même : deux drapeaux affichés
        // sur la même page (le corrigé) n'ont pas les mêmes, aucun ne garde son code pays.
        preg_match_all('/\bid="([^"]+)"/', $svg, $trouves);
        $prefixe = 'i'.substr(sha1($svg), 0, 6);
        $table = [];
        foreach (array_unique($trouves[1]) as $n => $id) {
            $table[$id] = $prefixe.'-'.$n;
        }
        $svg = preg_replace_callback('/\b(id="|url\(#|href="#)([^")]+)/', function ($m) use ($table) {
            return $m[1].($table[$m[2]] ?? $m[2]);
        }, $svg);

        return trim(preg_replace('/>\s+</', '><', $svg))."\n";
    }

    public static function url(?string $chemin): ?string
    {
        return $chemin ? '/'.$chemin : null;
    }
}
