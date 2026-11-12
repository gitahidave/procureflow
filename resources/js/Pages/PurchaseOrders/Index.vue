<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, usePage, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    purchaseOrders: Array,
});

const user = computed(() => usePage().props.auth.user);
const processingOrderId = ref(null);

const triggerMpesaPayment = (orderId) => {
    if (confirm('Initiate M-Pesa STK Push disbursement to the supplier?')) {
        processingOrderId.value = orderId;
        router.post(route('payments.initiate', orderId), {}, {
            onFinish: () => {
                processingOrderId.value = null;
            },
        });
    }
};
</script>

<template>
    <Head title="ProcureFlow Purchase Orders & Payments" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">
                Purchase Orders & M-Pesa Settlements
            </h2>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
                <div class="overflow-hidden rounded-lg bg-white shadow-sm border border-gray-200">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left font-semibold text-gray-600">PO #</th>
                                <th class="px-4 py-3 text-left font-semibold text-gray-600">RFQ Title</th>
                                <th class="px-4 py-3 text-left font-semibold text-gray-600">Supplier</th>
                                <th class="px-4 py-3 text-left font-semibold text-gray-600">M-Pesa Phone</th>
                                <th class="px-4 py-3 text-right font-semibold text-gray-600">Amount (KES)</th>
                                <th class="px-4 py-3 text-center font-semibold text-gray-600">PO Status</th>
                                <th class="px-4 py-3 text-right font-semibold text-gray-600">Settlement</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <tr v-for="po in purchaseOrders" :key="po.id">
                                <td class="px-4 py-3 font-bold text-gray-900">PO-{{ po.id }}</td>
                                <td class="px-4 py-3 text-gray-700">{{ po.rfq?.title }}</td>
                                <td class="px-4 py-3 text-gray-700">{{ po.supplier?.company_name }}</td>
                                <td class="px-4 py-3 font-mono text-xs text-gray-600">{{ po.supplier?.phone_number }}</td>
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
                                <td class="px-4 py-3 text-right">
                                    <!-- Finance Admin STK Push Button -->
                                    <button
                                        v-if="user.role === 'finance_admin' && po.status === 'issued'"
                                        @click="triggerMpesaPayment(po.id)"
                                        :disabled="processingOrderId === po.id"
                                        class="rounded-md bg-green-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-green-700 disabled:opacity-50"
                                    >
                                        {{ processingOrderId === po.id ? 'Sending STK...' : 'Pay via M-Pesa' }}
                                    </button>

                                    <!-- Completed Receipt Reference -->
                                    <span
                                        v-else-if="po.status === 'fulfilled' && po.payments?.length"
                                        class="font-mono text-xs text-green-700 font-semibold"
                                    >
                                        Paid ({{ po.payments[po.payments.length - 1].transaction_reference }})
                                    </span>

                                    <span v-else class="text-xs text-gray-400">
                                        {{ po.status === 'issued' ? 'Awaiting Finance' : '—' }}
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
