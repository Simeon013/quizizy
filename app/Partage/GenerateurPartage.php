<?php

namespace App\Partage;

use GdImage;

/**
 * Dessine l'image d'aperçu d'un lien (1200 × 630, JPEG) : une page du cahier,
 * le titre au feutre, une note au stylo vert, Gribouille et son post-it.
 *
 * Tout est tracé au double de la taille puis réduit : GD n'adoucit pas les
 * bords des formes, la réduction s'en charge. Polices statiques dans
 * resources/polices (GD ne lit ni le WOFF2 ni les polices variables).
 */
class GenerateurPartage
{
    public const LARGEUR = 1200;

    public const HAUTEUR = 630;

    private const S = 2; // échelle de travail

    private const PAPIER = '#fcfdff';

    private const QUADRILLE = '#dde6f6';

    private const MARGE = '#f1a3a3';

    private const ENCRE = '#1e2b5c';

    private const ROUGE = '#c92a25';

    private const VERT = '#0f7a46';

    private const SURLIGNE = '#f3ff3d';

    private const POSTIT = '#fff27a';

    private GdImage $im;

    public function jpeg(Fiche $fiche): string
    {
        $this->im = imagecreatetruecolor(self::LARGEUR * self::S, self::HAUTEUR * self::S);
        imagealphablending($this->im, true);
        imageantialias($this->im, true);

        $this->papier();
        if ($fiche->onglet) {
            $this->onglet($fiche->onglet, $fiche->couleur ?? '#8CC8FF');
        }
        $basTitre = $this->titre($fiche->titreImage);
        $this->note($fiche->note, $basTitre + 26);
        $this->marque();
        $this->gribouille($fiche->pose);
        if ($fiche->postit) {
            $this->postit($fiche->postit);
        }

        $final = imagecreatetruecolor(self::LARGEUR, self::HAUTEUR);
        imagecopyresampled($final, $this->im, 0, 0, 0, 0, self::LARGEUR, self::HAUTEUR, self::LARGEUR * self::S, self::HAUTEUR * self::S);
        ob_start();
        imagejpeg($final, null, 86);

        return (string) ob_get_clean();
    }

    // ── La page ──────────────────────────────────────────────────────────

    private function papier(): void
    {
        imagefill($this->im, 0, 0, $this->c(self::PAPIER));
        $ligne = $this->c(self::QUADRILLE);
        for ($x = 30; $x < self::LARGEUR; $x += 30) {
            $this->rect($x, 0, 1.2, self::HAUTEUR, $ligne);
        }
        for ($y = 30; $y < self::HAUTEUR; $y += 30) {
            $this->rect(0, $y, self::LARGEUR, 1.2, $ligne);
        }
        // La marge rouge du cahier, et les trous de la reliure.
        $this->rect(108, 0, 2.5, self::HAUTEUR, $this->c(self::MARGE));
        foreach ([135, 315, 495] as $y) {
            $this->disque(52, $y + 1.5, 15, $this->c('#d9dfeb'));
            $this->disque(52, $y, 14, $this->c('#eef1f7'));
        }
    }

    private function onglet(string $texte, string $couleur): void
    {
        $taille = 24;
        $largeur = $this->largeurTexte($texte, 'AtkinsonHyperlegible-Bold', $taille) + 48;
        $x = 150;
        // Un intercalaire qui dépasse du haut de la page, coins du bas arrondis.
        $this->rect($x, 0, $largeur, 52, $this->c($couleur));
        $this->disque($x + 12, 52, 12, $this->c($couleur));
        $this->disque($x + $largeur - 12, 52, 12, $this->c($couleur));
        $this->rect($x + 12, 52, $largeur - 24, 12, $this->c($couleur));
        $this->texte($texte, 'AtkinsonHyperlegible-Bold', $taille, $x + 24, 44, self::ENCRE);
    }

