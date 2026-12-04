<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, usePage, router } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

const props = defineProps({
    purchaseOrders: Array,
    filters: {
        type: Object,
        default: () => ({
            search: '',
            status: '',
        }),
    },
});

const user = computed(() => usePage().props.auth.user);

// --- Search & Status Filtering ---
const search = ref(props.filters.search ?? '');
const status = ref(props.filters.status ?? '');
let searchTimeout = null;

const applyFilters = () => {
    router.get(
        route('purchase-orders.index'),
        {
            search: search.value.trim() || undefined,
            status: status.value || undefined,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        }
    );
};

watch(search, () => {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(applyFilters, 300);
});

watch(status, () => {
    applyFilters();
});

const clearFilters = () => {
    search.value = '';
    status.value = '';
    applyFilters();
};

const hasActiveFilters = computed(() => {
    return Boolean(search.value.trim() || status.value);
});

const exportUrl = computed(() => {
    return route('exports.purchase-orders', {
        search: search.value.trim() || undefined,
        status: status.value || undefined,
    });
});

// --- Payment Helpers ---
const latestPayment = (po) => {
    return po.latest_payment ?? po.payments?.[0] ?? null;
};

const latestPaymentStatus = (po) => {
    return latestPayment(po)?.status ?? null;
};

const latestPaymentRef = (po) => {
    return latestPayment(po)?.transaction_reference || 'Completed';
};

const canInitiatePayment = (po) => {
    if (user.value?.role !== 'finance_admin' || po.status !== 'issued') {
        return false;
    }

    return !['pending', 'disbursing'].includes(latestPaymentStatus(po));
};

// --- Finance Admin: M-Pesa STK Push Settlement Modal ---
const activeOrderForPayment = ref(null);
const paymentForm = useForm({
    phone_number: '',
});

const openPaymentModal = (po) => {
    activeOrderForPayment.value = po;
    paymentForm.reset();
    paymentForm.clearErrors();
    paymentForm.phone_number = user.value?.phone_number || user.value?.phone || '';
};

const submitMpesaPayment = () => {
    if (!activeOrderForPayment.value) return;

    paymentForm.post(route('payments.initiate', activeOrderForPayment.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            activeOrderForPayment.value = null;
            paymentForm.reset();
        },
    });
};

// --- Proof of Delivery (PoD) Upload Modal ---
const activeOrderForProof = ref(null);
const proofForm = useForm({
    image: null,
    notes: '',
});

const openProofModal = (order) => {
    activeOrderForProof.value = order;
    proofForm.reset();
    proofForm.clearErrors();
};

const handleFileChange = (event) => {
    const file = event.target.files?.[0] || null;
    proofForm.image = file;
};

const submitProof = () => {
    if (!activeOrderForProof.value) return;

    proofForm.post(route('purchase-orders.proofs', activeOrderForProof.value.id), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            activeOrderForProof.value = null;
            proofForm.reset();
        },
    });
};

const getProofUrl = (imagePath) => {
    if (!imagePath) return '#';
    if (imagePath.startsWith('http://') || imagePath.startsWith('https://')) {
        return imagePath;
    }
    if (imagePath.startsWith('/')) {
        return imagePath;
    }
    return `/storage/${imagePath}`;
};
</script>

