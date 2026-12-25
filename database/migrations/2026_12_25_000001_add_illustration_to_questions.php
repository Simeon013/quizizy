<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Une image facultative par question (un drapeau à reconnaître…). On garde le
 * chemin public d'un fichier au nom neutre (empreinte), jamais un nom qui
 * trahirait la réponse.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            $table->string('illustration')->nullable()->after('indice');
            $table->string('illustration_alt')->nullable()->after('illustration');
        });
    }

    public function down(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            $table->dropColumn(['illustration', 'illustration_alt']);
        });
    }
};
