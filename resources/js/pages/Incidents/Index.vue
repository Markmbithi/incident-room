<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import AppLayout from '../../components/AppLayout.vue';
import StatusBadge from '../../components/StatusBadge.vue';

defineProps({ demo: Boolean, incidents: Array, investigations: Array });

const starting = ref(null);

const investigate = (incident) =>
    router.post(`/incidents/${incident.id}/investigations`, {}, {
        onStart: () => (starting.value = incident.id),
        onFinish: () => (starting.value = null),
    });

const when = (value) => new Date(value).toLocaleString([], { dateStyle: 'medium', timeStyle: 'short' });
</script>

<template>
    <Head title="Incidents" />
    <AppLayout>
        <h1 class="text-2xl font-bold">Incidents</h1>
        <p class="text-muted mt-1 max-w-2xl">Simulated outages at a fictional online shop. Choose one and the agents will look for its cause.</p>
        <p v-if="demo" class="bg-wait-soft text-wait mt-4 rounded-md px-4 py-3">
            Demo mode is on. The agents follow a script instead of a real model. Their lookups, the citation check and the approval are real.
        </p>

        <ul class="panel divide-line mt-6 divide-y">
            <li v-for="incident in incidents" :key="incident.id" class="flex flex-wrap items-center justify-between gap-4 p-5">
                <div class="min-w-0 flex-1 basis-72">
                    <h2 class="text-lg font-semibold">{{ incident.title }}</h2>
                    <p class="mt-1">{{ incident.alert }}</p>
                    <p class="text-muted mt-1 text-sm">Service: {{ incident.service }}</p>
                </div>
                <button class="btn btn-primary" :disabled="starting !== null" @click="investigate(incident)">
                    {{ starting === incident.id ? 'Starting' : 'Investigate' }}<span class="sr-only">: {{ incident.title }}</span>
                </button>
            </li>
        </ul>

        <section v-if="investigations.length" class="mt-10">
            <h2 class="text-xl font-bold">Recent investigations</h2>
            <ul class="panel divide-line mt-4 divide-y">
                <li v-for="item in investigations" :key="item.id">
                    <Link :href="`/investigations/${item.id}`" class="hover:bg-page flex flex-wrap items-center justify-between gap-x-4 gap-y-2 px-5 py-3.5">
                        <span><strong>{{ item.title }}</strong> <span class="text-muted text-sm">{{ when(item.created_at) }}</span></span>
                        <StatusBadge :status="item.status" />
                    </Link>
                </li>
            </ul>
        </section>
    </AppLayout>
</template>
