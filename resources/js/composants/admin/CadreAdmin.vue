<script setup>
/**
 * Le cadre des pages d'administration : un classeur à intercalaires
 * (une couleur par rubrique, liste fermée des onglets) et le choix de la période.
 */
import { Head, Link, router, usePage } from '@inertiajs/vue3';

const props = defineProps({
    titre: { type: String, required: true },
    chapeau: { type: String, default: '' },
    periode: { type: Object, default: null }, // { jours, choix }
});

const RUBRIQUES = [
    { href: '/admin', texte: 'Fréquentation', couleur: '#8CC8FF' },
    { href: '/admin/atelier', texte: 'Atelier', couleur: '#B9F5C9' },
    { href: '/admin/ia', texte: "Coût de l'IA", court: 'IA', couleur: '#FFE27A' },
    { href: '/admin/comptes', texte: 'Comptes', couleur: '#E4C8FF' },
];
const page = usePage();
const chemin = () => page.url.split('?')[0];

const choisir = (jours) => router.get(chemin(), { jours }, { preserveScroll: true, preserveState: true });
</script>

<template>
    <Head :title="`${titre} · Administration`" />
    <section class="page admin">
        <nav class="adm-onglets" aria-label="Rubriques de l'administration">
            <Link
                v-for="r in RUBRIQUES"
                :key="r.href"
                :href="r.href"
                class="onglet adm-onglet"
                :class="{ 'adm-onglet-actif': chemin() === r.href }"
                :style="{ background: r.couleur }"
                :aria-current="chemin() === r.href ? 'page' : undefined"
                :aria-label="r.court ? r.texte : undefined"
            ><template v-if="r.court"><span class="adm-long">{{ r.texte }}</span><span class="adm-court" aria-hidden="true">{{ r.court }}</span></template
                ><template v-else>{{ r.texte }}</template></Link>
        </nav>
        <div class="feuille adm-feuille">
            <header class="adm-tete">
                <div>
                    <p class="surtitre">Administration</p>
                    <h1 class="t-page">{{ titre }}</h1>
                    <p v-if="chapeau" class="chapeau">{{ chapeau }}</p>
                </div>
                <div v-if="periode" class="adm-periode" role="group" aria-label="Période">
                    <button
                        v-for="j in periode.choix"
                        :key="j"
                        type="button"
                        class="btn"
                        :class="j === periode.jours ? 'btn-plein' : 'btn-discret'"
                        :aria-pressed="j === periode.jours"
                        @click="choisir(j)"
                    >{{ j }} jours</button>
                </div>
            </header>
            <slot />
        </div>
    </section>
</template>

<style>
/* Commun à toutes les pages d'administration. */
.admin {
    padding-block: 34px 0;
}
.adm-onglets {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    padding-inline: 14px;
}
.adm-onglet {
    padding: 8px 16px 6px;
    font-weight: 700;
    font-size: 15px;
    text-decoration: none;
    transform: translateY(6px);
    transition: transform 0.15s ease;
}
.adm-court {
    display: none;
}
/* Sur téléphone, les quatre intercalaires tiennent sur une ligne, comme dans un vrai classeur. */
@media (max-width: 520px) {
    .adm-onglets {
        flex-wrap: nowrap;
        gap: 4px;
        padding-inline: 4px;
    }
    .adm-onglet {
        padding: 7px 10px 5px;
        font-size: 13px;
    }
    .adm-long {
        display: none;
    }
    .adm-court {
        display: inline;
    }
}
.adm-onglet:hover,
.adm-onglet-actif {
    transform: none;
}
.adm-onglet-actif {
    text-decoration: underline;
    text-decoration-thickness: 2px;
    text-underline-offset: 4px;
}
.adm-feuille {
    position: relative;
    display: grid;
    gap: 28px;
    padding: clamp(16px, 3vw, 32px);
}
.adm-tete {
    display: flex;
    flex-wrap: wrap;
    align-items: flex-end;
    justify-content: space-between;
    gap: 16px;
}
.adm-tete > div:first-child {
    display: grid;
    gap: 8px;
}
.adm-periode {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}
.adm-chiffres {
    list-style: none;
    margin: 0;
    padding: 0;
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(min(100%, 170px), 1fr));
    gap: 14px;
}
.adm-chiffre {
    display: grid;
    gap: 2px;
    padding: 12px 14px;
    border: 2px solid var(--encre);
    border-radius: 12px;
    background: var(--carte);
}
.adm-chiffre strong {
    font-family: var(--font-feutre);
    font-weight: 400;
    font-size: 30px;
    line-height: 1.1;
}
.adm-chiffre span {
    font-size: 14px;
    color: var(--graphite);
}
.adm-bloc {
    display: grid;
    gap: 12px;
}
.adm-tableau {
    overflow-x: auto;
}
.adm-tableau table {
    width: 100%;
    border-collapse: collapse;
    font-size: 15px;
}
.adm-tableau th,
.adm-tableau td {
    text-align: left;
    padding: 9px 8px;
    border-bottom: 1px solid var(--quadrille);
    vertical-align: top;
}
.adm-tableau thead th {
    border-bottom: 2px solid var(--encre);
    font-size: 13px;
    white-space: nowrap;
}
.adm-tableau .num {
    text-align: right;
    white-space: nowrap;
}
.adm-puce {
    display: inline-block;
    width: 12px;
    height: 12px;
    margin-right: 8px;
    border-radius: 50%;
    border: 2px solid var(--encre);
    vertical-align: -1px;
}
.adm-vide {
    color: var(--graphite);
    font-style: italic;
}
</style>
