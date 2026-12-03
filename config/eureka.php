<?php

return [
    // Fuseau des journées (série de jours) : celui du joueur principal.
    'fuseau' => env('EUREKA_FUSEAU', 'Africa/Porto-Novo'),

    // Nombre de questions au plus par partie.
    'questions_par_partie' => 10,

    // Secondes par question en révision (« À revoir »).
    'secondes_revision' => 30,

    // L'atelier : création de quiz assistée par IA.
    'atelier' => [
        // claude | factice (tests, sans appel réseau) | aucun (génération désactivée, écriture à la main seulement)
        'redacteur' => env('EUREKA_REDACTEUR', env('ANTHROPIC_API_KEY') ? 'claude' : 'aucun'),
        'cle_api' => env('ANTHROPIC_API_KEY'),
        'modele' => env('EUREKA_MODELE', 'claude-opus-5-5'),
        // Effort de réflexion : la justesse des faits compte plus que la vitesse.
        'effort' => env('EUREKA_EFFORT', 'high'),
        // Générations par compte et par jour (chaque appel coûte) ; les administrateurs n'ont pas de limite.
        'generations_par_jour' => (int) env('EUREKA_GENERATIONS_PAR_JOUR', 5),
        'source_max' => 12000,
        // Prix publics de l'API, en dollars par million de jetons [entrée, sortie], relevés
        // le 3/12/2026. Servent à estimer le coût dans l'administration ; un modèle absent
        // de la liste n'a pas d'estimation. À revoir si les prix changent.
        'prix' => [
            'claude-opus-5-5' => [4.0, 20.0],
            'claude-opus-5' => [5.0, 25.0],
            'claude-opus-4-8' => [5.0, 25.0],
            'claude-sonnet-5-5' => [2.0, 10.0],
            'claude-haiku-5-5' => [0.10, 0.50],
        ],
    ],
];
