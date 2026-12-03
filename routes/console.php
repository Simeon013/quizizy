<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;

/*
 * Donner (ou retirer) l'accès à l'administration. Seul chemin pour le faire :
 * `is_admin` est hors de #[Fillable], aucun formulaire ne peut l'écrire.
 */
Artisan::command('eureka:admin {email} {--retirer : Retirer l\'accès au lieu de le donner}', function (string $email) {
    // L'inscription garde l'adresse telle que tapée : on la cherche sans tenir compte de la casse.
    $user = User::whereRaw('lower(email) = ?', [mb_strtolower(trim($email))])->first();
    if (! $user) {
        $this->error('Aucun compte à cette adresse.');

        return 1;
    }
    $admin = ! $this->option('retirer');
    $user->forceFill(['is_admin' => $admin])->save();
    $this->info($admin ? "{$user->name} a maintenant accès à l'administration (/admin)." : "{$user->name} n'a plus accès à l'administration.");

    return 0;
})->purpose('Donner ou retirer l\'accès à l\'administration');
