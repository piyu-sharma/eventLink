<script setup lang="ts">
import Heading from './Heading.vue';

interface Props {
    title: string;
    description?: string;
}

defineProps<Props>();
</script>

<template>
    <Heading :title="title" :description="description" size="sm" />
</template>
