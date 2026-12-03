<?php

use App\Http\Controllers\Admin\AdminController;
use App\Models\Generation;
use App\Models\Matiere;
use App\Models\Partie;
use App\Models\Quiz;
use App\Models\User;
use Database\Seeders\ContenuSeeder;
use Inertia\Testing\AssertableInertia as Page;

beforeEach(function () {
    $this->seed(ContenuSeeder::class);
    $this->admin = User::factory()->create(['name' => 'Siméon']);
    $this->admin->forceFill(['is_admin' => true])->save();
});

function quizAtelier(User $auteur, bool $publie = true): Quiz
{
    return Quiz::create([
        'matiere_id' => Matiere::first()->id,
        'auteur_id' => $auteur->id,
        'titre' => 'Les volcans de ma classe',
        'slug' => 'les-volcans-'.Str::lower(Str::random(6)),
        'secondes_par_question' => 20,
        'publie' => $publie,
    ]);
}

it('n\'existe pas pour un invité ni pour un compte ordinaire', function () {
    $this->get('/admin')->assertRedirect('/connexion');

    $joueur = User::factory()->create();
    foreach (['/admin', '/admin/atelier', '/admin/ia', '/admin/comptes'] as $page) {
        $this->actingAs($joueur)->get($page)->assertNotFound();
    }
    $quiz = quizAtelier($joueur);
    $this->actingAs($joueur)->post("/admin/quiz/{$quiz->slug}/catalogue")->assertNotFound();
    expect($quiz->fresh()->au_catalogue)->toBeFalse();
});

it('montre la fréquentation de la période', function () {
    $quiz = Quiz::where('publie', true)->first();
    $this->post("/quiz/{$quiz->slug}/parties"); // une partie d'invité
    Partie::query()->update(['terminee_le' => now()]);

    $this->actingAs($this->admin)->get('/admin?jours=7')->assertOk()->assertInertia(fn (Page $p) => $p
        ->component('Admin/Apercu')
        ->where('periode.jours', 7)
        ->where('chiffres.partiesTerminees', 1)
        ->where('chiffres.terminesInvites', 1)
        ->has('parJour', 7)
        ->where('plusJoues.0.slug', $quiz->slug));
});

it('met un quiz d\'atelier publié au catalogue, et l\'en retire', function () {
    $auteur = User::factory()->create(['name' => 'Awa']);
    $quiz = quizAtelier($auteur);
    $brouillon = quizAtelier($auteur, publie: false);

    $this->actingAs($this->admin)->get('/admin/atelier')->assertInertia(fn (Page $p) => $p
        ->component('Admin/Atelier')
        ->has('quiz', 1)
        ->where('quiz.0.auteur', 'Awa')
        ->where('brouillons', 1));

    $this->post("/admin/quiz/{$quiz->slug}/catalogue")->assertRedirect();
    expect($quiz->fresh()->au_catalogue)->toBeTrue();
    $this->post("/admin/quiz/{$quiz->slug}/catalogue");
    expect($quiz->fresh()->au_catalogue)->toBeFalse();

    // Ni un brouillon, ni le contenu maison (qui n'a pas d'auteur).
    $this->post("/admin/quiz/{$brouillon->slug}/catalogue")->assertNotFound();
    $this->post('/admin/quiz/'.Quiz::whereNull('auteur_id')->first()->slug.'/catalogue')->assertNotFound();
});

it('estime le coût de l\'IA d\'après les jetons', function () {
    $auteur = User::factory()->create(['name' => 'Awa']);
    Generation::create(['user_id' => $auteur->id, 'modele' => 'claude-opus-5-5', 'statut' => 'reussie', 'questions' => 8, 'jetons_entree' => 100_000, 'jetons_sortie' => 50_000]);
    Generation::create(['user_id' => $auteur->id, 'modele' => 'claude-opus-5-5', 'statut' => 'refusee', 'jetons_entree' => 2_000, 'erreur' => 'Demande déclinée.']);
    Generation::create(['user_id' => $auteur->id, 'modele' => 'modele-inconnu', 'statut' => 'reussie', 'questions' => 2, 'jetons_entree' => 10, 'jetons_sortie' => 10]);

    // 100 000 × 4 $ + 50 000 × 20 $, par million, + 2 000 × 4 $ par million = 1,408 $
    $this->actingAs($this->admin)->get('/admin/ia')->assertInertia(fn (Page $p) => $p
        ->component('Admin/Ia')
        ->where('chiffres.generations', 3)
        ->where('chiffres.questions', 10)
        ->where('chiffres.cout', 1.408)
        ->where('chiffres.sansPrix', ['modele-inconnu'])
        ->where('parCompte.0.nom', 'Awa')
        ->where('incidents.0.statut', 'refusee'));
});

it('liste les comptes sans afficher les adresses', function () {
    User::factory()->create(['name' => 'Kofi Mensah', 'email' => 'kofi.mensah@exemple.bj']);

    $reponse = $this->actingAs($this->admin)->get('/admin/comptes?q=kofi');
    $reponse->assertInertia(fn (Page $p) => $p
        ->component('Admin/Comptes')
        ->has('comptes.data', 1)
        ->where('comptes.data.0.nom', 'Kofi Mensah')
        ->where('comptes.data.0.email', 'k•••@exemple.bj'));
    expect($reponse->getContent())->not->toContain('kofi.mensah@');

    // « % » cherché tel quel, pas comme joker.
    $this->get('/admin/comptes?q=%25')->assertInertia(fn (Page $p) => $p->has('comptes.data', 0));
});

it('masque une adresse en gardant sa première lettre et son domaine', function () {
    expect(AdminController::masquer('élodie@mail.fr'))->toBe('é•••@mail.fr');
});

it('montre le lien Admin aux seuls administrateurs', function () {
    $this->actingAs($this->admin)->get('/cahier')->assertInertia(fn (Page $p) => $p->where('utilisateur.admin', true));
    $this->actingAs(User::factory()->create())->get('/cahier')->assertInertia(fn (Page $p) => $p->where('utilisateur.admin', false));
});

it('donne et retire l\'accès par la ligne de commande', function () {
    $user = User::factory()->create(['email' => 'awa@exemple.bj']);

    $this->artisan('eureka:admin', ['email' => 'Awa@Exemple.bj'])->assertSuccessful();
    expect($user->fresh()->is_admin)->toBeTrue();

    $this->artisan('eureka:admin', ['email' => 'awa@exemple.bj', '--retirer' => true])->assertSuccessful();
    expect($user->fresh()->is_admin)->toBeFalse();

    $this->artisan('eureka:admin', ['email' => 'personne@exemple.bj'])->assertFailed();
});
