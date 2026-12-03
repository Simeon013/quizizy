<?php

namespace App\Partage;

use App\Models\Matiere;
use App\Models\Quiz;
use App\Support\Onglets;

/**
 * Les fiches de partage de chaque page publique, et l'adresse de leur image.
 *
 * L'adresse porte une empreinte du contenu de l'image : un titre modifié
 * change l'adresse, et les réseaux (qui gardent une image par adresse)
 * redemandent la nouvelle. À incrémenter si le dessin change : GABARIT.
 */
class Partage
{
    public const GABARIT = 1;

    public const TYPES = ['accueil', 'matiere', 'quiz', 'rejoindre'];

    public static function accueil(): Fiche
    {
        return new Fiche(
            type: 'accueil',
            cle: 'accueil',
            titre: 'Eurêka · Le quiz qui corrige au stylo vert',
            description: 'Des quiz qui ressemblent à un cahier : le stylo rouge corrige, le stylo vert explique, et tes erreurs reviennent jusqu\'à ce que tu les retiennes.',
            titreImage: 'Le quiz qui corrige au stylo vert',
            note: 'Ici, se tromper fait partie du jeu.',
            postit: 'Gratuit, sans compte pour essayer',
            pose: 'eureka',
        );
    }

    public static function matiere(Matiere $matiere): Fiche
    {
        $quiz = $matiere->quizPublies()->count();

        return new Fiche(
            type: 'matiere',
            cle: $matiere->slug,
            titre: "{$matiere->nom} · Eurêka",
            description: $matiere->description ?: "Les quiz de {$matiere->nom} sur Eurêka : le stylo rouge corrige, le stylo vert explique.",
            titreImage: $matiere->nom,
            note: $matiere->description ?: 'Le stylo rouge corrige, le stylo vert explique.',
            onglet: 'Matière',
            couleur: $matiere->resume()['onglet'],
            postit: $quiz > 1 ? "{$quiz} quiz à faire" : null,
        );
    }

    public static function quiz(Quiz $quiz): Fiche
    {
        $quiz->loadMissing('matiere');
        $questions = min($quiz->questions()->count(), (int) config('eureka.questions_par_partie'));

        return new Fiche(
            type: 'quiz',
            cle: $quiz->slug,
            titre: "{$quiz->titre} · Eurêka",
            description: $quiz->description ?: "Un quiz de {$quiz->matiere->nom} : {$questions} questions, corrigées au stylo vert.",
            titreImage: $quiz->titre,
            note: 'Combien en auras-tu de justes ?',
            onglet: $quiz->matiere->nom,
            couleur: $quiz->matiere->resume()['onglet'],
            postit: $questions > 1 ? "{$questions} questions" : null,
        );
    }

    public static function rejoindre(): Fiche
    {
        return new Fiche(
            type: 'rejoindre',
            cle: 'rejoindre',
            titre: 'Rejoins la partie · Eurêka',
            description: 'Un quiz en direct : entre le code affiché au tableau et ton pseudo, ton téléphone devient ta manette.',
            titreImage: 'Rejoins la partie en direct',
            note: 'Le code est affiché au tableau.',
            onglet: 'En direct',
            couleur: Onglets::couleur('corail'),
            postit: 'Code à 6 chiffres',
            pose: 'eureka',
        );
    }

    /** La fiche d'une image demandée, ou null si elle ne doit pas exister. */
    public static function trouver(string $type, string $cle): ?Fiche
    {
        return match ($type) {
            'accueil' => $cle === 'accueil' ? self::accueil() : null,
            'rejoindre' => $cle === 'rejoindre' ? self::rejoindre() : null,
            'matiere' => ($m = Matiere::where('slug', $cle)->first()) ? self::matiere($m) : null,
            // Un brouillon ne se partage pas : son image n'existe pas.
            'quiz' => ($q = Quiz::where('slug', $cle)->where('publie', true)->first()) ? self::quiz($q) : null,
            default => null,
        };
    }

    public static function empreinte(Fiche $fiche): string
    {
        return substr(sha1(self::GABARIT.'|'.json_encode($fiche->contenuImage())), 0, 10);
    }

    public static function chemin(Fiche $fiche): string
    {
        return "partage/{$fiche->type}/{$fiche->cle}-".self::empreinte($fiche).'.jpg';
    }

    public static function url(Fiche $fiche): string
    {
        return url(self::chemin($fiche));
    }
}
