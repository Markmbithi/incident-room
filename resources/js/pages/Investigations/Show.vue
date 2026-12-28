<script setup>
import { Head, Link, router, usePage, usePoll } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import AppLayout from '../../components/AppLayout.vue';
import RefText from '../../components/RefText.vue';
import StatusBadge from '../../components/StatusBadge.vue';
import TimelineEvent from '../../components/TimelineEvent.vue';

const props = defineProps({ incident: Object, investigation: Object, events: Array });

const page = usePage();
const deciding = ref(false);

const { start, stop } = usePoll(1000, { only: ['investigation', 'events'] }, { autoStart: false });
watch(() => props.investigation.running, (running) => (running ? start() : stop()), { immediate: true });

const decide = (decision) =>
    router.post(`/investigations/${props.investigation.id}/${decision}`, {}, {
        preserveScroll: true,
        onStart: () => (deciding.value = true),
        onFinish: () => (deciding.value = false),
    });
</script>

<template>
    <Head :title="incident.title" />
    <AppLayout>
        <Link href="/incidents" class="text-brand inline-flex min-h-11 items-center underline underline-offset-4">All incidents</Link>
        <div class="mt-1 flex flex-wrap items-center gap-x-4 gap-y-2">
            <h1 class="text-2xl font-bold">{{ incident.title }}</h1>
            <StatusBadge :status="investigation.status" aria-live="polite" />
        </div>
        <p class="mt-2 max-w-3xl">{{ incident.alert }}</p>
        <p v-if="investigation.is_demo" class="text-muted mt-1 text-sm">Demo run. A script made the agents' choices.</p>
        <p v-else class="text-muted mt-1 text-sm">{{ investigation.tokens.toLocaleString() }} tokens used</p>

        <div class="mt-6 grid items-start gap-6 lg:grid-cols-[3fr_2fr]">
            <section class="panel p-5" aria-labelledby="timeline">
                <h2 id="timeline" class="text-lg font-bold">Timeline</h2>
                <ol class="mt-2">
                    <TimelineEvent v-for="event in events" :key="event.id" :event="event" />
                </ol>
                <p v-if="investigation.status === 'queued'" class="text-muted py-3">
                    Waiting for a queue worker. If nothing happens, run <code class="font-mono text-sm">php artisan queue:work</code>.
                </p>
                <p v-else-if="investigation.running" class="text-muted border-line border-t py-3">The team is working.</p>
            </section>

            <section class="panel p-5 lg:sticky lg:top-6" aria-labelledby="report">
                <h2 id="report" class="text-lg font-bold">Report</h2>

                <template v-if="investigation.report">
                    <dl class="mt-3 grid grid-cols-2 gap-4">
                        <div>
                            <dt class="text-muted text-sm">Root cause</dt>
                            <dd class="font-semibold">{{ investigation.report.root_cause }}</dd>
                        </div>
                        <div>
                            <dt class="text-muted text-sm">Proposed fix</dt>
                            <dd class="font-semibold">{{ investigation.report.fix }}</dd>
                        </div>
                    </dl>
                    <p class="mt-4"><RefText :text="investigation.report.summary" /></p>

                    <div class="border-line mt-5 border-t pt-4">
                        <template v-if="investigation.status === 'awaiting_approval'">
                            <div v-if="page.props.auth.user.can_approve_fixes" class="flex flex-wrap gap-3">
                                <button class="btn btn-primary" :disabled="deciding" @click="decide('approve')">Approve fix</button>
                                <button class="btn btn-quiet" :disabled="deciding" @click="decide('reject')">Reject</button>
                            </div>
                            <p v-else class="text-muted">A manager has to approve or reject this fix.</p>
                        </template>
                        <p v-else-if="investigation.status === 'approved'" class="font-semibold" :class="investigation.recovered ? 'text-go' : 'text-stop'">
                            Approved by {{ investigation.decided_by }}. {{ investigation.recovered ? 'The shop recovered.' : 'The shop is still down.' }}
                        </p>
                        <p v-else-if="investigation.status === 'rejected'" class="text-stop font-semibold">Rejected by {{ investigation.decided_by }}. Nothing was changed.</p>
                    </div>

                    <h3 class="mt-5 font-bold">Evidence</h3>
                    <ul class="mt-2 space-y-2">
                        <li v-for="item in investigation.report.evidence" :key="item.ref">
                            <details class="border-line rounded-md border">
                                <summary class="flex min-h-11 cursor-pointer items-center gap-2 px-3 py-2">
                                    <span class="ref">{{ item.ref }}</span><span class="text-sm">{{ item.title }}</span>
                                </summary>
                                <pre class="bg-page overflow-x-auto px-3 py-2 font-mono text-xs leading-relaxed break-words whitespace-pre-wrap">{{ item.body }}</pre>
                            </details>
                        </li>
                    </ul>
                </template>
                <p v-else-if="investigation.stop_reason" class="mt-3">{{ investigation.stop_reason }}</p>
                <p v-else class="text-muted mt-3">The report appears here once the lead submits it and every citation has been checked.</p>
            </section>
        </div>
    </AppLayout>
</template>
