<!-- resources/js/pages/tickets/Index.vue -->
<script setup lang="ts">
import type { BreadcrumbItem } from '@/types';
import type { Paginated, Ticket } from '@/types/ticket';
import { Head, Link, router, useForm, usePage, usePoll } from '@inertiajs/vue3';
import { computed, reactive, ref, watch } from 'vue';

const props = defineProps<{
    tickets: Paginated<Ticket>;
    counts: Record<string, number>;
    filters: { status?: string; category?: string; priority?: string };
    options: { statuses: string[]; categories: string[]; priorities: string[] };
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Tickets', href: '/tickets' }];

// ---- Flash message: show for 4 seconds, then hide ----
const page = usePage();
const flash = ref<string | null>(null);
let flashTimer: ReturnType<typeof setTimeout> | undefined;

watch(
    () => page.props.flash as { success?: string | null } | undefined,
    (value) => {
        if (!value?.success) return;
        flash.value = value.success;
        clearTimeout(flashTimer);
        flashTimer = setTimeout(() => (flash.value = null), 4000);
    },
    { immediate: true },
);

// ---- Filters: any change reloads the list with new query params ----
const filters = reactive({
    status: props.filters.status ?? '',
    category: props.filters.category ?? '',
    priority: props.filters.priority ?? '',
});

watch(filters, () => {
    const query = Object.fromEntries(Object.entries(filters).filter(([, value]) => value !== ''));
    router.get('/tickets', query, { preserveState: true, preserveScroll: true, replace: true });
});

// ---- Live updates: poll only while something is pending ----
const hasPending = computed(() => (props.counts.pending ?? 0) > 0);
const { start, stop } = usePoll(3000, { only: ['tickets', 'counts'] }, { autoStart: false });
watch(hasPending, (pending) => (pending ? start() : stop()), { immediate: true });

// ---- Expand a row / correct / retry ----
const expandedId = ref<number | null>(null);
const editingId = ref<number | null>(null);
const correction = useForm({ category: '', priority: '' });

function toggle(id: number) {
    expandedId.value = expandedId.value === id ? null : id;
}

function startEditing(ticket: Ticket) {
    editingId.value = ticket.id;
    correction.category = ticket.category ?? props.options.categories[0];
    correction.priority = ticket.priority ?? props.options.priorities[0];
    correction.clearErrors();
}

function saveCorrection(ticket: Ticket) {
    correction.patch(`/tickets/${ticket.id}/classification`, {
        preserveScroll: true,
        onSuccess: () => (editingId.value = null),
    });
}

function retry(ticket: Ticket) {
    router.post(`/tickets/${ticket.id}/retry`, {}, { preserveScroll: true });
}

const canRetry = (ticket: Ticket) =>
    !ticket.manually_corrected && (ticket.status === 'failed' || ticket.status === 'needs_review');

// ---- Display helpers ----
const label = (value: string | null) => (value ? value.replace('_', ' ') : '—');

const badge = 'inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium capitalize';

const statusClasses: Record<string, string> = {
    pending: 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300',
    classified: 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300',
    needs_review: 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300',
    failed: 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300',
};

const priorityClasses: Record<string, string> = {
    low: 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300',
    medium: 'bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300',
    high: 'bg-orange-100 text-orange-800 dark:bg-orange-900/40 dark:text-orange-300',
    urgent: 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300',
};

const selectClass =
    'rounded-md border border-input bg-background px-3 py-2 text-sm capitalize focus:outline-none focus:ring-2 focus:ring-ring';
</script>

<template>
    <Head title="Tickets" />

        <div class="flex flex-col gap-6 p-6">
            <!-- Header -->
            <div class="flex items-center justify-between">
                <h1 class="text-xl font-semibold">Support tickets</h1>
                <Link
                    href="/tickets/create"
                    class="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:opacity-90"
                >
                    New ticket
                </Link>
            </div>

            <!-- Flash -->
            <div
                v-if="flash"
                class="rounded-md border border-green-300 bg-green-50 px-4 py-2 text-sm text-green-800 dark:border-green-800 dark:bg-green-900/30 dark:text-green-300"
            >
                {{ flash }}
            </div>

            <!-- Status counts (click to filter) -->
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                <button
                    v-for="status in options.statuses"
                    :key="status"
                    type="button"
                    class="rounded-lg border p-3 text-left transition"
                    :class="filters.status === status ? 'border-primary ring-1 ring-primary' : 'hover:bg-muted/50'"
                    @click="filters.status = filters.status === status ? '' : status"
                >
                    <div class="text-xs uppercase text-muted-foreground">{{ label(status) }}</div>
                    <div class="text-2xl font-semibold">{{ counts[status] ?? 0 }}</div>
                </button>
            </div>

            <!-- Filters -->
            <div class="flex flex-wrap items-center gap-3">
                <select v-model="filters.category" :class="selectClass">
                    <option value="">All categories</option>
                    <option v-for="category in options.categories" :key="category" :value="category">
                        {{ label(category) }}
                    </option>
                </select>

                <select v-model="filters.priority" :class="selectClass">
                    <option value="">All priorities</option>
                    <option v-for="priority in options.priorities" :key="priority" :value="priority">
                        {{ priority }}
                    </option>
                </select>

                <span v-if="hasPending" class="flex items-center gap-2 text-sm text-muted-foreground">
                    <span class="size-2 animate-pulse rounded-full bg-amber-500" />
                    Classifying {{ counts.pending }} ticket(s)…
                </span>
            </div>

            <!-- Table -->
            <div class="overflow-x-auto rounded-lg border">
                <table class="w-full text-sm">
                    <thead class="bg-muted/50 text-left text-xs uppercase text-muted-foreground">
                        <tr>
                            <th class="px-4 py-3">Ticket</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Category</th>
                            <th class="px-4 py-3">Priority</th>
                            <th class="px-4 py-3">Team</th>
                            <th class="px-4 py-3">Confidence</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>

                    <tbody>
                        <template v-for="ticket in tickets.data" :key="ticket.id">
                            <!-- Main row -->
                            <tr class="cursor-pointer border-t hover:bg-muted/30" @click="toggle(ticket.id)">
                                <td class="px-4 py-3">
                                    <div class="font-medium">{{ ticket.subject }}</div>
                                    <div class="text-xs text-muted-foreground">{{ ticket.customer_email }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <span :class="[badge, statusClasses[ticket.status]]">{{ label(ticket.status) }}</span>
                                    <span
                                        v-if="ticket.manually_corrected"
                                        class="ml-2 text-xs text-muted-foreground"
                                        title="Corrected by a human"
                                    >edited</span>
                                </td>
                                <td class="px-4 py-3 capitalize">{{ label(ticket.category) }}</td>
                                <td class="px-4 py-3">
                                    <span v-if="ticket.priority" :class="[badge, priorityClasses[ticket.priority]]">
                                        {{ ticket.priority }}
                                    </span>
                                    <span v-else>—</span>
                                </td>
                                <td class="px-4 py-3">{{ ticket.assigned_team ?? '—' }}</td>
                                <td class="px-4 py-3">
                                    {{ ticket.ai_confidence !== null ? `${ticket.ai_confidence}%` : '—' }}
                                </td>
                                <td class="space-x-3 whitespace-nowrap px-4 py-3 text-right" @click.stop>
                                    <button
                                        type="button"
                                        class="text-xs font-medium text-primary hover:underline"
                                        @click="startEditing(ticket)"
                                    >
                                        Correct
                                    </button>
                                    <button
                                        v-if="canRetry(ticket)"
                                        type="button"
                                        class="text-xs font-medium text-amber-600 hover:underline"
                                        @click="retry(ticket)"
                                    >
                                        Retry
                                    </button>
                                </td>
                            </tr>

                            <!-- Correction row -->
                            <tr v-if="editingId === ticket.id" class="border-t bg-muted/20">
                                <td colspan="7" class="px-4 py-3">
                                    <form class="flex flex-wrap items-center gap-3" @submit.prevent="saveCorrection(ticket)">
                                        <span class="text-sm font-medium">Correct to:</span>
                                        <select v-model="correction.category" :class="selectClass">
                                            <option v-for="category in options.categories" :key="category" :value="category">
                                                {{ label(category) }}
                                            </option>
                                        </select>
                                        <select v-model="correction.priority" :class="selectClass">
                                            <option v-for="priority in options.priorities" :key="priority" :value="priority">
                                                {{ priority }}
                                            </option>
                                        </select>
                                        <button
                                            type="submit"
                                            :disabled="correction.processing"
                                            class="rounded-md bg-primary px-3 py-1.5 text-xs font-medium text-primary-foreground disabled:opacity-50"
                                        >
                                            Save
                                        </button>
                                        <button type="button" class="text-xs hover:underline" @click="editingId = null">
                                            Cancel
                                        </button>
                                        <span v-if="correction.errors.category || correction.errors.priority" class="text-xs text-red-600">
                                            {{ correction.errors.category ?? correction.errors.priority }}
                                        </span>
                                    </form>
                                </td>
                            </tr>

                            <!-- Details row -->
                            <tr v-if="expandedId === ticket.id" class="border-t bg-muted/10">
                                <td colspan="7" class="space-y-2 px-4 py-3">
                                    <p v-if="ticket.ai_summary">
                                        <span class="font-medium">AI summary:</span> {{ ticket.ai_summary }}
                                    </p>
                                    <p v-if="ticket.sentiment" class="capitalize">
                                        <span class="font-medium">Sentiment:</span> {{ ticket.sentiment }}
                                    </p>
                                    <p class="whitespace-pre-line text-muted-foreground">{{ ticket.body }}</p>
                                    <p v-if="ticket.error" class="text-red-600">
                                        <span class="font-medium">Error:</span> {{ ticket.error }}
                                    </p>
                                </td>
                            </tr>
                        </template>

                        <tr v-if="tickets.data.length === 0">
                            <td colspan="7" class="px-4 py-8 text-center text-muted-foreground">
                                No tickets match these filters.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div v-if="tickets.meta.last_page > 1" class="flex items-center justify-between text-sm">
                <span class="text-muted-foreground">
                    Showing {{ tickets.meta.from }}–{{ tickets.meta.to }} of {{ tickets.meta.total }}
                </span>
                <div class="flex gap-2">
                    <Link
                        v-if="tickets.links.prev"
                        :href="tickets.links.prev"
                        preserve-scroll
                        preserve-state
                        class="rounded-md border px-3 py-1 hover:bg-muted/50"
                    >
                        Previous
                    </Link>
                    <Link
                        v-if="tickets.links.next"
                        :href="tickets.links.next"
                        preserve-scroll
                        preserve-state
                        class="rounded-md border px-3 py-1 hover:bg-muted/50"
                    >
                        Next
                    </Link>
                </div>
            </div>
        </div>
</template>