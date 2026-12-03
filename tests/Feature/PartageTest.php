<?php

use App\Models\Matiere;
use App\Models\Quiz;
use App\Partage\Partage;
use Database\Seeders\ContenuSeeder;
use Illuminate\Support\Facades\File;

beforeEach(function () {
    $this->seed(ContenuSeeder::class);
    File::deleteDirectory(public_path('partage'));
});

afterEach(fn () => File::deleteDirectory(public_path('partage')));

it('dessine l\'image d\'un quiz, puis la garde en fichier', function () {
    $fiche = Partage::quiz(Quiz::where('publie', true)->first());

    $reponse = $this->get('/'.Partage::chemin($fiche))->assertOk()->assertHeader('Content-Type', 'image/jpeg');

    [$largeur, $hauteur] = getimagesizefromstring($reponse->getContent());
    expect([$largeur, $hauteur])->toBe([1200, 630])
        ->and(File::exists(public_path(Partage::chemin($fiche))))->toBeTrue();
});

it('dessine les images des pages fixes et des matières', function () {
    foreach ([Partage::accueil(), Partage::rejoindre(), Partage::matiere(Matiere::first())] as $fiche) {
        $this->get('/'.Partage::chemin($fiche))->assertOk();
    }
});

it('renvoie une empreinte périmée vers l\'image actuelle, sans rien écrire', function () {
    $fiche = Partage::accueil();

    $this->get('/partage/accueil/accueil-0000000000.jpg')->assertRedirect(Partage::url($fiche));
    expect(File::exists(public_path('partage')))->toBeFalse();
});

it('change d\'adresse quand le titre change, et efface l\'ancienne image', function () {
    $quiz = Quiz::where('publie', true)->first();
    $avant = Partage::chemin(Partage::quiz($quiz));
    $this->get('/'.$avant)->assertOk();

    $quiz->update(['titre' => 'Un tout autre titre']);
    $apres = Partage::chemin(Partage::quiz($quiz));

    expect($apres)->not->toBe($avant);
    $this->get('/'.$apres)->assertOk();
    expect(File::exists(public_path($avant)))->toBeFalse();
});

it('ne dessine rien pour un brouillon ni pour un quiz inconnu', function () {
    $quiz = Quiz::where('publie', true)->first();
    $fiche = Partage::quiz($quiz);
    $quiz->update(['publie' => false]);

    $this->get('/'.Partage::chemin($fiche))->assertNotFound();
    $this->get('/partage/quiz/inconnu-0123456789.jpg')->assertNotFound();
    $this->get('/partage/autre/accueil-0123456789.jpg')->assertNotFound();
});

it('annonce titre, description et image dans le HTML de la page', function () {
    $quiz = Quiz::where('publie', true)->first();
    $fiche = Partage::quiz($quiz);

    $this->get("/quiz/{$quiz->slug}")->assertOk()
        ->assertSee('<meta property="og:title" content="'.e($fiche->titre).'">', false)
        ->assertSee('<meta property="og:image" content="'.Partage::url($fiche).'">', false)
        ->assertSee('summary_large_image', false);

    $this->get('/rejoindre')->assertSee(Partage::url(Partage::rejoindre()), false);
    $this->get('/')->assertSee(Partage::url(Partage::accueil()), false);
});
