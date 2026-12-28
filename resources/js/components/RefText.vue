<script setup>
import { computed } from 'vue';

// Marks references such as LOG-3 inside plain text. The text is never treated as HTML.
const props = defineProps({ text: { type: String, required: true } });

const parts = computed(() =>
    props.text
        .split(/\[?((?:LOG|CHG|DB|RUN)-\d+)\]?/)
        .map((text, index) => ({ text, isRef: index % 2 === 1 })),
);
</script>

<template>
    <span class="whitespace-pre-line"><template v-for="(part, index) in parts" :key="index"><span v-if="part.isRef" class="ref">{{ part.text }}</span><template v-else>{{ part.text }}</template></template></span>
</template>
