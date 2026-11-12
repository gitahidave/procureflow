<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    stats: Object,
    monthlySpend: Array,
    topVendors: Array,
});

const user = computed(() => usePage().props.auth.user);

const maxMonthlySpend = computed(() => {
    if (!props.monthlySpend?.length) return 1;
    return Math.max(...props.monthlySpend.map((m) => Number(m.total)), 1);
});

const fulfillmentRate = computed(() => {
    const total = props.stats.issued_pos + props.stats.fulfilled_pos;
    if (total === 0) return 0;
    return Math.round((props.stats.fulfilled_pos / total) * 100);
});
</script>

<template>
    <Head title="Procurement Dashboard" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-xl font-semibold leading-tight text-gray-800">
                        ProcureFlow Analytics & Overview
                    </h2>
                    <p class="text-xs text-gray-500 mt-0.5">
                        Logged in as <span class="font-semibold uppercase">{{ user.role.replace('_', ' ') }}</span> • {{ user.company_name }}
                    </p>
                </div>

                <div class="flex gap-2">
                    <Link
                        :href="route('rfqs.index')"
                        class="rounded-md bg-indigo-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-indigo-700"
                    >
                        Manage RFQs
                    </Link>
                    <Link
                        :href="route('purchase-orders.index')"
                        class="rounded-md bg-gray-800 px-3.5 py-2 text-xs font-semibold text-white hover:bg-gray-900"
                    >
                        Purchase Orders
                    </Link>
                </div>
            </div>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
                <!-- KPI Summary Cards -->
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="rounded-lg bg-white p-5 shadow-sm border border-gray-200">
                        <p class="text-xs font-semibold uppercase text-gray-400">Total M-Pesa Spend</p>
                        <p class="mt-2 text-2xl font-bold text-gray-900">
                            KES {{ Number(stats.total_spend).toLocaleString() }}
                        </p>
                        <p class="mt-1 text-xs text-emerald-600 font-medium">Completed Daraja settlements</p>
                    </div>

                    <div class="rounded-lg bg-white p-5 shadow-sm border border-gray-200">
                        <p class="text-xs font-semibold uppercase text-gray-400">Open RFQs</p>
                        <p class="mt-2 text-2xl font-bold text-indigo-600">{{ stats.open_rfqs }}</p>
                        <p class="mt-1 text-xs text-gray-500">{{ stats.active_bids }} pending supplier bids</p>
                    </div>

                    <div class="rounded-lg bg-white p-5 shadow-sm border border-gray-200">
                        <p class="text-xs font-semibold uppercase text-gray-400">Pending POs</p>
                        <p class="mt-2 text-2xl font-bold text-amber-600">{{ stats.issued_pos }}</p>
                        <p class="mt-1 text-xs text-gray-500">Awaiting Finance M-Pesa payout</p>
                    </div>

                    <div class="rounded-lg bg-white p-5 shadow-sm border border-gray-200">
                        <p class="text-xs font-semibold uppercase text-gray-400">PO Fulfillment Rate</p>
                        <p class="mt-2 text-2xl font-bold text-emerald-600">{{ fulfillmentRate }}%</p>
                        <p class="mt-1 text-xs text-gray-500">{{ stats.fulfilled_pos }} orders settled</p>
                    </div>
                </div>

                <!-- Charts & Vendor Leaderboard -->
                <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                    <!-- Monthly Expenditure Bar Chart -->
                    <div class="rounded-lg bg-white p-6 shadow-sm border border-gray-200">
                        <h3 class="text-sm font-bold uppercase tracking-wider text-gray-700 mb-4">
                            Monthly Procurement Spend (KES)
                        </h3>

                        <div v-if="monthlySpend.length" class="space-y-4">
                            <div v-for="entry in monthlySpend" :key="entry.month">
                                <div class="flex justify-between text-xs font-medium text-gray-600 mb-1">
                                    <span>{{ entry.month }}</span>
                                    <span class="font-bold text-gray-900">KES {{ Number(entry.total).toLocaleString() }}</span>
                                </div>
                                <div class="w-full rounded-full bg-gray-100 h-3">
                                    <div
                                        class="bg-indigo-600 h-3 rounded-full transition-all duration-500"
                                        :style="{ width: `${(Number(entry.total) / maxMonthlySpend) * 100}%` }"
                                    ></div>
                                </div>
                            </div>
                        </div>

                        <p v-else class="text-sm text-gray-400 py-8 text-center">
                            No completed M-Pesa transactions recorded yet.
                        </p>
                    </div>

                    <!-- Top Vendors Table -->
                    <div class="rounded-lg bg-white p-6 shadow-sm border border-gray-200">
                        <h3 class="text-sm font-bold uppercase tracking-wider text-gray-700 mb-4">
                            Top Vendors by Fulfilled Volume
                        </h3>

                        <table v-if="topVendors.length" class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-3 py-2 text-left text-xs font-semibold text-gray-600">Supplier</th>
                                    <th class="px-3 py-2 text-center text-xs font-semibold text-gray-600">Orders</th>
                                    <th class="px-3 py-2 text-right text-xs font-semibold text-gray-600">Disbursed (KES)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                <tr v-for="vendor in topVendors" :key="vendor.supplier_id">
                                    <td class="px-3 py-2.5 font-medium text-gray-800">{{ vendor.supplier?.company_name }}</td>
                                    <td class="px-3 py-2.5 text-center text-gray-600">{{ vendor.completed_orders }}</td>
                                    <td class="px-3 py-2.5 text-right font-semibold text-gray-900">
                                        {{ Number(vendor.total_paid).toLocaleString() }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>

                        <p v-else class="text-sm text-gray-400 py-8 text-center">
                            Vendor rankings will populate once Purchase Orders are settled.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
