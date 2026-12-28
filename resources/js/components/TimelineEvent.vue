<script setup>
import { computed } from 'vue';
import RefText from './RefText.vue';

const props = defineProps({ event: { type: Object, required: true } });

const names = {
    IncidentLead: 'Incident Lead',
    LogAnalyst: 'Log Analyst',
    DeployAnalyst: 'Deploy Analyst',
    DatabaseAnalyst: 'Database Analyst',
    RunbookAgent: 'Runbook Agent',
    SoloInvestigator: 'Solo Investigator',
};
const tools = {
    SearchLogs: 'searched the logs',
    ListChanges: 'listed recent changes',
    ReadChange: 'read a change',
    InspectDatabase: 'checked the database',
    SearchRunbooks: 'searched the runbooks',
};
const name = (key) => names[key] ?? key;

const isSpecialist = computed(() => ['LogAnalyst', 'DeployAnalyst', 'DatabaseAnalyst', 'RunbookAgent'].includes(props.event.actor));

const action = computed(() => {
    const { type, data } = props.event;

    return {
        delegated: () => `asked the ${name(data.to)}`,
        looked_up: () => tools[data.tool] ?? `used ${data.tool}`,
        answered: () => 'reported back',
        report_submitted: () => 'submitted the report',
        report_refused: () => 'had a report refused by the citation check',
        tool_failed: () => `could not use ${name(data.tool)}`,
        approved: () => `approved the fix: ${data.fix}`,
        rejected: () => `rejected the fix: ${data.fix}`,
        recovered: () => 'recovered. The fix worked.',
        still_down: () => 'is still down. The fix did not help.',
    }[type]?.() ?? type;
});

const search = computed(() => Object.values(props.event.data.arguments ?? {}).filter(Boolean).join(', '));
const time = computed(() => new Date(props.event.time).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' }));
</script>

<template>
    <li class="border-line border-t py-3 first:border-t-0" :class="{ 'pl-6 sm:pl-10': isSpecialist }">
        <div class="flex items-baseline justify-between gap-3">
            <p>
                <strong>{{ name(event.actor) }}</strong> {{ action }}<span v-if="event.type === 'looked_up' && search" class="text-muted">: {{ search }}</span>
            </p>
            <time class="text-muted shrink-0 text-sm tabular-nums" :datetime="event.time">{{ time }}</time>
        </div>
        <p v-if="event.data.task" class="text-muted mt-1">{{ event.data.task }}</p>
        <p v-if="event.data.text" class="bg-page mt-2 rounded-md px-3 py-2"><RefText :text="event.data.text" /></p>
        <p v-if="event.data.error" class="text-stop mt-1">{{ event.data.error }}</p>
        <p v-if="event.type === 'looked_up' && event.data.refs?.length" class="mt-1.5 flex flex-wrap gap-1.5">
            <span v-for="ref in event.data.refs" :key="ref" class="ref">{{ ref }}</span>
        </p>
    </li>
</template>