    /** Le titre au feutre, le plus grand qui tienne en trois lignes. Rend le bas du titre. */
    private function titre(string $titre): float
    {
        $largeurMax = 610;
        foreach ([76, 68, 60, 54, 48, 42] as $taille) {
            $lignes = $this->couper($titre, 'PermanentMarker', $taille, $largeurMax);
            if (count($lignes) <= 3) {
                break;
            }
        }
        if (count($lignes) > 3) {
            // Trop long même en petit : on coupe, et les points de suspension le disent.
            $lignes = array_slice($lignes, 0, 3);
            $fin = rtrim($lignes[2], " :;,.\u{00A0}");
            while ($this->largeurTexte("{$fin}…", 'PermanentMarker', $taille) > $largeurMax && str_contains($fin, ' ')) {
                $fin = rtrim(substr($fin, 0, strrpos($fin, ' ')), " :;,.\u{00A0}");
            }
            $lignes[2] = "{$fin}…";
        }
        $interligne = $taille * 1.18;
        $hauteurBloc = count($lignes) * $interligne;
        // Centré dans la hauteur utile, un peu plus haut que le milieu.
        $y = max(110, 290 - $hauteurBloc / 2) + $taille;

        // Le surligneur sur la dernière ligne, posé avant l'encre.
        $derniere = end($lignes);
        $l = $this->largeurTexte($derniere, 'PermanentMarker', $taille);
        $yb = $y + (count($lignes) - 1) * $interligne;
        $this->surligne(146, $yb - $taille * 0.42, $l + 12, $taille * 0.5);

        foreach ($lignes as $i => $ligne) {
            $this->texte($ligne, 'PermanentMarker', $taille, 150, $y + $i * $interligne, self::ENCRE);
        }

        return $yb + $taille * 0.3;
    }

    private function note(string $note, float $y): void
    {
        $lignes = array_slice($this->couper($note, 'Caveat-Bold', 40, 600), 0, 2);
        foreach ($lignes as $i => $ligne) {
            $this->texte($ligne, 'Caveat-Bold', 40, 152, $y + 38 + $i * 44, self::VERT);
        }
    }

    private function marque(): void
    {
        $l = $this->largeurTexte('Eurêka', 'PermanentMarker', 34);
        $this->surligne(146, 566, $l + 10, 20);
        $this->texte('Eurêka', 'PermanentMarker', 34, 150, 584, self::ENCRE);
    }

    private function surligne(float $x, float $y, float $l, float $h): void
    {
        $jaune = $this->c(self::SURLIGNE, 40);
        // Un trait de surligneur : légèrement penché, bouts biseautés.
        imagefilledpolygon($this->im, $this->pts([
            $x + 4, $y + 2, $x + $l, $y - 1, $x + $l - 4, $y + $h, $x, $y + $h + 2,
        ]), $jaune);
    }

    private function postit(string $texte): void
    {
        $cx = 990;
        $cy = 548;
        $l = 270;
        $h = 104;
        $angle = -4.0;
        $coins = fn (float $dx, float $dy) => $this->tourner($cx + $dx, $cy + $dy, $cx, $cy, $angle);
        $forme = fn (float $d) => array_merge(
            $coins(-$l / 2 + $d, -$h / 2 + $d), $coins($l / 2 + $d, -$h / 2 + $d),
            $coins($l / 2 + $d, $h / 2 + $d), $coins(-$l / 2 + $d, $h / 2 + $d),
        );
        imagefilledpolygon($this->im, $this->pts($forme(5)), $this->c(self::ENCRE, 112));
        imagefilledpolygon($this->im, $this->pts($forme(0)), $this->c(self::POSTIT));
        // La bande collante, un peu plus foncée.
        imagefilledpolygon($this->im, $this->pts(array_merge(
            $coins(-$l / 2, -$h / 2), $coins($l / 2, -$h / 2), $coins($l / 2, -$h / 2 + 16), $coins(-$l / 2, -$h / 2 + 16),
        )), $this->c('#f2e05e', 60));

        $taille = 36;
        $lignes = array_slice($this->couper($texte, 'Caveat-Bold', $taille, $l - 36), 0, 2);
        if (count($lignes) > 1) {
            $taille = 31;
            $lignes = array_slice($this->couper($texte, 'Caveat-Bold', $taille, $l - 30), 0, 2);
        }
        $interligne = $taille * 1.1;
        $y0 = -($interligne * (count($lignes) - 1)) / 2 + $taille * 0.34 + 6;
        foreach ($lignes as $i => $ligne) {
            $lt = $this->largeurTexte($ligne, 'Caveat-Bold', $taille);
            [$x, $y] = $coins(-$lt / 2, $y0 + $i * $interligne);
            $this->texte($ligne, 'Caveat-Bold', $taille, $x, $y, self::ENCRE, $angle);
        }
    }

