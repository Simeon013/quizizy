<script setup>
import { Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import CadreAdmin from '../../composants/admin/CadreAdmin.vue';

const props = defineProps({
    comptes: { type: Object, required: true }, // pagination Laravel
    recherche: { type: String, default: '' },
    total: { type: Number, required: true },
});

const q = ref(props.recherche);
const chercher = () => router.get('/admin/comptes', q.value ? { q: q.value } : {}, { preserveState: true });
const date = (iso) => (iso ? new Date(iso).toLocaleDateString('fr-FR', { day: 'numeric', month: 'short', year: 'numeric' }) : '—');
</script>

<template>
    <CadreAdmin
        titre="Les comptes"
        chapeau="De quoi savoir qui utilise Eurêka, sans lire les cahiers : les adresses sont masquées, les copies restent à leurs joueurs."
    >
        <form class="recherche" role="search" @submit.prevent="chercher">
            <label for="q" class="etiquette-champ">Chercher un nom</label>
            <div class="recherche-ligne">
                <input id="q" v-model="q" type="search" class="champ" maxlength="60" autocomplete="off" />
                <button type="submit" class="btn">Chercher</button>
            </div>
        </form>

        <p class="discret chiffres">
            <template v-if="recherche">{{ comptes.total }} compte{{ comptes.total > 1 ? 's' : '' }} pour « {{ recherche }} », </template>
            {{ total }} en tout.
        </p>

        <div v-if="comptes.data.length" class="adm-tableau">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Nom</th>
                        <th scope="col">Adresse</th>
                        <th scope="col">Inscrit le</th>
                        <th scope="col">Dernière partie</th>
                        <th scope="col" class="num">Copies</th>
                        <th scope="col" class="num">Quiz écrits</th>
                        <th scope="col" class="num">Propositions IA</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="c in comptes.data" :key="c.id">
                        <th scope="row">
                            {{ c.nom }}
                            <span v-if="c.admin" class="admin-badge">admin</span>
                        </th>
                        <td class="discret">{{ c.email }}</td>
                        <td class="chiffres">{{ date(c.inscrit) }}</td>
                        <td class="chiffres">{{ date(c.dernierePartie) }}</td>
                        <td class="num chiffres">{{ c.parties }}</td>
                        <td class="num chiffres">{{ c.quiz }}</td>
                        <td class="num chiffres">{{ c.generations }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <p v-else class="adm-vide">Aucun compte ne porte ce nom.</p>

        <nav v-if="comptes.last_page > 1" class="pages" aria-label="Pages">
            <Link v-if="comptes.prev_page_url" :href="comptes.prev_page_url" class="btn btn-discret" preserve-scroll>Page précédente</Link>
            <span class="discret chiffres">Page {{ comptes.current_page }} sur {{ comptes.last_page }}</span>
            <Link v-if="comptes.next_page_url" :href="comptes.next_page_url" class="btn btn-discret" preserve-scroll>Page suivante</Link>
        </nav>
    </CadreAdmin>
</template>

<style scoped>
.recherche {
    display: grid;
    gap: 6px;
    max-width: 460px;
}
.recherche-ligne {
    display: flex;
    gap: 8px;
}
.recherche-ligne .champ {
    flex: 1;
    min-width: 0;
}
.admin-badge {
    margin-left: 6px;
    padding: 1px 8px;
    font-size: 12px;
    font-weight: 700;
    border-radius: 999px;
    background: var(--postit);
    color: var(--encre-fixe);
}
.pages {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 12px;
}
</style>
