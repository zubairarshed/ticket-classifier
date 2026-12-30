<!-- resources/js/pages/tickets/Create.vue -->
<script setup lang="ts">
import type { BreadcrumbItem } from '@/types';
import { Head, useForm } from '@inertiajs/vue3';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Tickets', href: '/tickets' },
    { title: 'New ticket', href: '/tickets/create' },
];

const form = useForm({
    customer_email: '',
    subject: '',
    body: '',
});

const inputClass =
    'w-full rounded-md border border-input bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-ring';

function submit() {
    form.post('/tickets');
}
</script>

<template>
    <Head title="New ticket" />

        <div class="mx-auto w-full max-w-2xl p-6">
            <h1 class="mb-6 text-xl font-semibold">Submit a support ticket</h1>

            <form class="space-y-5" @submit.prevent="submit">
                <div>
                    <label for="customer_email" class="mb-1 block text-sm font-medium">Customer email</label>
                    <input id="customer_email" v-model="form.customer_email" type="email" :class="inputClass" />
                    <p v-if="form.errors.customer_email" class="mt-1 text-sm text-red-600">{{ form.errors.customer_email }}</p>
                </div>

                <div>
                    <label for="subject" class="mb-1 block text-sm font-medium">Subject</label>
                    <input id="subject" v-model="form.subject" type="text" :class="inputClass" />
                    <p v-if="form.errors.subject" class="mt-1 text-sm text-red-600">{{ form.errors.subject }}</p>
                </div>

                <div>
                    <label for="body" class="mb-1 block text-sm font-medium">Message</label>
                    <textarea id="body" v-model="form.body" rows="6" :class="inputClass" />
                    <div class="mt-1 flex justify-between text-sm">
                        <p class="text-red-600">{{ form.errors.body }}</p>
                        <p class="text-muted-foreground">{{ form.body.length }} / 5000</p>
                    </div>
                </div>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:opacity-90 disabled:opacity-50"
                >
                    {{ form.processing ? 'Submitting…' : 'Submit ticket' }}
                </button>
            </form>
        </div>
</template>