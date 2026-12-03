<?php

namespace App\Models;

use App\Notifications\LienMotDePasse;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /** Valeur connue dès la création, sans relire la base. */
    protected $attributes = ['is_admin' => false];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
        ];
    }

    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        $this->notify(new LienMotDePasse($token));
    }

    /** @return HasMany<Partie, $this> */
    public function parties(): HasMany
    {
        return $this->hasMany(Partie::class);
    }

    /** Les quiz écrits dans l'atelier. @return HasMany<Quiz, $this> */
    public function quizEcrits(): HasMany
    {
        return $this->hasMany(Quiz::class, 'auteur_id');
    }

    /** @return HasMany<Generation, $this> */
    public function generations(): HasMany
    {
        return $this->hasMany(Generation::class);
    }

    /** @return HasMany<Gommette, $this> */
    public function gommettes(): HasMany
    {
        return $this->hasMany(Gommette::class);
    }
}
