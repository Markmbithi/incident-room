<script setup>
import { Head, useForm } from '@inertiajs/vue3';

const form = useForm({ email: '', password: '' });

const submit = () => form.post('/login', { onError: () => form.reset('password') });
</script>

<template>
    <Head title="Sign in" />
    <main class="mx-auto flex min-h-screen max-w-sm flex-col justify-center px-4 py-10">
        <h1 class="text-2xl font-bold">Incident Room</h1>
        <p class="text-muted mt-1">Sign in to investigate an outage.</p>

        <form class="panel mt-6 space-y-4 p-5" @submit.prevent="submit">
            <div>
                <label for="email" class="mb-1 block font-semibold">Email</label>
                <input id="email" v-model="form.email" class="field" type="email" autocomplete="username" required autofocus />
            </div>
            <div>
                <label for="password" class="mb-1 block font-semibold">Password</label>
                <input id="password" v-model="form.password" class="field" type="password" autocomplete="current-password" required />
            </div>
            <p v-if="form.errors.email" class="text-stop font-medium" role="alert">{{ form.errors.email }}</p>
            <button class="btn btn-primary w-full" :disabled="form.processing">Sign in</button>
        </form>
    </main>
</template>