    // ── Gribouille (même géométrie que lib/gribouille.js, repère 120 × 130) ──

    private function gribouille(string $pose): void
    {
        $k = 3.25;
        $ox = 785;
        $oy = 70;
        $p = fn (float $x, float $y) => [$ox + $x * $k, $oy + $y * $k];
        $encre = $this->c(self::ENCRE);
        $blanc = $this->c('#ffffff');
        $eureka = $pose === 'eureka';

        $f = $eureka
            ? [61, 12, 61, 30, 61, 30, 61, 46, 61, 62, 61, 62, 61, 86]
            : [34, 44, 30, 14, 90, 8, 88, 42, 87, 62, 62, 62, 61, 86];
        $epaisseur = 13 * $k;
        $this->courbe($p($f[0], $f[1]), $p($f[2], $f[3]), $p($f[4], $f[5]), $p($f[6], $f[7]), $epaisseur, $encre);
        $this->courbe($p($f[6], $f[7]), $p($f[8], $f[9]), $p($f[10], $f[11]), $p($f[12], $f[13]), $epaisseur, $encre);
        [$x, $y] = $p(61, 110);
        $this->disque($x, $y, 9 * $k, $encre);

        $yeux = $eureka ? [[52, 27], [70, 27]] : [[52, 31], [70, 30]];
        foreach ($yeux as [$ex, $ey]) {
            [$x, $y] = $p($ex, $ey);
            $this->disque($x, $y, (6.6 + 1.3) * $k, $encre);
            $this->disque($x, $y, (6.6 - 1.3) * $k, $blanc);
            if ($eureka) {
                // Les yeux rieurs : un petit arc, comme un sourire à l'envers.
                $this->courbe($p($ex - 3.6, $ey + 1.6), $p($ex - 1.2, $ey - 2.4), $p($ex + 1.2, $ey - 2.4), $p($ex + 3.6, $ey + 1.6), 2.4 * $k, $encre);
            } else {
                [$x, $y] = $p($ex + 1, $ey - 2);
                $this->disque($x, $y, 2.7 * $k, $encre);
            }
        }

        if ($eureka) {
            // Le sourire, blanc sur le trait, et l'éclat du déclic.
            $this->courbe($p(56, 40), $p(59.3, 44), $p(62.7, 44), $p(66, 40), 2.6 * $k, $blanc);
            $rouge = $this->c(self::ROUGE);
            foreach ([[96, 18, 106, 10], [100, 32, 112, 32], [22, 18, 12, 10], [18, 32, 6, 32]] as [$a, $b, $c, $d]) {
                $this->segment($p($a, $b), $p($c, $d), 3 * $k, $rouge);
            }
        }
    }

    // ── Outils de dessin (coordonnées en pixels de l'image finale) ───────

    private function c(string $hex, int $alpha = 0): int
    {
        [$r, $g, $b] = sscanf($hex, '#%02x%02x%02x');

        return imagecolorallocatealpha($this->im, $r, $g, $b, $alpha);
    }

