<script setup>
defineProps({ status: { type: String, required: true } });

const styles = {
    queued: ['Waiting for a worker', 'bg-line text-ink'],
    investigating: ['Investigating', 'bg-brand-soft text-brand-dark'],
    awaiting_approval: ['Needs a decision', 'bg-wait-soft text-wait'],
    approved: ['Fix approved', 'bg-go-soft text-go'],
    rejected: ['Fix rejected', 'bg-stop-soft text-stop'],
    inconclusive: ['No conclusion', 'bg-wait-soft text-wait'],
    failed: ['Stopped with an error', 'bg-stop-soft text-stop'],
};
</script>

<template>
    <span class="inline-block rounded px-2 py-1 text-sm font-semibold whitespace-nowrap" :class="styles[status][1]">{{ styles[status][0] }}</span>
</template>
