<script setup>
import { Link, usePage } from '@inertiajs/vue3';

const page = usePage();
</script>

<template>
    <header class="bg-ink text-white">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-x-6 gap-y-1 px-4 py-2">
            <Link href="/incidents" class="flex min-h-11 items-center text-lg font-bold">Incident Room</Link>
            <div class="flex items-center gap-4 text-sm">
                <span>{{ page.props.auth.user.name }}</span>
                <Link href="/logout" method="post" as="button" class="min-h-11 cursor-pointer underline underline-offset-4">Sign out</Link>
            </div>
        </div>
    </header>
    <main class="mx-auto max-w-6xl px-4 py-8">
        <slot />
    </main>
</template>
