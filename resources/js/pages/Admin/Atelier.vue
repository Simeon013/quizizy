<script setup>
import { Link, router } from '@inertiajs/vue3';
import CadreAdmin from '../../composants/admin/CadreAdmin.vue';

defineProps({
    quiz: { type: Array, required: true },
    brouillons: { type: Number, required: true },
});

const basculer = (q) => router.post(`/admin/quiz/${q.slug}/catalogue`, {}, { preserveScroll: true });
const date = (iso) => new Date(iso).toLocaleDateString('fr-FR', { day: 'numeric', month: 'short', year: 'numeric' });
</script>

<template>
    <CadreAdmin
        titre="Les quiz de l'atelier"
        chapeau="Un quiz publié se joue par son lien. Le mettre au catalogue le range dans l'intercalaire de sa matière, pour tout le monde : relis-le avant."
    >
        <p class="discret chiffres">
            {{ quiz.length }} quiz publié{{ quiz.length > 1 ? 's' : '' }} · {{ brouillons }} brouillon{{ brouillons > 1 ? 's' : '' }} en cours (invisibles ici : ils
            appartiennent à leur auteur).
        </p>

        <ul v-if="quiz.length" class="liste">
            <li v-for="q in quiz" :key="q.id" class="carte" :class="{ 'au-catalogue': q.auCatalogue }">
                <span class="onglet pastille" :style="{ background: q.matiere.onglet }">{{ q.matiere.nom }}</span>
                <div class="corps">
                    <Link :href="`/quiz/${q.slug}`" class="t-carte lien">{{ q.titre }}</Link>
                    <p v-if="q.description" class="discret">{{ q.description }}</p>
                    <p class="discret chiffres meta">
                        par {{ q.auteur ?? 'un compte supprimé' }} · {{ q.questions }} questions · {{ q.parties }} copie{{ q.parties > 1 ? 's' : '' }} ·
                        publié le {{ date(q.le) }}
                    </p>
                </div>
                <div class="action">
                    <span v-if="q.auCatalogue" class="note-verte">Au catalogue</span>
                    <button type="button" class="btn" :class="q.auCatalogue ? 'btn-discret' : 'btn-plein'" @click="basculer(q)">
                        {{ q.auCatalogue ? 'Retirer du catalogue' : 'Mettre au catalogue' }}
                    </button>
                </div>
            </li>
        </ul>
        <p v-else class="adm-vide">Aucun quiz d'atelier publié pour l'instant.</p>
    </CadreAdmin>
</template>

<style scoped>
.liste {
    list-style: none;
    margin: 0;
    padding: 0;
    display: grid;
    gap: 14px;
}
.carte {
    display: grid;
    grid-template-columns: minmax(0, 1fr) auto;
    gap: 10px 16px;
    align-items: start;
    padding: 0 16px 14px;
    border: 2px solid var(--encre);
    border-radius: 12px;
    background: var(--carte);
}
.au-catalogue {
    border-style: dashed;
}
.pastille {
    grid-column: 1 / -1;
    justify-self: start;
    padding: 3px 12px;
    font-size: 13px;
    font-weight: 700;
    border: 0;
    border-bottom: 2px solid var(--encre);
    border-radius: 0 0 10px 10px;
}
.corps {
    display: grid;
    gap: 4px;
    min-width: 0;
}
.meta {
    font-size: 14px;
}
.action {
    display: grid;
    justify-items: end;
    gap: 6px;
}
@media (max-width: 640px) {
    .carte {
        grid-template-columns: minmax(0, 1fr);
    }
    .action {
        justify-items: start;
    }
}
</style>
