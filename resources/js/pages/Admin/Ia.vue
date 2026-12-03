<script setup>
import Barres from '../../composants/admin/Barres.vue';
import CadreAdmin from '../../composants/admin/CadreAdmin.vue';

defineProps({
    periode: { type: Object, required: true },
    chiffres: { type: Object, required: true },
    quota: { type: Number, required: true },
    redacteur: { type: String, required: true },
    parJour: { type: Array, required: true },
    parCompte: { type: Array, required: true },
    incidents: { type: Array, required: true },
});

const nb = (n) => n.toLocaleString('fr-FR');
const dollars = (n) =>
    n === null || n === undefined ? '—' : n.toLocaleString('fr-FR', { style: 'currency', currency: 'USD', minimumFractionDigits: 2, maximumFractionDigits: n < 1 ? 3 : 2 });
const STATUTS = { refusee: 'Demande déclinée', echouee: 'Échec' };
const REDACTEURS = { claude: "l'API Claude", factice: 'le rédacteur factice (aucun appel, aucun coût)', aucun: 'personne : la génération est coupée' };
const date = (iso) => new Date(iso).toLocaleString('fr-FR', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' });
</script>

<template>
    <CadreAdmin titre="Le coût de l'IA" :periode="periode">
        <p class="chapeau">
            Les propositions de questions de l'atelier. Rédacteur actuel : {{ REDACTEURS[redacteur] ?? redacteur }}. Chaque compte a droit à
            {{ quota }} propositions par jour, les administrateurs sans limite.
        </p>

        <ul class="adm-chiffres">
            <li class="adm-chiffre">
                <strong class="chiffres">{{ dollars(chiffres.cout) }}</strong>
                <span>coût estimé (prix publics de l'API)</span>
            </li>
            <li class="adm-chiffre">
                <strong class="chiffres">{{ nb(chiffres.generations) }}</strong>
                <span>propositions demandées, {{ nb(chiffres.reussies) }} réussies</span>
            </li>
            <li class="adm-chiffre">
                <strong class="chiffres">{{ nb(chiffres.questions) }}</strong>
                <span>questions proposées au crayon</span>
            </li>
            <li class="adm-chiffre">
                <strong class="chiffres">{{ nb(chiffres.jetonsEntree) }}</strong>
                <span>jetons lus (texte collé, consignes)</span>
            </li>
            <li class="adm-chiffre">
                <strong class="chiffres">{{ nb(chiffres.jetonsSortie) }}</strong>
                <span>jetons écrits (réflexion comprise)</span>
            </li>
            <li class="adm-chiffre">
                <strong class="chiffres">{{ nb(chiffres.refusees + chiffres.echouees) }}</strong>
                <span>déclinées ou en échec</span>
            </li>
        </ul>
        <p v-if="chiffres.sansPrix.length" class="discret">
            Sans prix connu, donc hors estimation : {{ chiffres.sansPrix.join(', ') }} (à ajouter dans <code>config/eureka.php</code>).
        </p>

        <section class="adm-bloc" aria-labelledby="t-jours">
            <h2 id="t-jours" class="t-section">Propositions, jour par jour</h2>
            <Barres :jours="parJour" unite="propositions" />
        </section>

        <section class="adm-bloc" aria-labelledby="t-comptes">
            <h2 id="t-comptes" class="t-section">Les comptes qui en demandent le plus</h2>
            <div v-if="parCompte.length" class="adm-tableau">
                <table>
                    <thead>
                        <tr>
                            <th scope="col">Compte</th>
                            <th scope="col" class="num">Propositions</th>
                            <th scope="col" class="num">Questions</th>
                            <th scope="col" class="num">Jetons</th>
                            <th scope="col" class="num">Coût estimé</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(c, i) in parCompte" :key="i">
                            <th scope="row">{{ c.nom }}</th>
                            <td class="num chiffres">{{ nb(c.generations) }}</td>
                            <td class="num chiffres">{{ nb(c.questions) }}</td>
                            <td class="num chiffres">{{ nb(c.jetons) }}</td>
                            <td class="num chiffres">{{ dollars(c.cout) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <p v-else class="adm-vide">Aucune proposition sur la période.</p>
        </section>

        <section v-if="incidents.length" class="adm-bloc" aria-labelledby="t-incidents">
            <h2 id="t-incidents" class="t-section">Les dernières demandes sans questions</h2>
            <ul class="incidents">
                <li v-for="(x, i) in incidents" :key="i">
                    <span class="discret chiffres">{{ date(x.le) }}</span>
                    <strong>{{ STATUTS[x.statut] ?? x.statut }}</strong> · {{ x.nom }}
                    <span v-if="x.erreur" class="discret">: {{ x.erreur }}</span>
                </li>
            </ul>
        </section>
    </CadreAdmin>
</template>

<style scoped>
.incidents {
    list-style: none;
    margin: 0;
    padding: 0;
    display: grid;
    gap: 8px;
    font-size: 15px;
}
.incidents .chiffres {
    margin-right: 8px;
}
code {
    font-size: 0.9em;
}
</style>
