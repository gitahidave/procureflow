<script setup>
import { Head, Link } from '@inertiajs/vue3';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';

defineProps({
    canLogin: {
        type: Boolean,
        default: true,
    },
    canRegister: {
        type: Boolean,
        default: true,
    },
});

const highlights = [
    {
        title: 'Itemized RFQs & Competitive Bidding',
        description:
            'Buyers publish structured Requests for Quotation with line-item budgets, and verified suppliers submit competitive quotes before deadlines.',
    },
    {
        title: 'Awarding & Purchase Order Lifecycle',
        description:
            'Compare supplier bids side by side, award winning quotes in one click, issue Purchase Orders, and verify deliveries.',
    },
    {
        title: 'KRA eTIMS & Tax-Ready CSV Exports',
        description:
            'Track fiscal invoice numbers, KRA PINs, and VAT breakdowns with tailored Buyer Purchase and Supplier Sales CSV reports.',
    },
    {
        title: 'M-Pesa & Audit-Ready Settlements',
        description:
            'Streamline supplier payouts and maintain a clear audit log across RFQs, Purchase Orders, and payment records.',
    },
];
</script>

<template>

    <Head title="ProcureFlow — Smart B2B Procurement for Kenya" />

    <div class="min-h-screen bg-slate-50 text-slate-900 flex flex-col">
        <!-- Top Navigation -->
        <header class="border-b border-slate-200 bg-white">
            <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-4 sm:px-6 lg:px-8">
                <div class="flex items-center gap-2.5">
                    <Link href="/" class="inline-flex items-center focus:outline-none">
                        <ApplicationLogo class="h-8 w-auto" />
                    </Link>
                    <span
                        class="hidden rounded-full border border-indigo-200 bg-indigo-50 px-2.5 py-0.5 text-xs font-medium text-indigo-700 sm:inline-block">
                        Kenya B2B SaaS
                    </span>
                </div>

                <nav v-if="canLogin" class="flex items-center gap-3">
                    <Link v-if="$page.props.auth?.user" :href="route('rfqs.index')"
                        class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 transition">
                        Open Workspace →
                    </Link>

                    <template v-else>
                        <Link :href="route('login')"
                            class="rounded-md px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100 transition">
                            Log in
                        </Link>
                        <Link v-if="canRegister" :href="route('register')"
                            class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 transition">
                            Get Started
                        </Link>
                    </template>
                </nav>
            </div>
        </header>

        <!-- Hero Section -->
        <main class="flex-1">
            <section class="relative overflow-hidden bg-white border-b border-slate-200">
                <!-- Soft Indigo & Emerald Ambient Accents -->
                <div aria-hidden="true"
                    class="pointer-events-none absolute -top-24 -left-24 h-80 w-80 rounded-full bg-indigo-200/50 blur-3xl" />
                <div aria-hidden="true"
                    class="pointer-events-none absolute -bottom-24 right-1/4 h-72 w-72 rounded-full bg-emerald-200/45 blur-3xl" />

                <div class="relative mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8 lg:py-20">
                    <div class="grid grid-cols-1 gap-10 lg:grid-cols-12 lg:items-center">
                        <div class="lg:col-span-7 space-y-6">
                            <div
                                class="inline-flex items-center gap-2 rounded-full border border-indigo-200 bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-800">
                                <span class="h-2 w-2 rounded-full bg-emerald-600"></span>
                                End-to-End Procurement &amp; Tax Compliance
                            </div>

                            <h1 class="text-3xl font-extrabold tracking-tight text-slate-900 sm:text-5xl">
                                Transparent B2B Procurement Built for Kenyan Businesses.
                            </h1>

                            <p class="max-w-2xl text-base leading-relaxed text-slate-600 sm:text-lg">
                                ProcureFlow connects Buyers and Suppliers on a single multi-tenant platform—covering
                                itemized
                                RFQs, bid evaluation, Purchase Orders, delivery verification, and KRA eTIMS-ready tax
                                exports.
                            </p>

                            <div class="flex flex-wrap items-center gap-3 pt-2">
                                <Link v-if="$page.props.auth?.user" :href="route('rfqs.index')"
                                    class="rounded-md bg-indigo-600 px-5 py-3 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 transition">
                                    Go to RFQs &amp; Bids
                                </Link>
                                <template v-else>
                                    <Link v-if="canRegister" :href="route('register')"
                                        class="rounded-md bg-indigo-600 px-5 py-3 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 transition">
                                        Register Organization
                                    </Link>
                                    <Link v-if="canLogin" :href="route('login')"
                                        class="rounded-md border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50 transition">
                                        Sign In to Portal
                                    </Link>
                                </template>
                            </div>
                        </div>

                        <!-- Right Summary Card -->
                        <div class="lg:col-span-5">
                            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm space-y-4">
                                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500">
                                        Procurement Workflow
                                    </span>
                                    <span
                                        class="rounded border border-amber-200 bg-amber-50 px-2 py-0.5 text-xs font-semibold text-amber-700">
                                        Multi-Tenant RBAC
                                    </span>
                                </div>

                                <ol class="space-y-3 text-sm">
                                    <li class="flex items-start gap-3">
                                        <span
                                            class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-indigo-100 text-xs font-bold text-indigo-800">1</span>
                                        <div>
                                            <p class="font-semibold text-slate-800">Publish Itemized RFQ</p>
                                            <p class="text-xs text-slate-500">Buyers define line items, budgets, and
                                                submission
                                                deadlines.</p>
                                        </div>
                                    </li>
                                    <li class="flex items-start gap-3">
                                        <span
                                            class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-indigo-100 text-xs font-bold text-indigo-800">2</span>
                                        <div>
                                            <p class="font-semibold text-slate-800">Compare Supplier Quotes</p>
                                            <p class="text-xs text-slate-500">Suppliers submit priced bids and delivery
                                                timelines.</p>
                                        </div>
                                    </li>
                                    <li class="flex items-start gap-3">
                                        <span
                                            class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-indigo-100 text-xs font-bold text-indigo-800">3</span>
                                        <div>
                                            <p class="font-semibold text-slate-800">Award PO &amp; Verify Delivery</p>
                                            <p class="text-xs text-slate-500">Generate Purchase Orders and confirm goods
                                                received.</p>
                                        </div>
                                    </li>
                                    <li class="flex items-start gap-3">
                                        <span
                                            class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-xs font-bold text-emerald-800">4</span>
                                        <div>
                                            <p class="font-semibold text-slate-800">eTIMS &amp; CSV Accounting Exports
                                            </p>
                                            <p class="text-xs text-slate-500">Download Buyer Purchase &amp; Supplier
                                                Sales CSVs
                                                with KRA PINs.</p>
                                        </div>
                                    </li>
                                </ol>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Feature Grid -->
            <section class="bg-slate-50 py-12">
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4">
                        <div v-for="item in highlights" :key="item.title"
                            class="rounded-lg border border-slate-200 bg-white p-5 shadow-2xs">
                            <h3 class="text-sm font-bold text-slate-900">{{ item.title }}</h3>
                            <p class="mt-2 text-xs leading-relaxed text-slate-600">{{ item.description }}</p>
                        </div>
                    </div>
                </div>
            </section>
        </main>

        <!-- Footer -->
        <footer class="border-t border-slate-200 bg-white py-4">
            <div
                class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3 px-4 text-xs text-slate-500 sm:px-6 lg:px-8">
                <div class="flex flex-wrap items-center gap-2">
                    <Link href="/" class="inline-flex items-center focus:outline-none">
                        <ApplicationLogo class="h-6 w-auto" />
                    </Link>
                    <span>— Multi-Tenant B2B Procurement for Modern Teams</span>
                </div>

                <div class="flex flex-wrap items-center gap-4">
                    <span>
                        Built by <span class="font-medium text-slate-700">David Gitahi</span>
                    </span>
                    <span class="text-slate-300">|</span>
                    <a href="mailto:gitahidavid07@gmail.com" class="transition-colors hover:text-emerald-600">
                        Email
                    </a>
                    <a href="https://linkedin.com/in/davidgitahi" target="_blank" rel="noopener noreferrer"
                        class="transition-colors hover:text-emerald-600">
                        LinkedIn
                    </a>
                    <a href="https://github.com/gitahidave" target="_blank" rel="noopener noreferrer"
                        class="transition-colors hover:text-emerald-600">
                        GitHub
                    </a>
                    <span class="text-slate-400">© {{ new Date().getFullYear() }}</span>
                </div>
            </div>
        </footer>
    </div>
</template>
