<script setup>
import { Link } from '@inertiajs/vue3';
import Barres from '../../composants/admin/Barres.vue';
import CadreAdmin from '../../composants/admin/CadreAdmin.vue';

defineProps({
    periode: { type: Object, required: true },
    chiffres: { type: Object, required: true },
    parJour: { type: Array, required: true },
    plusJoues: { type: Array, required: true },
});

const nb = (n) => n.toLocaleString('fr-FR');
</script>

<template>
    <CadreAdmin titre="Fréquentation" :periode="periode" chapeau="Qui joue, combien, et à quoi. Les journées sont comptées à l'heure du site.">
        <ul class="adm-chiffres">
            <li class="adm-chiffre">
                <strong class="chiffres">{{ nb(chiffres.partiesTerminees) }}</strong>
                <span>copies rendues, dont {{ nb(chiffres.terminesInvites) }} sans compte</span>
            </li>
            <li class="adm-chiffre">
                <strong class="chiffres">{{ nb(chiffres.partiesCommencees) }}</strong>
                <span>parties commencées</span>
            </li>
            <li class="adm-chiffre">
                <strong class="chiffres">{{ nb(chiffres.joueursComptes) }}</strong>
                <span>comptes qui ont rendu une copie</span>
            </li>
            <li class="adm-chiffre">
                <strong class="chiffres">{{ nb(chiffres.comptesCrees) }}</strong>
                <span>cahiers créés ({{ nb(chiffres.comptesEnTout) }} en tout)</span>
            </li>
            <li class="adm-chiffre">
                <strong class="chiffres">{{ nb(chiffres.salles) }}</strong>
                <span>salles en direct, {{ nb(chiffres.joueursDirect) }} joueurs</span>
            </li>
            <li class="adm-chiffre">
                <strong class="chiffres">{{ nb(chiffres.quizAtelierPublies) }}</strong>
                <span>
                    quiz d'atelier publiés<template v-if="chiffres.quizAModerer">,
                        <Link href="/admin/atelier" class="lien">{{ nb(chiffres.quizAModerer) }} hors catalogue</Link></template>
                </span>
            </li>
        </ul>

        <section class="adm-bloc" aria-labelledby="t-jours">
            <h2 id="t-jours" class="t-section">Copies rendues, jour par jour</h2>
            <Barres :jours="parJour" unite="copies rendues" />
        </section>

        <section class="adm-bloc" aria-labelledby="t-joues">
            <h2 id="t-joues" class="t-section">Les quiz les plus joués</h2>
            <ol v-if="plusJoues.length" class="joues">
                <li v-for="q in plusJoues" :key="q.slug">
                    <span class="adm-puce" :style="{ background: q.onglet }"></span>
                    <Link :href="`/quiz/${q.slug}`" class="lien">{{ q.titre }}</Link>
                    <span class="discret chiffres">{{ nb(q.n) }} copie{{ q.n > 1 ? 's' : '' }}</span>
                </li>
            </ol>
            <p v-else class="adm-vide">Aucune copie rendue sur la période.</p>
        </section>
    </CadreAdmin>
</template>

<style scoped>
.joues {
    margin: 0;
    padding-left: 22px;
    display: grid;
    gap: 8px;
}
.joues li {
    padding-left: 4px;
}
.joues .discret {
    margin-left: 8px;
}
</style>
