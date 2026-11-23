<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, usePage, router } from '@inertiajs/vue3';
import { ref, computed, watch } from 'vue';

const props = defineProps({
    rfqs: Array,
    categories: {
        type: Array,
        default: () => [],
    },
    filters: {
        type: Object,
        default: () => ({
            search: '',
            category: '',
            status: '',
        }),
    },
});

const user = computed(() => usePage().props.auth.user);

// --- Search & Filtering ---
const search = ref(props.filters.search ?? '');
const category = ref(props.filters.category ?? '');
const status = ref(props.filters.status ?? '');

let searchTimeout = null;

const applyFilters = () => {
    router.get(
        route('rfqs.index'),
        {
            search: search.value.trim() || undefined,
            category: category.value || undefined,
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

watch([category, status], () => {
    applyFilters();
});

const clearFilters = () => {
    search.value = '';
    category.value = '';
    status.value = '';
    applyFilters();
};

const hasActiveFilters = computed(() => {
    return Boolean(search.value.trim() || category.value || status.value);
});

const exportUrl = computed(() => {
    return route('exports.rfqs', {
        search: search.value.trim() || undefined,
        category: category.value || undefined,
        status: status.value || undefined,
    });
});

// --- Buyer: Dynamic Itemized RFQ Create Form ---
const showCreateModal = ref(false);
const rfqForm = useForm({
    title: '',
    category: 'IT & Hardware',
    budget: '',
    deadline: '',
    items: [{ item_name: '', quantity: 1, unit_price: '' }],
});

const addCreateItemRow = () => {
    rfqForm.items.push({ item_name: '', quantity: 1, unit_price: '' });
};

const removeCreateItemRow = (index) => {
    if (rfqForm.items.length > 1) {
        rfqForm.items.splice(index, 1);
    }
};

const submitRfq = () => {
    rfqForm.post(route('rfqs.store'), {
        onSuccess: () => {
            showCreateModal.value = false;
            rfqForm.reset();
        },
    });
};

// --- Buyer: Edit & Delete Open RFQ ---
const editingRfq = ref(null);
const editRfqForm = useForm({
    title: '',
    category: '',
    budget: '',
    deadline: '',
    items: [],
});

const canManageRfq = (rfq) => {
    return (
        user.value?.role === 'buyer' &&
        user.value?.id === rfq.user_id &&
        rfq.status === 'open' &&
        !(rfq.bids?.length > 0)
    );
};

const formatDateInput = (dateValue) => {
    if (!dateValue) return '';
    return String(dateValue).slice(0, 10);
};

const openEditModal = (rfq) => {
    editingRfq.value = rfq;
    editRfqForm.clearErrors();
    editRfqForm.title = rfq.title;
    editRfqForm.category = rfq.category;
    editRfqForm.budget = rfq.budget;
    editRfqForm.deadline = formatDateInput(rfq.deadline);
    editRfqForm.items = rfq.items?.length
        ? rfq.items.map((item) => ({
              item_name: item.item_name,
              quantity: item.quantity,
              unit_price: item.unit_price,
          }))
        : [{ item_name: '', quantity: 1, unit_price: '' }];
};

const closeEditModal = () => {
    editingRfq.value = null;
    editRfqForm.reset();
    editRfqForm.clearErrors();
};

const addEditItemRow = () => {
    editRfqForm.items.push({ item_name: '', quantity: 1, unit_price: '' });
};

const removeEditItemRow = (index) => {
    if (editRfqForm.items.length > 1) {
        editRfqForm.items.splice(index, 1);
    }
};

const updateRfq = () => {
    if (!editingRfq.value) return;

    editRfqForm.put(route('rfqs.update', editingRfq.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            closeEditModal();
        },
    });
};

const deleteRfq = (rfq) => {
    if (confirm(`Delete RFQ "${rfq.title}"? This action cannot be undone.`)) {
        router.delete(route('rfqs.destroy', rfq.id), {
            preserveScroll: true,
        });
    }
};

// --- Buyer: Award Winning Bid ---
const awardBid = (bidId) => {
    if (confirm('Award this bid and generate a formal Purchase Order?')) {
        router.post(route('bids.award', bidId));
    }
};

// --- Supplier: Submit Quote Modal ---
const activeRfqForBid = ref(null);
const bidForm = useForm({
    bid_amount: '',
    delivery_days: '',
    proposal_notes: '',
});

const openBidModal = (rfq) => {
    activeRfqForBid.value = rfq;
    bidForm.reset();
};

const submitBid = () => {
    bidForm.post(route('bids.store', activeRfqForBid.value.id), {
        onSuccess: () => {
            activeRfqForBid.value = null;
            bidForm.reset();
        },
    });
};
</script>

<template>
    <Head title="ProcureFlow RFQs" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-xl font-semibold leading-tight text-gray-800">
                    Requests for Quotation (RFQs)
                </h2>
                <div class="flex items-center gap-3">
                    <a
                        :href="exportUrl"
                        class="rounded-md border border-gray-300 bg-white px-3.5 py-2 text-xs font-semibold text-gray-700 shadow-sm hover:bg-gray-50"
                    >
                        ↓ Export CSV
                    </a>
                    <button
                        v-if="user.role === 'buyer'"
                        @click="showCreateModal = true"
                        class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-indigo-700"
                    >
                        + Create New RFQ
                    </button>
                </div>
            </div>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
                <!-- Search & Filter Toolbar -->
                <div class="rounded-lg bg-white p-4 shadow-sm border border-gray-200 grid grid-cols-1 gap-3 sm:grid-cols-12 items-center">
                    <div class="sm:col-span-5">
                        <label for="rfq-search" class="sr-only">Search RFQs</label>
                        <input
                            id="rfq-search"
                            v-model="search"
                            type="text"
                            placeholder="Search title, line item, or company..."
                            class="w-full rounded-md border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                        />
                    </div>

                    <div class="sm:col-span-3">
                        <label for="rfq-category" class="sr-only">Filter by Category</label>
                        <select
                            id="rfq-category"
                            v-model="category"
                            class="w-full rounded-md border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                        >
                            <option value="">All Categories</option>
                            <option v-for="cat in categories" :key="cat" :value="cat">
                                {{ cat }}
                            </option>
                        </select>
                    </div>

                    <div class="sm:col-span-2">
                        <label for="rfq-status" class="sr-only">Filter by Status</label>
                        <select
                            id="rfq-status"
                            v-model="status"
                            class="w-full rounded-md border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                        >
                            <option value="">All Statuses</option>
                            <option value="open">Open</option>
                            <option value="awarded">Awarded</option>
                            <option value="closed">Closed</option>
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

                <!-- RFQ Cards -->
                <div
                    v-for="rfq in rfqs"
                    :key="rfq.id"
                    class="overflow-hidden rounded-lg bg-white p-6 shadow-sm border border-gray-200"
                >
                    <div class="flex flex-wrap items-start justify-between gap-4 border-b pb-4">
                        <div>
                            <div class="flex items-center gap-3">
                                <h3 class="text-lg font-bold text-gray-900">{{ rfq.title }}</h3>
                                <span
                                    :class="{
                                        'bg-green-100 text-green-800': rfq.status === 'open',
                                        'bg-blue-100 text-blue-800': rfq.status === 'awarded',
                                        'bg-gray-100 text-gray-800': rfq.status === 'closed',
                                    }"
                                    class="rounded-full px-2.5 py-0.5 text-xs font-semibold uppercase"
                                >
                                    {{ rfq.status }}
                                </span>
                            </div>
                            <p class="mt-1 text-sm text-gray-500">
                                Category: <span class="font-medium text-gray-700">{{ rfq.category }}</span> •
                                Buyer: <span class="font-medium text-gray-700">{{ rfq.buyer?.company_name }}</span> •
                                Deadline: <span class="font-medium text-gray-700">{{ new Date(rfq.deadline).toLocaleDateString() }}</span>
                            </p>
                        </div>

                        <div class="text-right">
                            <p class="text-xs uppercase text-gray-400">Est. Budget</p>
                            <p class="text-lg font-bold text-gray-900">KES {{ Number(rfq.budget).toLocaleString() }}</p>

                            <div class="mt-2 flex flex-wrap justify-end gap-2">
                                <button
                                    v-if="user.role === 'supplier' && rfq.status === 'open'"
                                    @click="openBidModal(rfq)"
                                    class="rounded-md bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700"
                                >
                                    Submit Bid
                                </button>

                                <button
                                    v-if="canManageRfq(rfq)"
                                    type="button"
                                    @click="openEditModal(rfq)"
                                    class="rounded-md border border-gray-300 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50"
                                >
                                    Edit
                                </button>

                                <button
                                    v-if="canManageRfq(rfq)"
                                    type="button"
                                    @click="deleteRfq(rfq)"
                                    class="rounded-md bg-red-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-red-700"
                                >
                                    Delete
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Line Items Table -->
                    <div class="mt-4">
                        <h4 class="text-xs font-semibold uppercase tracking-wider text-gray-500 mb-2">Line Items</h4>
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-3 py-2 text-left font-medium text-gray-600">Item</th>
                                    <th class="px-3 py-2 text-right font-medium text-gray-600">Qty</th>
                                    <th class="px-3 py-2 text-right font-medium text-gray-600">Target Unit Price (KES)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                <tr v-for="item in rfq.items" :key="item.id">
                                    <td class="px-3 py-2 text-gray-800">{{ item.item_name }}</td>
                                    <td class="px-3 py-2 text-right text-gray-600">{{ item.quantity }}</td>
                                    <td class="px-3 py-2 text-right text-gray-600">{{ Number(item.unit_price).toLocaleString() }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Incoming Bids (Visible to Buyer) -->
                    <div v-if="user.role === 'buyer' && rfq.bids?.length" class="mt-6 border-t pt-4">
                        <h4 class="text-xs font-semibold uppercase tracking-wider text-gray-500 mb-3">
                            Submitted Supplier Bids ({{ rfq.bids.length }})
                        </h4>
                        <div class="space-y-2">
                            <div
                                v-for="bid in rfq.bids"
                                :key="bid.id"
                                class="flex items-center justify-between rounded-md border p-3 bg-gray-50"
                            >
                                <div>
                                    <p class="font-semibold text-gray-800">
                                        KES {{ Number(bid.bid_amount).toLocaleString() }}
                                        <span class="text-xs font-normal text-gray-500">({{ bid.delivery_days }} days delivery)</span>
                                    </p>
                                    <p v-if="bid.proposal_notes" class="text-xs text-gray-600 mt-0.5">{{ bid.proposal_notes }}</p>
                                </div>

                                <div class="flex items-center gap-3">
                                    <span
                                        :class="{
                                            'text-amber-600': bid.status === 'pending',
                                            'text-green-600 font-bold': bid.status === 'accepted',
                                            'text-red-500': bid.status === 'rejected',
                                        }"
                                        class="text-xs uppercase"
                                    >
                                        {{ bid.status }}
                                    </span>

                                    <button
                                        v-if="rfq.status === 'open' && bid.status === 'pending'"
                                        @click="awardBid(bid.id)"
                                        class="rounded bg-indigo-600 px-3 py-1 text-xs font-medium text-white hover:bg-indigo-700"
                                    >
                                        Award & Issue PO
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Empty State -->
                <div
                    v-if="!rfqs?.length"
                    class="rounded-lg bg-white p-8 text-center shadow-sm border border-gray-200"
                >
                    <p class="text-sm font-medium text-gray-700">
                        {{ hasActiveFilters ? 'No RFQs match your current search or filter criteria.' : 'No RFQs have been published yet.' }}
                    </p>
                    <button
                        v-if="hasActiveFilters"
                        type="button"
                        @click="clearFilters"
                        class="mt-3 rounded-md bg-indigo-600 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700"
                    >
                        Clear Filters
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal: Create RFQ (Buyer) -->
        <div v-if="showCreateModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div class="w-full max-w-2xl rounded-lg bg-white p-6 shadow-xl max-h-[90vh] overflow-y-auto">
                <h3 class="text-lg font-bold text-gray-900 mb-4">Create Itemized RFQ</h3>
                <form @submit.prevent="submitRfq" class="space-y-4">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="block text-xs font-medium text-gray-700">RFQ Title</label>
                            <input v-model="rfqForm.title" type="text" required class="mt-1 w-full rounded-md border-gray-300 text-sm" />
                            <p v-if="rfqForm.errors.title" class="mt-1 text-xs text-red-600">{{ rfqForm.errors.title }}</p>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-700">Category</label>
                            <input v-model="rfqForm.category" type="text" required class="mt-1 w-full rounded-md border-gray-300 text-sm" />
                            <p v-if="rfqForm.errors.category" class="mt-1 text-xs text-red-600">{{ rfqForm.errors.category }}</p>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-700">Total Budget (KES)</label>
                            <input v-model="rfqForm.budget" type="number" step="0.01" required class="mt-1 w-full rounded-md border-gray-300 text-sm" />
                            <p v-if="rfqForm.errors.budget" class="mt-1 text-xs text-red-600">{{ rfqForm.errors.budget }}</p>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-700">Submission Deadline</label>
                            <input v-model="rfqForm.deadline" type="date" required class="mt-1 w-full rounded-md border-gray-300 text-sm" />
                            <p v-if="rfqForm.errors.deadline" class="mt-1 text-xs text-red-600">{{ rfqForm.errors.deadline }}</p>
                        </div>
                    </div>

                    <!-- Dynamic Line Items -->
                    <div class="border-t pt-4">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-bold uppercase text-gray-600">Line Items</span>
                            <button type="button" @click="addCreateItemRow" class="text-xs font-semibold text-indigo-600 hover:underline">
                                + Add Line Item
                            </button>
                        </div>

                        <div v-for="(item, idx) in rfqForm.items" :key="idx" class="grid grid-cols-12 gap-2 mb-2 items-center">
                            <input v-model="item.item_name" placeholder="Item description" required class="col-span-6 rounded-md border-gray-300 text-sm" />
                            <input v-model="item.quantity" type="number" min="1" placeholder="Qty" required class="col-span-2 rounded-md border-gray-300 text-sm" />
                            <input v-model="item.unit_price" type="number" step="0.01" placeholder="Unit KES" required class="col-span-3 rounded-md border-gray-300 text-sm" />
                            <button type="button" @click="removeCreateItemRow(idx)" class="col-span-1 text-red-500 text-sm font-bold">✕</button>
                        </div>
                        <p v-if="rfqForm.errors.items" class="mt-1 text-xs text-red-600">{{ rfqForm.errors.items }}</p>
                    </div>

                    <div class="flex justify-end gap-3 pt-4 border-t">
                        <button type="button" @click="showCreateModal = false" class="rounded-md border px-4 py-2 text-sm text-gray-600">Cancel</button>
                        <button type="submit" :disabled="rfqForm.processing" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">
                            Publish RFQ
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal: Edit Open RFQ (Owning Buyer) -->
        <div v-if="editingRfq" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div class="w-full max-w-2xl rounded-lg bg-white p-6 shadow-xl max-h-[90vh] overflow-y-auto">
                <h3 class="text-lg font-bold text-gray-900 mb-4">Edit RFQ: {{ editingRfq.title }}</h3>
                <form @submit.prevent="updateRfq" class="space-y-4">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="block text-xs font-medium text-gray-700">RFQ Title</label>
                            <input v-model="editRfqForm.title" type="text" required class="mt-1 w-full rounded-md border-gray-300 text-sm" />
                            <p v-if="editRfqForm.errors.title" class="mt-1 text-xs text-red-600">{{ editRfqForm.errors.title }}</p>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-700">Category</label>
                            <input v-model="editRfqForm.category" type="text" required class="mt-1 w-full rounded-md border-gray-300 text-sm" />
                            <p v-if="editRfqForm.errors.category" class="mt-1 text-xs text-red-600">{{ editRfqForm.errors.category }}</p>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-700">Total Budget (KES)</label>
                            <input v-model="editRfqForm.budget" type="number" step="0.01" required class="mt-1 w-full rounded-md border-gray-300 text-sm" />
                            <p v-if="editRfqForm.errors.budget" class="mt-1 text-xs text-red-600">{{ editRfqForm.errors.budget }}</p>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-700">Submission Deadline</label>
                            <input v-model="editRfqForm.deadline" type="date" required class="mt-1 w-full rounded-md border-gray-300 text-sm" />
                            <p v-if="editRfqForm.errors.deadline" class="mt-1 text-xs text-red-600">{{ editRfqForm.errors.deadline }}</p>
                        </div>
                    </div>

                    <!-- Dynamic Line Items -->
                    <div class="border-t pt-4">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-bold uppercase text-gray-600">Line Items</span>
                            <button type="button" @click="addEditItemRow" class="text-xs font-semibold text-indigo-600 hover:underline">
                                + Add Line Item
                            </button>
                        </div>

                        <div v-for="(item, idx) in editRfqForm.items" :key="idx" class="grid grid-cols-12 gap-2 mb-2 items-center">
                            <input v-model="item.item_name" placeholder="Item description" required class="col-span-6 rounded-md border-gray-300 text-sm" />
                            <input v-model="item.quantity" type="number" min="1" placeholder="Qty" required class="col-span-2 rounded-md border-gray-300 text-sm" />
                            <input v-model="item.unit_price" type="number" step="0.01" placeholder="Unit KES" required class="col-span-3 rounded-md border-gray-300 text-sm" />
                            <button type="button" @click="removeEditItemRow(idx)" class="col-span-1 text-red-500 text-sm font-bold">✕</button>
                        </div>
                        <p v-if="editRfqForm.errors.items" class="mt-1 text-xs text-red-600">{{ editRfqForm.errors.items }}</p>
                    </div>

                    <div class="flex justify-end gap-3 pt-4 border-t">
                        <button type="button" @click="closeEditModal" class="rounded-md border px-4 py-2 text-sm text-gray-600">Cancel</button>
                        <button type="submit" :disabled="editRfqForm.processing" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">
                            Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal: Submit Bid (Supplier) -->
        <div v-if="activeRfqForBid" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div class="w-full max-w-md rounded-lg bg-white p-6 shadow-xl">
                <h3 class="text-lg font-bold text-gray-900">Submit Quote: {{ activeRfqForBid.title }}</h3>
                <form @submit.prevent="submitBid" class="mt-4 space-y-4">
                    <div>
                        <label class="block text-xs font-medium text-gray-700">Total Bid Amount (KES)</label>
                        <input v-model="bidForm.bid_amount" type="number" step="0.01" required class="mt-1 w-full rounded-md border-gray-300 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-700">Delivery Timeline (Days)</label>
                        <input v-model="bidForm.delivery_days" type="number" min="1" required class="mt-1 w-full rounded-md border-gray-300 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-700">Proposal / Compliance Notes</label>
                        <textarea v-model="bidForm.proposal_notes" rows="3" class="mt-1 w-full rounded-md border-gray-300 text-sm"></textarea>
                    </div>
                    <div class="flex justify-end gap-3 pt-4 border-t">
                        <button type="button" @click="activeRfqForBid = null" class="rounded-md border px-4 py-2 text-sm text-gray-600">Cancel</button>
                        <button type="submit" :disabled="bidForm.processing" class="rounded-md bg-emerald-600 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-700">
                            Submit Quote
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
