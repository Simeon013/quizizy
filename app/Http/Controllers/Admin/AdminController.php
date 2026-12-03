<?php

namespace App\Http\Controllers\Admin;

use App\Admin\Cout;
use App\Admin\Periode;
use App\Http\Controllers\Controller;
use App\Models\Generation;
use App\Models\Participant;
use App\Models\Partie;
use App\Models\Quiz;
use App\Models\Salle;
use App\Models\User;
use App\Support\Onglets;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * L'administration : fréquentation, modération de l'atelier, coût de l'IA, comptes.
 * Réservée aux administrateurs (middleware `admin`). Aucune adresse email en entier,
 * aucun mot de passe, aucun contenu de copie.
 */
class AdminController extends Controller
{
    // ---------- Fréquentation ----------

    public function apercu(Request $request): Response
    {
        $p = Periode::depuis($request);

        $parties = Partie::where('created_at', '>=', $p->debut);
        $terminees = Partie::where('terminee_le', '>=', $p->debut);
        $salles = Salle::where('created_at', '>=', $p->debut);

        $plusJoues = Partie::where('terminee_le', '>=', $p->debut)->whereNotNull('quiz_id')
            ->selectRaw('quiz_id, count(*) as n')->groupBy('quiz_id')->orderByDesc('n')->limit(5)
            ->with('quiz.matiere')->get()
            ->filter(fn ($l) => $l->quiz)
            ->map(fn ($l) => [
                'titre' => $l->quiz->titre,
                'slug' => $l->quiz->slug,
                'onglet' => Onglets::couleur($l->quiz->matiere->onglet),
                'n' => (int) $l->n,
            ])->values();

        return Inertia::render('Admin/Apercu', [
            'periode' => $p->versVue(),
            'chiffres' => [
                'partiesCommencees' => (clone $parties)->count(),
                'partiesTerminees' => (clone $terminees)->count(),
                'terminesInvites' => (clone $terminees)->whereNull('user_id')->count(),
                'joueursComptes' => (clone $terminees)->whereNotNull('user_id')->distinct()->count('user_id'),
                'comptesCrees' => User::where('created_at', '>=', $p->debut)->count(),
                'comptesEnTout' => User::count(),
                'salles' => (clone $salles)->count(),
                'joueursDirect' => Participant::where('created_at', '>=', $p->debut)->count(),
                'quizAtelierPublies' => Quiz::whereNotNull('auteur_id')->where('publie', true)->count(),
                'quizAModerer' => Quiz::whereNotNull('auteur_id')->where('publie', true)->where('au_catalogue', false)->count(),
            ],
            'parJour' => $p->parJour($terminees->pluck('terminee_le')),
            'plusJoues' => $plusJoues,
        ]);
    }

    // ---------- Modération de l'atelier ----------

    public function atelier(): Response
    {
        $quiz = Quiz::whereNotNull('auteur_id')->where('publie', true)
            ->with(['matiere', 'auteur:id,name'])
            ->withCount(['questions', 'parties as parties_terminees' => fn ($q) => $q->whereNotNull('terminee_le')])
            ->orderBy('au_catalogue')->orderByDesc('parties_terminees')->orderByDesc('id')
            ->get();

        return Inertia::render('Admin/Atelier', [
            'quiz' => $quiz->map(fn (Quiz $q) => [
                'id' => $q->id,
                'titre' => $q->titre,
                'slug' => $q->slug,
                'description' => $q->description,
                'matiere' => $q->matiere->resume(),
                'auteur' => $q->auteur?->name,
                'questions' => $q->questions_count,
                'parties' => $q->parties_terminees,
                'auCatalogue' => $q->au_catalogue,
                'le' => $q->updated_at->toIso8601String(),
            ])->all(),
            'brouillons' => Quiz::whereNotNull('auteur_id')->where('publie', false)->count(),
        ]);
    }

    public function catalogue(Quiz $quiz): RedirectResponse
    {
        abort_unless($quiz->auteur_id && $quiz->publie, 404);
        $quiz->update(['au_catalogue' => ! $quiz->au_catalogue]);

        return back()->with('succes', $quiz->au_catalogue
            ? "« {$quiz->titre} » est au catalogue, dans son intercalaire."
            : "« {$quiz->titre} » n'est plus au catalogue : il se joue toujours par son lien.");
    }

