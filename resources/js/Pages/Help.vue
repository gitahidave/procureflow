<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, usePage, Link } from '@inertiajs/vue3';
import { ref, computed } from 'vue';

const user = computed(() => usePage().props.auth.user);

// Default active tab to the logged-in user's role
const activeTab = ref(user.value?.role || 'buyer');
const searchQuery = ref('');
const openFaqIndex = ref(0);

const roleGuides = {
    buyer: {
        title: 'Procurement Officer (Buyer) Guide',
        subtitle: 'Create itemized requisitions, evaluate competitive bids, and award Purchase Orders.',
        steps: [
            {
                step: '01',
                title: 'Create an Itemized RFQ',
                desc: 'Navigate to "RFQs & Bidding" and click "+ Create New RFQ". Enter the requisition title, category, budget ceiling (KES), submission deadline, and add one or more line items with target quantities.',
            },
            {
                step: '02',
                title: 'Review Incoming Supplier Quotes',
                desc: 'Open your published RFQ card to inspect submitted supplier bids. Compare total bid amounts, promised delivery timelines (in days), and vendor compliance notes.',
            },
            {
                step: '03',
                title: 'Award Winning Bid & Issue PO',
                desc: 'Click "Award & Issue PO" on the best quote. ProcureFlow automatically marks the winning bid as accepted, rejects competing bids, generates a formal Purchase Order, and queues an email alert to the supplier.',
            },
        ],
    },
    supplier: {
        title: 'Supplier / Vendor Guide',
        subtitle: 'Browse open requisitions, submit competitive quotes, and track M-Pesa settlements.',
        steps: [
            {
                step: '01',
                title: 'Browse Open RFQs',
                desc: 'Visit "RFQs & Bidding" to view active requisitions marked with an OPEN badge. Review the requested line items, quantities, and submission deadline.',
            },
            {
                step: '02',
                title: 'Submit a Competitive Bid',
                desc: 'Click "Submit Bid" on any open RFQ. Enter your total quote in KES, estimated delivery timeline in days, and any relevant tax compliance or warranty notes.',
            },
            {
                step: '03',
                title: 'Track Purchase Orders & Payouts',
                desc: 'Once a buyer awards your bid, you will receive an automated email notification. Track your active orders and M-Pesa receipt references under the "Purchase Orders" tab.',
            },
        ],
    },
    finance_admin: {
        title: 'Finance Admin Guide',
        subtitle: 'Audit approved Purchase Orders, authorize M-Pesa disbursements, and monitor spend.',
        steps: [
            {
                step: '01',
                title: 'Audit Issued Purchase Orders',
                desc: 'Open "Purchase Orders" to view all POs generated from awarded RFQs. Verify the supplier company name, registered M-Pesa phone number, and approved total amount.',
            },
            {
                step: '02',
                title: 'Initiate M-Pesa STK Push Settlement',
                desc: 'Click "Pay via M-Pesa" on any PO with an ISSUED status. ProcureFlow triggers a Safaricom Daraja API STK Push prompt to authorize the disbursement.',
            },
            {
                step: '03',
                title: 'Verify Callback & Analytics',
                desc: 'Once the M-Pesa PIN prompt is confirmed, Safaricom sends a webhook callback that records the official M-Pesa Receipt Number, marks the PO as FULFILLED, and updates your Dashboard spend charts.',
            },
        ],
    },
};

const faqs = [
    {
        q: 'What phone number format is required for M-Pesa disbursements?',
        a: 'All supplier accounts must register a valid Safaricom M-Pesa number in international format without the plus sign (e.g., 254712345678). Numbers starting with 07... will fail Daraja API validation.',
    },
    {
        q: 'How are high-value corporate settlements exceeding M-Pesa limits handled?',
        a: 'ProcureFlow processes vendor deposits and standard B2B invoices natively in KES via M-Pesa Daraja API. High-value settlements exceeding Safaricom per-transaction limits (KES 250,000) are flagged for external bank transfer (RTGS/EFT) via manual invoice processing.',
    },
    {
        q: 'Can an RFQ be modified or awarded to multiple suppliers?',
        a: 'Each RFQ is awarded to a single winning supplier to maintain clean 1-to-1 Purchase Order accountability. Once a bid is awarded, the RFQ closes automatically and remaining pending bids are marked as rejected.',
    },
    {
        q: 'Why does a Purchase Order say "Awaiting Finance" after a bid is awarded?',
        a: 'To enforce separation of duties (RBAC), Procurement Officers create RFQs and award bids, while only users with the Finance Admin role can authorize M-Pesa cash disbursements.',
    },
];

const filteredFaqs = computed(() => {
    if (!searchQuery.value.trim()) return faqs;
    const term = searchQuery.value.toLowerCase();
    return faqs.filter(
        (item) => item.q.toLowerCase().includes(term) || item.a.toLowerCase().includes(term)
    );
});
</script>

