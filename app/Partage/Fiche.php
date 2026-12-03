<?php

namespace App\Partage;

/**
 * Ce qu'un lien montre quand on le colle dans WhatsApp, Facebook ou un SMS :
 * le titre et la description de la page, et ce qui est écrit sur son image.
 */
final readonly class Fiche
{
    public function __construct(
        public string $type,        // accueil | matiere | quiz | rejoindre
        public string $cle,         // slug, ou le type pour une page unique
        public string $titre,       // og:title
        public string $description, // og:description et meta description
        public string $titreImage,  // le grand titre au feutre sur l'image
        public string $note,        // la ligne au stylo vert sous le titre
        public ?string $onglet = null,  // nom de la matière, sur son intercalaire
        public ?string $couleur = null, // couleur de l'intercalaire (App\Support\Onglets)
        public ?string $postit = null,  // le post-it collé à côté de Gribouille
        public string $pose = 'curieux', // curieux | eureka
    ) {}

    /** Tout ce qui se voit sur l'image : s'il change, l'adresse change. */
    public function contenuImage(): array
    {
        return [$this->titreImage, $this->note, $this->onglet, $this->couleur, $this->postit, $this->pose];
    }
}