    // ---------- Coût de l'IA ----------

    public function ia(Request $request): Response
    {
        $p = Periode::depuis($request);
        $generations = Generation::where('created_at', '>=', $p->debut)->get();

        $cout = fn ($lignes) => $lignes->reduce(function ($total, $g) {
            $c = Cout::estimer($g->modele, (int) $g->jetons_entree, (int) $g->jetons_sortie);

            return $c === null ? $total : ($total ?? 0) + $c;
        });
        $noms = User::whereIn('id', $generations->pluck('user_id')->unique())->pluck('name', 'id');

        return Inertia::render('Admin/Ia', [
            'periode' => $p->versVue(),
            'chiffres' => [
                'generations' => $generations->count(),
                'reussies' => $generations->where('statut', 'reussie')->count(),
                'refusees' => $generations->where('statut', 'refusee')->count(),
                'echouees' => $generations->where('statut', 'echouee')->count(),
                'questions' => (int) $generations->sum('questions'),
                'jetonsEntree' => (int) $generations->sum('jetons_entree'),
                'jetonsSortie' => (int) $generations->sum('jetons_sortie'),
                'cout' => $cout($generations),
                'sansPrix' => $generations->filter(fn ($g) => ! config("eureka.atelier.prix.{$g->modele}"))->pluck('modele')->unique()->values(),
            ],
            'quota' => (int) config('eureka.atelier.generations_par_jour'),
            'redacteur' => config('eureka.atelier.redacteur'),
            'parJour' => $p->parJour($generations->pluck('created_at')),
            'parCompte' => $generations->groupBy('user_id')
                ->map(fn ($lignes, $id) => [
                    'nom' => $noms[$id] ?? 'Compte supprimé',
                    'generations' => $lignes->count(),
                    'questions' => (int) $lignes->sum('questions'),
                    'jetons' => (int) ($lignes->sum('jetons_entree') + $lignes->sum('jetons_sortie')),
                    'cout' => $cout($lignes),
                ])->sortByDesc('jetons')->take(10)->values(),
            'incidents' => $generations->where('statut', '!=', 'reussie')->sortByDesc('created_at')->take(15)
                ->map(fn ($g) => [
                    'statut' => $g->statut,
                    'erreur' => $g->erreur,
                    'nom' => $noms[$g->user_id] ?? 'Compte supprimé',
                    'le' => $g->created_at->toIso8601String(),
                ])->values(),
        ]);
    }

    // ---------- Comptes ----------

    public function comptes(Request $request): Response
    {
        $recherche = Str::limit(trim((string) $request->query('q', '')), 60, '');

        $comptes = User::query()
            ->when($recherche !== '', fn ($q) => $q->where('name', 'like', '%'.addcslashes($recherche, '%_\\').'%'))
            ->withCount([
                'parties as parties_terminees' => fn ($q) => $q->whereNotNull('terminee_le'),
                'quizEcrits as quiz_ecrits',
                'generations',
            ])
            ->withMax('parties as derniere_partie', 'updated_at')
            ->orderByDesc('id')
            ->paginate(30)->withQueryString()
            ->through(fn (User $u) => [
                'id' => $u->id,
                'nom' => $u->name,
                'email' => self::masquer($u->email),
                'admin' => (bool) $u->is_admin,
                'inscrit' => $u->created_at->toIso8601String(),
                'dernierePartie' => $u->derniere_partie ? Carbon::parse($u->derniere_partie)->toIso8601String() : null,
                'parties' => $u->parties_terminees,
                'quiz' => $u->quiz_ecrits,
                'generations' => $u->generations_count,
            ]);

        return Inertia::render('Admin/Comptes', [
            'comptes' => $comptes,
            'recherche' => $recherche,
            'total' => User::count(),
        ]);
    }

    /** « s•••@gmail.com » : de quoi reconnaître un compte sans afficher son adresse. */
    public static function masquer(string $email): string
    {
        [$local, $domaine] = array_pad(explode('@', $email, 2), 2, '');

        return mb_substr($local, 0, 1).'•••@'.$domaine;
    }
}
