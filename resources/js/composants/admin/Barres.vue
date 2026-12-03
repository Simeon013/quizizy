<script setup>
/** Un petit histogramme jour par jour, tracé comme au crayon sur le quadrillage. */
import { computed } from 'vue';

const props = defineProps({
    jours: { type: Array, required: true }, // [{ jour: 'AAAA-MM-JJ', n }]
    unite: { type: String, required: true }, // « parties terminées »
});

const max = computed(() => Math.max(1, ...props.jours.map((j) => j.n)));
const total = computed(() => props.jours.reduce((s, j) => s + j.n, 0));
const format = (iso, options) => new Date(`${iso}T12:00:00`).toLocaleDateString('fr-FR', options);
const meilleur = computed(() => props.jours.reduce((a, b) => (b.n > a.n ? b : a), props.jours[0]));
const resume = computed(() =>
    total.value
        ? `${total.value} ${props.unite} sur ${props.jours.length} jours ; le plus : ${meilleur.value.n}, le ${format(meilleur.value.jour, { day: 'numeric', month: 'long' })}.`
        : `Rien sur la période (${props.unite}).`,
);
</script>

<template>
    <figure class="barres">
        <div class="barres-zone" role="img" :aria-label="resume">
            <span
                v-for="j in jours"
                :key="j.jour"
                class="barre"
                :class="{ 'barre-vide': !j.n }"
                :style="{ height: `${(j.n / max) * 100}%` }"
                :title="`${format(j.jour, { weekday: 'short', day: 'numeric', month: 'short' })} : ${j.n}`"
            ></span>
        </div>
        <figcaption class="discret barres-legende">
            <span>{{ format(jours[0].jour, { day: 'numeric', month: 'short' }) }}</span>
            <span class="chiffres">{{ total }} en tout</span>
            <span>{{ format(jours.at(-1).jour, { day: 'numeric', month: 'short' }) }}</span>
        </figcaption>
    </figure>
</template>

<style scoped>
.barres {
    margin: 0;
    display: grid;
    gap: 6px;
}
.barres-zone {
    display: flex;
    align-items: flex-end;
    gap: 2px;
    height: 140px;
    padding: 4px 2px 0;
    border-bottom: 2px solid var(--encre);
}
.barre {
    flex: 1;
    min-height: 3px;
    background: var(--couverture);
    border-radius: 3px 3px 0 0;
}
.barre-vide {
    background: var(--quadrille);
}
.barres-legende {
    display: flex;
    justify-content: space-between;
    gap: 8px;
    font-size: 13px;
}
</style>