<template>
    <Head title="Purchase Orders & M-Pesa Settlements" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-xl font-semibold leading-tight text-gray-800">
                    Purchase Orders & M-Pesa Settlements
                </h2>
                <a
                    :href="exportUrl"
                    class="rounded-md border border-gray-300 bg-white px-3.5 py-2 text-xs font-semibold text-gray-700 shadow-sm hover:bg-gray-50"
                >
                    ↓ Export POs (CSV)
                </a>
            </div>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
                <!-- Search & Filter Toolbar -->
                <div class="rounded-lg bg-white p-4 shadow-sm border border-gray-200 grid grid-cols-1 gap-3 sm:grid-cols-12 items-center">
                    <div class="sm:col-span-7">
                        <label for="po-search" class="sr-only">Search Purchase Orders</label>
                        <input
                            id="po-search"
                            v-model="search"
                            type="text"
                            placeholder="Search PO # (e.g. PO-12), RFQ title, supplier, or phone..."
                            class="w-full rounded-md border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                        />
                    </div>

                    <div class="sm:col-span-3">
                        <label for="po-status" class="sr-only">Filter by Status</label>
                        <select
                            id="po-status"
                            v-model="status"
                            class="w-full rounded-md border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                        >
                            <option value="">All PO Statuses</option>
                            <option value="issued">Issued</option>
                            <option value="fulfilled">Fulfilled</option>
                            <option value="cancelled">Cancelled</option>
                        </select>
                    </div>

                    <div class="sm:col-span-2 flex justify-end">
                        <button
                            type="button"
                            :disabled="!hasActiveFilters"
                            @click="clearFilters"
                            class="w-full rounded-md border border-gray-300 px-3 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 disabled:opacity-40 disabled:cursor-not-allowed"
                        >
                            Reset Filters
                        </button>
                    </div>
                </div>

                <!-- Purchase Orders Table -->
                <div class="overflow-hidden rounded-lg bg-white shadow-sm border border-gray-200">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left font-semibold text-gray-600">PO #</th>
                                <th class="px-4 py-3 text-left font-semibold text-gray-600">RFQ Title</th>
                                <th class="px-4 py-3 text-left font-semibold text-gray-600">Supplier</th>
                                <th class="px-4 py-3 text-left font-semibold text-gray-600">Supplier B2C Phone</th>
                                <th class="px-4 py-3 text-right font-semibold text-gray-600">Amount (KES)</th>
                                <th class="px-4 py-3 text-center font-semibold text-gray-600">PO Status</th>
                                <th class="px-4 py-3 text-center font-semibold text-gray-600">Proofs</th>
                                <th class="px-4 py-3 text-right font-semibold text-gray-600">Settlement & Actions</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-100">
                            <tr v-for="po in purchaseOrders" :key="po.id" class="align-top">
                                <td class="px-4 py-3 font-bold text-gray-900">
                                    {{ po.po_number || `PO-${po.id}` }}
                                </td>
                                <td class="px-4 py-3 text-gray-700">{{ po.rfq?.title || '—' }}</td>
                                <td class="px-4 py-3 text-gray-700">
                                    <div class="font-medium text-gray-900">
                                        {{ po.supplier?.company_name || po.supplier?.name || '—' }}
                                    </div>
                                    <div v-if="po.supplier?.company_name && po.supplier?.name" class="text-xs text-gray-500">
                                        {{ po.supplier.name }}
                                    </div>
                                </td>
                                <td class="px-4 py-3 font-mono text-xs text-gray-600">
                                    {{ po.supplier?.phone_number || '—' }}
                                </td>
                                <td class="px-4 py-3 text-right font-semibold text-gray-900">
                                    {{ Number(po.total_amount).toLocaleString() }}
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <span
                                        :class="{
                                            'bg-amber-100 text-amber-800': po.status === 'issued',
                                            'bg-green-100 text-green-800': po.status === 'fulfilled',
                                            'bg-red-100 text-red-800': po.status === 'cancelled',
                                        }"
                                        class="rounded-full px-2.5 py-0.5 text-xs font-semibold uppercase"
                                    >
                                        {{ po.status }}
                                    </span>
                                </td>

                                <!-- Proof of Delivery Thumbnails & Upload Trigger -->
                                <td class="px-4 py-3">
                                    <div class="flex flex-col items-center gap-2">
                                        <div v-if="po.delivery_proofs?.length" class="flex flex-wrap justify-center gap-1.5">
                                            <a
                                                v-for="proof in po.delivery_proofs"
                                                :key="proof.id"
                                                :href="getProofUrl(proof.image_path)"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                :title="proof.notes || 'View Delivery Proof'"
                                                class="relative block"
                                            >
                                                <img
                                                    :src="getProofUrl(proof.image_path)"
                                                    alt="Delivery proof"
                                                    class="h-10 w-10 rounded object-cover border border-gray-200 hover:opacity-90"
                                                />
                                            </a>
                                        </div>

                                        <button
                                            type="button"
                                            @click="openProofModal(po)"
                                            class="rounded bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-600 hover:bg-indigo-100"
                                        >
                                            + Proof ({{ po.delivery_proofs?.length || 0 }})
                                        </button>
                                    </div>
                                </td>

                                <!-- Settlement Status & Payment Trigger -->
                                <td class="px-4 py-3 text-right">
                                    <template v-if="po.status === 'fulfilled'">
                                        <div class="flex flex-col items-end gap-0.5">
                                            <span class="inline-block rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-semibold text-green-800">
                                                Settled & Paid
                                            </span>
                                            <span class="font-mono text-[11px] text-gray-600">
                                                Ref: {{ latestPaymentRef(po) }}
                                            </span>
                                        </div>
                                    </template>

                                    <template v-else-if="latestPaymentStatus(po) === 'pending'">
                                        <div class="flex flex-col items-end gap-0.5">
                                            <span class="inline-block rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800">
                                                Awaiting Buyer PIN
                                            </span>
                                            <span class="font-mono text-[11px] text-gray-500">
                                                {{ latestPayment(po)?.phone_number }}
                                            </span>
                                        </div>
                                    </template>

                                    <template v-else-if="latestPaymentStatus(po) === 'disbursing'">
                                        <div class="flex flex-col items-end gap-0.5">
                                            <span class="inline-block rounded-full bg-sky-100 px-2.5 py-0.5 text-xs font-semibold text-sky-800">
                                                Disbursing to Supplier
                                            </span>
                                            <span class="font-mono text-[11px] text-gray-500">
                                                B2C -> {{ po.supplier?.phone_number || '—' }}
                                            </span>
                                        </div>
                                    </template>

                                    <template v-else-if="canInitiatePayment(po)">
                                        <div class="flex flex-col items-end gap-1.5">
                                            <span
                                                v-if="latestPaymentStatus(po) === 'failed'"
                                                class="inline-block rounded-full bg-red-100 px-2 py-0.5 text-[11px] font-semibold text-red-700"
                                            >
                                                STK Push Failed
                                            </span>
                                            <span
                                                v-else-if="latestPaymentStatus(po) === 'disbursement_failed'"
                                                class="inline-block rounded-full bg-red-100 px-2 py-0.5 text-[11px] font-semibold text-red-700"
                                            >
                                                B2C Payout Failed
                                            </span>

                                            <button
                                                type="button"
                                                @click="openPaymentModal(po)"
                                                :disabled="paymentForm.processing && activeOrderForPayment?.id === po.id"
                                                class="rounded-md bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700 disabled:opacity-50"
                                            >
                                                {{
                                                    paymentForm.processing && activeOrderForPayment?.id === po.id
                                                        ? 'Sending STK...'
                                                        : ['failed', 'disbursement_failed'].includes(latestPaymentStatus(po))
                                                            ? 'Retry M-Pesa'
                                                            : 'Pay via M-Pesa'
                                                }}
                                            </button>
                                        </div>
                                    </template>

                                    <span v-else class="text-xs text-gray-400">
                                        {{ po.status === 'issued' ? 'Awaiting Finance' : '—' }}
                                    </span>
                                </td>
                            </tr>

                            <tr v-if="!purchaseOrders?.length">
                                <td colspan="8" class="px-4 py-8 text-center text-sm text-gray-500">
                                    <p>
                                        {{ hasActiveFilters ? 'No Purchase Orders match your search or status filter.' : 'No Purchase Orders have been issued yet.' }}
                                    </p>
                                    <button
                                        v-if="hasActiveFilters"
                                        type="button"
                                        @click="clearFilters"
                                        class="mt-3 rounded-md bg-indigo-600 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700"
                                    >
                                        Clear Filters
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Modal: Initiate M-Pesa STK Push From Payer/Finance Phone -->
        <div v-if="activeOrderForPayment" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div class="w-full max-w-md rounded-lg bg-white p-6 shadow-xl">
                <h3 class="text-lg font-bold text-gray-900">
                    Authorize M-Pesa Settlement — {{ activeOrderForPayment.po_number || `PO-${activeOrderForPayment.id}` }}
                </h3>
                <p class="mt-1 text-xs text-gray-600">
                    STK Push will prompt the payer phone below for
                    <strong class="text-gray-900">KES {{ Number(activeOrderForPayment.total_amount).toLocaleString() }}</strong>.
                </p>

                <div class="mt-3 rounded-md border border-gray-200 bg-gray-50 p-3 text-xs text-gray-700 space-y-1">
                    <div class="flex justify-between">
                        <span class="text-gray-500">Supplier:</span>
                        <span class="font-semibold text-gray-900">
                            {{ activeOrderForPayment.supplier?.company_name || activeOrderForPayment.supplier?.name || '—' }}
                        </span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500">Automated B2C Payout To:</span>
                        <span class="font-mono font-semibold text-emerald-700">
                            {{ activeOrderForPayment.supplier?.phone_number || 'Missing phone number' }}
                        </span>
                    </div>
                </div>

                <form @submit.prevent="submitMpesaPayment" class="mt-4 space-y-4">
                    <div>
                        <label for="payer-mpesa-phone" class="block text-xs font-medium text-gray-700">
                            Payer M-Pesa Phone Number (Receives STK PIN Prompt)
                        </label>
                        <input
                            id="payer-mpesa-phone"
                            v-model="paymentForm.phone_number"
                            type="text"
                            required
                            placeholder="2547XXXXXXXX or 07XXXXXXXX"
                            class="mt-1 w-full rounded-md border-gray-300 text-sm focus:border-emerald-600 focus:ring-emerald-600"
                        />
                        <p v-if="paymentForm.errors.phone_number" class="mt-1 text-xs text-red-600">
                            {{ paymentForm.errors.phone_number }}
                        </p>
                    </div>

                    <div class="flex justify-end gap-3 pt-4 border-t">
                        <button
                            type="button"
                            @click="activeOrderForPayment = null"
                            class="rounded-md border px-4 py-2 text-sm text-gray-600 hover:bg-gray-50"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="paymentForm.processing || !activeOrderForPayment.supplier?.phone_number"
                            class="rounded-md bg-emerald-600 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-700 disabled:opacity-50"
                        >
                            {{ paymentForm.processing ? 'Sending STK Push...' : 'Send STK Push' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal: Upload Proof of Delivery -->
        <div v-if="activeOrderForProof" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div class="w-full max-w-md rounded-lg bg-white p-6 shadow-xl">
                <h3 class="text-lg font-bold text-gray-900">
                    Upload Proof of Delivery — {{ activeOrderForProof.po_number || `PO-${activeOrderForProof.id}` }}
                </h3>
                <p class="mt-1 text-xs text-gray-500">
                    Attach photos confirming delivered items and quoted quality standards.
                </p>

                <form @submit.prevent="submitProof" class="mt-4 space-y-4">
                    <div>
                        <label class="block text-xs font-medium text-gray-700">Delivery Photo (JPG, PNG, WEBP — max 5MB)</label>
                        <input
                            type="file"
                            accept="image/jpeg,image/png,image/jpg,image/webp"
                            required
                            @change="handleFileChange"
                            class="mt-1 block w-full text-xs text-gray-600 file:mr-3 file:rounded-md file:border-0 file:bg-indigo-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-indigo-700 hover:file:bg-indigo-100"
                        />
                        <p v-if="proofForm.errors.image" class="mt-1 text-xs text-red-600">{{ proofForm.errors.image }}</p>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-gray-700">Inspection / Delivery Notes</label>
                        <textarea
                            v-model="proofForm.notes"
                            rows="3"
                            placeholder="Condition of items, quantity verified, batch notes..."
                            class="mt-1 w-full rounded-md border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                        ></textarea>
                        <p v-if="proofForm.errors.notes" class="mt-1 text-xs text-red-600">{{ proofForm.errors.notes }}</p>
                    </div>

                    <div class="flex justify-end gap-3 pt-4 border-t">
                        <button
                            type="button"
                            @click="activeOrderForProof = null"
                            class="rounded-md border px-4 py-2 text-sm text-gray-600 hover:bg-gray-50"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="proofForm.processing"
                            class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700 disabled:opacity-50"
                        >
                            {{ proofForm.processing ? 'Uploading...' : 'Save Proof' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
