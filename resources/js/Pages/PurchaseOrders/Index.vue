<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, usePage, useForm, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    purchaseOrders: {
        type: Array,
        default: () => [],
    },
});

const user = computed(() => usePage().props.auth?.user);
const processingOrderId = ref(null);

// --- Finance Admin: M-Pesa STK Push ---
const triggerMpesaPayment = (orderId) => {
    if (confirm('Initiate M-Pesa STK Push disbursement to the supplier?')) {
        processingOrderId.value = orderId;
        router.post(route('payments.initiate', orderId), {}, {
            preserveScroll: true,
            onFinish: () => {
                processingOrderId.value = null;
            },
        });
    }
};

const getCompletedReceipt = (payments) => {
    if (!payments?.length) return null;
    const completed = payments.find((p) => p.status === 'completed');
    return completed ? completed.transaction_reference : null;
};

// --- Buyer & Supplier: Proof of Delivery Upload ---
const activeOrderForProof = ref(null);
const proofForm = useForm({
    image: null,
    notes: '',
});

const openProofModal = (po) => {
    activeOrderForProof.value = po;
    proofForm.reset();
    proofForm.clearErrors();
};

const handleFileChange = (event) => {
    proofForm.image = event.target.files[0] || null;
};

const submitProof = () => {
    proofForm.post(route('purchase-orders.proofs', activeOrderForProof.value.id), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            activeOrderForProof.value = null;
            proofForm.reset();
        },
    });
};
</script>

<template>
    <Head title="Purchase Orders & Payments" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">
                Purchase Orders, Delivery Proofs & M-Pesa Settlements
            </h2>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
                <div class="overflow-x-auto rounded-lg bg-white shadow-sm border border-gray-200">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left font-semibold text-gray-600">PO #</th>
                                <th class="px-4 py-3 text-left font-semibold text-gray-600">RFQ & Supplier</th>
                                <th class="px-4 py-3 text-right font-semibold text-gray-600">Amount (KES)</th>
                                <th class="px-4 py-3 text-center font-semibold text-gray-600">PO Status</th>
                                <th class="px-4 py-3 text-left font-semibold text-gray-600">Proof of Delivery</th>
                                <th class="px-4 py-3 text-right font-semibold text-gray-600">Settlement</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <tr v-for="po in purchaseOrders" :key="po.id" class="align-top">
                                <td class="px-4 py-3 font-bold text-gray-900">PO-{{ po.id }}</td>

                                <td class="px-4 py-3">
                                    <p class="font-medium text-gray-900">{{ po.rfq?.title }}</p>
                                    <p class="text-xs text-gray-500">
                                        {{ po.supplier?.company_name }} •
                                        <span class="font-mono">{{ po.supplier?.phone_number }}</span>
                                    </p>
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

                                <!-- Visual Proof of Delivery Gallery & Upload Trigger -->
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <a
                                            v-for="proof in po.delivery_proofs"
                                            :key="proof.id"
                                            :href="`/storage/${proof.image_path}`"
                                            target="_blank"
                                            :title="`${proof.uploaded_by_role.toUpperCase()}: ${proof.notes || 'Delivery photo'}`"
                                            class="relative block h-11 w-11 overflow-hidden rounded border border-gray-300 shadow-sm hover:opacity-85"
                                        >
                                            <img :src="`/storage/${proof.image_path}`" class="h-full w-full object-cover" />
                                            <span class="absolute bottom-0 inset-x-0 bg-black/70 text-center text-[8px] font-bold uppercase text-white">
                                                {{ proof.uploaded_by_role }}
                                            </span>
                                        </a>

                                        <button
                                            v-if="['buyer', 'supplier'].includes(user?.role) && po.status !== 'cancelled'"
                                            @click="openProofModal(po)"
                                            class="rounded border border-dashed border-indigo-300 bg-indigo-50/60 px-2.5 py-1.5 text-xs font-semibold text-indigo-600 hover:bg-indigo-100"
                                        >
                                            + Upload Photo
                                        </button>

                                        <span
                                            v-if="!po.delivery_proofs?.length && !['buyer', 'supplier'].includes(user?.role)"
                                            class="text-xs text-gray-400"
                                        >
                                            No photos
                                        </span>
                                    </div>
                                </td>

                                <!-- Finance M-Pesa Action / Receipt -->
                                <td class="px-4 py-3 text-right">
                                    <button
                                        v-if="user?.role === 'finance_admin' && po.status === 'issued'"
                                        @click="triggerMpesaPayment(po.id)"
                                        :disabled="processingOrderId === po.id"
                                        class="rounded-md bg-green-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-green-700 disabled:opacity-50"
                                    >
                                        {{ processingOrderId === po.id ? 'Sending STK...' : 'Pay via M-Pesa' }}
                                    </button>

                                    <span
                                        v-else-if="po.status === 'fulfilled' && getCompletedReceipt(po.payments)"
                                        class="font-mono text-xs font-semibold text-green-700"
                                    >
                                        Paid ({{ getCompletedReceipt(po.payments) }})
                                    </span>

                                    <span v-else class="text-xs text-gray-400">
                                        {{ po.status === 'issued' ? 'Awaiting Finance' : '—' }}
                                    </span>
                                </td>
                            </tr>

                            <tr v-if="!purchaseOrders.length">
                                <td colspan="6" class="px-4 py-8 text-center text-xs text-gray-400">
                                    No Purchase Orders have been issued yet.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Modal: Upload Proof of Delivery -->
        <div v-if="activeOrderForProof" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div class="w-full max-w-md rounded-lg bg-white p-6 shadow-xl">
                <h3 class="text-lg font-bold text-gray-900">
                    Upload Delivery Proof — PO-{{ activeOrderForProof.id }}
                </h3>
                <p class="mt-0.5 text-xs text-gray-500">
                    Attach clear product/delivery photos to verify quantity and quality compliance.
                </p>

                <form @submit.prevent="submitProof" class="mt-4 space-y-4">
                    <div>
                        <label class="block text-xs font-medium text-gray-700">Product / Delivery Image (Max 5MB)</label>
                        <input
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            @change="handleFileChange"
                            required
                            class="mt-1 block w-full text-xs text-gray-600 file:mr-3 file:rounded-md file:border-0 file:bg-indigo-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-indigo-700 hover:file:bg-indigo-100"
                        />
                        <p v-if="proofForm.errors.image" class="mt-1 text-xs text-red-600">{{ proofForm.errors.image }}</p>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-gray-700">Inspection / Condition Notes</label>
                        <textarea
                            v-model="proofForm.notes"
                            rows="3"
                            placeholder="e.g., All 15 units delivered intact, serial numbers verified against RFQ..."
                            class="mt-1 w-full rounded-md border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                        ></textarea>
                        <p v-if="proofForm.errors.notes" class="mt-1 text-xs text-red-600">{{ proofForm.errors.notes }}</p>
                    </div>

                    <div class="flex justify-end gap-3 border-t pt-4">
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
                            {{ proofForm.processing ? 'Uploading...' : 'Submit Proof' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
