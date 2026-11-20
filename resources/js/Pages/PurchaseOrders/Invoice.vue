<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router } from '@inertiajs/vue3';

const props = defineProps({
    order: Object,
});

const printInvoice = () => {
    window.print();
};

const syncEtims = () => {
    router.post(route('purchase-orders.etims-invoice', props.order.id), {}, {
        preserveScroll: true,
    });
};

const buyerPin = props.order.buyer?.company?.kra_pin || props.order.buyer?.kra_pin || 'N/A';
const supplierPin = props.order.supplier?.company?.kra_pin || props.order.supplier?.kra_pin || 'N/A';
const latestPayment = props.order.payments?.length
    ? props.order.payments[props.order.payments.length - 1]
    : null;
</script>

<template>
    <Head :title="`Tax Invoice — ${order.invoice_number || 'PO-' + order.id}`" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-3 print:hidden">
                <h2 class="text-xl font-semibold leading-tight text-gray-800">
                    Electronic Tax Invoice ({{ order.invoice_number || 'PO-' + order.id }})
                </h2>
                <div class="flex items-center gap-3">
                    <button
                        type="button"
                        @click="syncEtims"
                        class="rounded-md border border-indigo-600 px-3.5 py-2 text-xs font-semibold text-indigo-600 hover:bg-indigo-50"
                    >
                        Sync eTIMS Fiscal Record
                    </button>
                    <button
                        type="button"
                        @click="printInvoice"
                        class="rounded-md bg-indigo-600 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-700"
                    >
                        Print / Save PDF
                    </button>
                </div>
            </div>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-4xl rounded-lg bg-white p-8 shadow-sm border border-gray-200 space-y-6">
                <div
                    v-if="order.etims_status === 'simulated'"
                    class="rounded-md bg-amber-50 border border-amber-200 px-4 py-2.5 text-xs text-amber-800"
                >
                    <strong>Demo / Simulation Mode:</strong> Fiscal fields below are simulated locally because no live eTIMS OSCU/VSCU endpoint is configured.
                </div>

                <!-- Header & Fiscal Metadata -->
                <div class="flex flex-wrap justify-between gap-6 border-b pb-6">
                    <div>
                        <p class="text-xs uppercase tracking-wider text-gray-400">Tax Invoice</p>
                        <h3 class="text-2xl font-bold text-gray-900">
                            {{ order.invoice_number || `INV-PO-${order.id}` }}
                        </h3>
                        <p class="text-sm text-gray-600 mt-1">Purchase Order: <strong>PO-{{ order.id }}</strong></p>
                        <p v-if="latestPayment?.transaction_reference" class="text-sm text-gray-600">
                            M-Pesa Receipt: <strong class="font-mono">{{ latestPayment.transaction_reference }}</strong>
                        </p>
                    </div>

                    <div class="text-sm text-right space-y-1">
                        <p class="text-xs font-bold uppercase text-gray-500">eTIMS Control Unit Details</p>
                        <p><span class="text-gray-500">Status:</span> <strong class="uppercase">{{ order.etims_status }}</strong></p>
                        <p><span class="text-gray-500">CU ID:</span> <span class="font-mono">{{ order.etims_cu_id || '—' }}</span></p>
                        <p><span class="text-gray-500">CU Invoice No:</span> <span class="font-mono">{{ order.etims_cu_invoice_no || '—' }}</span></p>
                        <p v-if="order.etims_receipt_signature" class="break-all max-w-xs ml-auto">
                            <span class="text-gray-500">Signature:</span> <span class="font-mono text-xs">{{ order.etims_receipt_signature }}</span>
                        </p>
                    </div>
                </div>

                <!-- Seller & Buyer PINs -->
                <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 border-b pb-6 text-sm">
                    <div>
                        <p class="text-xs font-bold uppercase text-gray-500 mb-1">Supplier (Vendor)</p>
                        <p class="font-semibold text-gray-900">{{ order.supplier?.company_name || order.supplier?.name }}</p>
                        <p class="text-gray-600">KRA PIN: <strong class="font-mono">{{ supplierPin }}</strong></p>
                    </div>
                    <div>
                        <p class="text-xs font-bold uppercase text-gray-500 mb-1">Buyer (Customer)</p>
                        <p class="font-semibold text-gray-900">{{ order.buyer?.company_name || order.buyer?.name }}</p>
                        <p class="text-gray-600">KRA PIN: <strong class="font-mono">{{ buyerPin }}</strong></p>
                    </div>
                </div>

                <!-- Line Items -->
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-3 py-2 text-left font-semibold text-gray-600">Item Description</th>
                            <th class="px-3 py-2 text-right font-semibold text-gray-600">Qty</th>
                            <th class="px-3 py-2 text-right font-semibold text-gray-600">Unit Price (KES)</th>
                            <th class="px-3 py-2 text-right font-semibold text-gray-600">Line Total (KES)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr v-for="item in order.rfq?.items || []" :key="item.id">
                            <td class="px-3 py-2 text-gray-800">{{ item.item_name }}</td>
                            <td class="px-3 py-2 text-right text-gray-600">{{ item.quantity }}</td>
                            <td class="px-3 py-2 text-right text-gray-600">{{ Number(item.unit_price).toLocaleString() }}</td>
                            <td class="px-3 py-2 text-right font-medium text-gray-800">
                                {{ (Number(item.quantity) * Number(item.unit_price)).toLocaleString() }}
                            </td>
                        </tr>
                    </tbody>
                </table>

                <!-- VAT Breakdown -->
                <div class="flex justify-end pt-4 border-t">
                    <div class="w-full max-w-xs space-y-2 text-sm">
                        <div class="flex justify-between text-gray-600">
                            <span>Net Taxable Amount:</span>
                            <span>KES {{ Number(order.subtotal_amount ?? 0).toLocaleString(undefined, { minimumFractionDigits: 2 }) }}</span>
                        </div>
                        <div class="flex justify-between text-gray-600">
                            <span>VAT ({{ Number(order.vat_rate ?? 16) }}%):</span>
                            <span>KES {{ Number(order.vat_amount ?? 0).toLocaleString(undefined, { minimumFractionDigits: 2 }) }}</span>
                        </div>
                        <div class="flex justify-between border-t pt-2 text-base font-bold text-gray-900">
                            <span>Total (Incl. VAT):</span>
                            <span>KES {{ Number(order.total_amount ?? 0).toLocaleString(undefined, { minimumFractionDigits: 2 }) }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