    private function rect(float $x, float $y, float $l, float $h, int $couleur): void
    {
        $s = self::S;
        imagefilledrectangle($this->im, (int) round($x * $s), (int) round($y * $s), (int) round(($x + $l) * $s) - 1, (int) round(($y + $h) * $s) - 1, $couleur);
    }

    private function disque(float $x, float $y, float $r, int $couleur): void
    {
        $s = self::S;
        $d = max(1, (int) round(2 * $r * $s));
        imagefilledellipse($this->im, (int) round($x * $s), (int) round($y * $s), $d, $d, $couleur);
    }

    /** Un trait épais le long d'une courbe de Bézier cubique, posé disque après disque. */
    private function courbe(array $a, array $b, array $c, array $d, float $epaisseur, int $couleur): void
    {
        $longueur = hypot($b[0] - $a[0], $b[1] - $a[1]) + hypot($c[0] - $b[0], $c[1] - $b[1]) + hypot($d[0] - $c[0], $d[1] - $c[1]);
        $pas = max(8, (int) ceil($longueur * self::S / 1.5));
        for ($i = 0; $i <= $pas; $i++) {
            $t = $i / $pas;
            $u = 1 - $t;
            $x = $u ** 3 * $a[0] + 3 * $u * $u * $t * $b[0] + 3 * $u * $t * $t * $c[0] + $t ** 3 * $d[0];
            $y = $u ** 3 * $a[1] + 3 * $u * $u * $t * $b[1] + 3 * $u * $t * $t * $c[1] + $t ** 3 * $d[1];
            $this->disque($x, $y, $epaisseur / 2, $couleur);
        }
    }

    private function segment(array $a, array $b, float $epaisseur, int $couleur): void
    {
        $this->courbe($a, $a, $b, $b, $epaisseur, $couleur);
    }

    private function tourner(float $x, float $y, float $cx, float $cy, float $degres): array
    {
        // Sens de GD : un angle positif tourne vers le haut (sens trigonométrique, y vers le bas).
        $a = deg2rad(-$degres);
        $dx = $x - $cx;
        $dy = $y - $cy;

        return [$cx + $dx * cos($a) - $dy * sin($a), $cy + $dx * sin($a) + $dy * cos($a)];
    }

    private function pts(array $points): array
    {
        return array_map(fn ($v) => (int) round($v * self::S), $points);
    }

    private function police(string $nom): string
    {
        return resource_path("polices/{$nom}.ttf");
    }

    /** Taille en pixels ; GD attend des points (1 px = 0,75 pt). */
    private function texte(string $texte, string $police, float $px, float $x, float $y, string $couleur, float $angle = 0): void
    {
        $s = self::S;
        imagettftext($this->im, $px * 0.75 * $s, $angle, (int) round($x * $s), (int) round($y * $s), $this->c($couleur), $this->police($police), $texte);
    }

    private function largeurTexte(string $texte, string $police, float $px): float
    {
        $boite = imagettfbbox($px * 0.75, 0, $this->police($police), $texte);

        return $boite[2] - $boite[0];
    }

    /** @return list<string> */
    private function couper(string $texte, string $police, float $px, float $largeur): array
    {
        $lignes = [];
        $courante = '';
        // L'espace avant « ? ! : ; » est insécable : le signe ne part jamais seul à la ligne.
        $texte = preg_replace('/ +([?!:;])/u', "\u{00A0}$1", trim($texte));
        foreach (preg_split('/ +/u', $texte) as $mot) {
            $essai = $courante === '' ? $mot : "{$courante} {$mot}";
            if ($courante !== '' && $this->largeurTexte($essai, $police, $px) > $largeur) {
                $lignes[] = $courante;
                $courante = $mot;
            } else {
                $courante = $essai;
            }
        }
        if ($courante !== '') {
            $lignes[] = $courante;
        }

        return $lignes;
    }
}
