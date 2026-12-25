<script setup>
/**
 * L'image d'une question (un drapeau…), collée sur la page avec deux bouts de
 * scotch. Légèrement penchée, au hasard, comme une vraie photo collée à la main.
 */
defineProps({
    src: { type: String, required: true },
    alt: { type: String, default: '' },
    petite: { type: Boolean, default: false },
});

const angle = `${(Math.random() * 3 - 1.5).toFixed(2)}deg`;
</script>

<template>
    <figure class="image-collee" :class="{ petite }" :style="{ rotate: angle }">
        <img :src="src" :alt="alt || 'Image de la question'" draggable="false" />
    </figure>
</template>

<style scoped>
.image-collee {
    position: relative;
    margin: 0.4rem auto 1.1rem;
    width: fit-content;
    max-width: min(100%, 20rem);
    padding: 0.55rem;
    background: #fff;
    border-radius: 3px;
    box-shadow: 0 1px 0 rgb(0 0 0 / 0.06), 0 6px 14px -8px var(--ombre);
}
.image-collee img {
    display: block;
    width: min(15rem, 62vw);
    max-width: 100%;
    max-height: 11rem;
    height: auto;
    object-fit: contain;
    /* Un drapeau blanc doit garder un bord visible sur le cadre blanc. */
    outline: 1px solid rgb(30 43 92 / 0.14);
}
/* Deux bouts de scotch translucides, en haut. */
.image-collee::before,
.image-collee::after {
    content: '';
    position: absolute;
    top: -0.55rem;
    width: 3.2rem;
    height: 1.1rem;
    background: rgb(255 255 255 / 0.55);
    border: 1px solid rgb(30 43 92 / 0.12);
    box-shadow: 0 1px 2px rgb(0 0 0 / 0.08);
    backdrop-filter: blur(1px);
}
.image-collee::before {
    left: -0.6rem;
    rotate: -32deg;
}
.image-collee::after {
    right: -0.6rem;
    rotate: 28deg;
}
.image-collee.petite {
    margin: 0;
    padding: 0.25rem;
    max-width: 4.5rem;
    flex-shrink: 0;
}
.image-collee.petite img {
    width: 4rem;
    max-height: 3rem;
}
.image-collee.petite::before,
.image-collee.petite::after {
    display: none;
}
@media (min-width: 768px) {
    .image-collee:not(.petite) img {
        max-height: 13rem;
    }
}
</style>
