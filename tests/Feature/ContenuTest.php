<?php

use App\Models\Question;
use App\Models\Quiz;
use App\Support\Illustrations;
use Database\Seeders\ContenuSeeder;

beforeEach(fn () => $this->seed(ContenuSeeder::class));

it('donne à chaque question une seule bonne réponse, une explication et un indice', function () {
    $questions = Question::with('choix')->get();
    expect($questions->count())->toBeGreaterThan(900);

    foreach ($questions as $q) {
        $textes = $q->choix->pluck('texte');
        expect($q->choix->where('juste', true))->toHaveCount(1, "« {$q->enonce} »")
            ->and($textes->unique()->count())->toBe($textes->count(), "« {$q->enonce} »")
            ->and($q->explication)->not->toBeEmpty()
            ->and($q->indice)->not->toBeEmpty();

        // Quatre choix, ou un « vrai ou faux » à deux choix.
        if ($q->choix->count() === 2) {
            expect($textes->sort()->values()->all())->toBe(['Faux', 'Vrai'], "« {$q->enonce} »");
        } else {
            expect($q->choix)->toHaveCount(4, "« {$q->enonce} »");
        }
    }
});

it('donne dix questions à chaque quiz du catalogue, sans énoncé en double', function () {
    foreach (Quiz::with('questions')->get() as $quiz) {
        expect($quiz->questions)->toHaveCount(10, $quiz->titre);
        // Deux énoncés identiques ne se distinguent que par leur image (« À quel pays… ce drapeau ? »).
        $cles = $quiz->questions->map(fn ($q) => $q->enonce.'|'.$q->illustration);
        expect($cles->unique()->count())->toBe(10, $quiz->titre);
    }
});

it('ne laisse pas une image trahir la réponse', function () {
    $avecImage = Question::whereNotNull('illustration')->get();
    expect($avecImage)->not->toBeEmpty();

    foreach ($avecImage as $q) {
        expect($q->illustration)->toMatch('#^illustrations/[0-9a-f]{16}\.svg$#');
        $svg = file_get_contents(public_path($q->illustration));
        expect($svg)->not->toContain('flag-icons')
            ->and($q->illustration_alt)->not->toBeEmpty();
        $juste = mb_strtolower($q->choix()->where('juste', true)->value('texte'));
        expect(mb_strtolower((string) $q->illustration_alt))->not->toContain($juste);
    }
});

it('renomme les identifiants d\'un drapeau', function () {
    $svg = Illustrations::neutraliser('<svg id="flag-icons-bj"><clipPath id="bj-a"/><g clip-path="url(#bj-a)"/><use href="#bj-a"/></svg>');
    expect($svg)->not->toContain('bj')->and($svg)->toContain('url(#i');
});

it('peut être rejoué sans doublon', function () {
    $quiz = Quiz::count();
    $questions = Question::count();
    $this->seed(ContenuSeeder::class);
    expect(Quiz::count())->toBe($quiz)->and(Question::count())->toBe($questions);
});

it('ne remplace pas les questions d\'un quiz déjà joué', function () {
    $id = demarrerPartie();
    repondre($id);
    $avant = Question::where('quiz_id', Quiz::where('slug', 'le-corps-humain')->value('id'))->pluck('id')->all();

    $this->seed(ContenuSeeder::class);

    expect(Question::where('quiz_id', Quiz::where('slug', 'le-corps-humain')->value('id'))->pluck('id')->all())->toBe($avant);
});