<template>
    <Head title="Help & User Guide" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h2 class="text-xl font-semibold leading-tight text-gray-800">
                        ProcureFlow Help Center & Documentation
                    </h2>
                    <p class="text-xs text-gray-500 mt-0.5">
                        Role-based workflow guides, M-Pesa settlement rules, and troubleshooting
                    </p>
                </div>

                <Link
                    :href="route('dashboard')"
                    class="rounded-md border border-gray-300 bg-white px-3.5 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50"
                >
                    ← Back to Dashboard
                </Link>
            </div>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-5xl space-y-8 sm:px-6 lg:px-8">
                <!-- Role Switcher Tabs -->
                <div class="rounded-lg bg-white p-6 shadow-sm border border-gray-200">
                    <div class="flex flex-wrap items-center justify-between gap-4 border-b pb-4">
                        <h3 class="text-sm font-bold uppercase tracking-wider text-gray-700">
                            Interactive Workflow Guides
                        </h3>

                        <div class="flex rounded-lg bg-gray-100 p-1">
                            <button
                                @click="activeTab = 'buyer'"
                                :class="activeTab === 'buyer' ? 'bg-white text-indigo-600 shadow-sm' : 'text-gray-600 hover:text-gray-900'"
                                class="rounded-md px-3 py-1.5 text-xs font-semibold transition"
                            >
                                Procurement Officer
                            </button>
                            <button
                                @click="activeTab = 'supplier'"
                                :class="activeTab === 'supplier' ? 'bg-white text-emerald-600 shadow-sm' : 'text-gray-600 hover:text-gray-900'"
                                class="rounded-md px-3 py-1.5 text-xs font-semibold transition"
                            >
                                Supplier / Vendor
                            </button>
                            <button
                                @click="activeTab = 'finance_admin'"
                                :class="activeTab === 'finance_admin' ? 'bg-white text-amber-600 shadow-sm' : 'text-gray-600 hover:text-gray-900'"
                                class="rounded-md px-3 py-1.5 text-xs font-semibold transition"
                            >
                                Finance Admin
                            </button>
                        </div>
                    </div>

                    <!-- Selected Role Steps -->
                    <div class="mt-6">
                        <h4 class="text-lg font-bold text-gray-900">{{ roleGuides[activeTab].title }}</h4>
                        <p class="text-sm text-gray-500 mt-1">{{ roleGuides[activeTab].subtitle }}</p>

                        <div class="mt-6 grid grid-cols-1 gap-4 md:grid-cols-3">
                            <div
                                v-for="item in roleGuides[activeTab].steps"
                                :key="item.step"
                                class="rounded-lg border border-gray-200 bg-gray-50 p-4"
                            >
                                <span class="inline-block rounded bg-indigo-100 px-2 py-0.5 font-mono text-xs font-bold text-indigo-700">
                                    STEP {{ item.step }}
                                </span>
                                <h5 class="mt-3 font-bold text-gray-900 text-sm">{{ item.title }}</h5>
                                <p class="mt-2 text-xs leading-relaxed text-gray-600">{{ item.desc }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Searchable FAQs -->
                <div class="rounded-lg bg-white p-6 shadow-sm border border-gray-200">
                    <div class="flex flex-wrap items-center justify-between gap-4 mb-4">
                        <h3 class="text-sm font-bold uppercase tracking-wider text-gray-700">
                            Frequently Asked Questions
                        </h3>

                        <input
                            v-model="searchQuery"
                            type="text"
                            placeholder="Search help topics (e.g., M-Pesa, limits, RBAC)..."
                            class="w-full sm:w-72 rounded-md border-gray-300 text-xs focus:border-indigo-500 focus:ring-indigo-500"
                        />
                    </div>

                    <div v-if="filteredFaqs.length" class="divide-y divide-gray-200">
                        <div v-for="(faq, idx) in filteredFaqs" :key="idx" class="py-3.5">
                            <button
                                @click="openFaqIndex = openFaqIndex === idx ? null : idx"
                                class="flex w-full items-center justify-between text-left"
                            >
                                <span class="text-sm font-semibold text-gray-900">{{ faq.q }}</span>
                                <span class="ml-4 font-mono text-gray-400 text-sm">
                                    {{ openFaqIndex === idx ? '−' : '+' }}
                                </span>
                            </button>
                            <p v-if="openFaqIndex === idx" class="mt-2 text-xs leading-relaxed text-gray-600">
                                {{ faq.a }}
                            </p>
                        </div>
                    </div>

                    <p v-else class="py-6 text-center text-xs text-gray-400">
                        No help articles match "{{ searchQuery }}".
                    </p>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
