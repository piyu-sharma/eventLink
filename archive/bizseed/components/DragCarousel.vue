<script setup lang="ts">
import { onMounted, ref } from 'vue';

interface Props {
    scrollMultiplier?: number;
    gap?: string;
    padding?: string;
    class?: string;
}

const props = withDefaults(defineProps<Props>(), {
    scrollMultiplier: 2,
    gap: 'gap-4',
    padding: 'pr-4 pl-4',
    class: '',
});

const carouselContainer = ref<HTMLElement | null>(null);
let isDown = false;
let startX = 0;
let scrollLeftPos = 0;

onMounted(() => {
    const container = carouselContainer.value;
    if (!container) return;

    container.addEventListener('mousedown', (e: MouseEvent) => {
        isDown = true;
        container.classList.add('active');
        startX = e.pageX - container.offsetLeft;
        scrollLeftPos = container.scrollLeft;
    });

    container.addEventListener('mouseleave', () => {
        isDown = false;
        container.classList.remove('active');
    });

    container.addEventListener('mouseup', () => {
        isDown = false;
        container.classList.remove('active');
    });

    container.addEventListener('mousemove', (e: MouseEvent) => {
        if (!isDown) return;
        e.preventDefault();
        const x = e.pageX - container.offsetLeft;
        const walk = (x - startX) * props.scrollMultiplier;
        container.scrollLeft = scrollLeftPos - walk;
    });
});
</script>

<template>
    <div
        ref="carouselContainer"
        :class="[
            'flex cursor-grab overflow-x-scroll scrollbar-hide select-none active:cursor-grabbing',
            gap,
            padding,
            props.class,
        ]"
    >
        <slot />
    </div>
</template>
