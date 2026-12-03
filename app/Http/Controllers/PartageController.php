<?php

namespace App\Http\Controllers;

use App\Partage\GenerateurPartage;
use App\Partage\Partage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;

/**
 * L'image d'aperçu d'un lien. Dessinée à la première demande, puis écrite
 * dans public/partage au chemin de son adresse : le serveur web la sert
 * ensuite comme un fichier, sans passer par Laravel.
 */
class PartageController extends Controller
{
    public function image(string $type, string $fichier, GenerateurPartage $generateur): Response|RedirectResponse
    {
        abort_unless(preg_match('/^([a-z0-9-]+)-([0-9a-f]{10})\.jpg$/', $fichier, $m), 404);
        [, $cle, $empreinte] = $m;

        $fiche = Partage::trouver($type, $cle);
        abort_unless($fiche, 404);

        // Ancienne ou fausse empreinte : on renvoie vers l'image actuelle, sans rien
        // écrire (sinon, n'importe qui remplirait le disque en variant l'adresse).
        if ($empreinte !== Partage::empreinte($fiche)) {
            return redirect(Partage::url($fiche));
        }

        $jpeg = $generateur->jpeg($fiche);

        $dossier = public_path("partage/{$type}");
        File::ensureDirectoryExists($dossier);
        foreach (File::glob("{$dossier}/{$cle}-*.jpg") as $ancienne) {
            File::delete($ancienne);
        }
        File::put(public_path(Partage::chemin($fiche)), $jpeg);

        return response($jpeg, 200, [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    }
}
