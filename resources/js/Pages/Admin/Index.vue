<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, usePage, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    users: Array,
    payments: Array,
    stats: Object,
});

const currentUser = computed(() => usePage().props.auth.user);
const activeTab = ref('users'); // 'users' | 'payments'

// --- Search & Role Filters ---
const userSearch = ref('');
const roleFilter = ref('');
const statusFilter = ref('');
const paymentSearch = ref('');

const filteredUsers = computed(() => {
    return (props.users || []).filter((u) => {
        const matchesRole = !roleFilter.value || u.role === roleFilter.value;
        const matchesStatus = !statusFilter.value || u.status === statusFilter.value;
        const term = userSearch.value.trim().toLowerCase();
        const matchesTerm =
            !term ||
            u.name?.toLowerCase().includes(term) ||
            u.email?.toLowerCase().includes(term) ||
            u.company_name?.toLowerCase().includes(term) ||
            u.kra_pin?.toLowerCase().includes(term);

        return matchesRole && matchesStatus && matchesTerm;
    });
});

const filteredPayments = computed(() => {
    const term = paymentSearch.value.trim().toLowerCase();
    if (!term) return props.payments || [];

    return (props.payments || []).filter(
        (p) =>
            p.transaction_reference?.toLowerCase().includes(term) ||
            p.phone_number?.toLowerCase().includes(term) ||
            String(p.purchase_order_id).includes(term.replace(/^po-/i, '')) ||
            p.purchase_order?.supplier?.company_name?.toLowerCase().includes(term)
    );
});

// --- Create User Modal ---
const showCreateUserModal = ref(false);
const userForm = useForm({
    name: '',
    email: '',
    company_name: '',
    kra_pin: '',
    phone_number: '',
    role: 'buyer',
    status: 'active',
    password: '',
});

const openCreateUserModal = () => {
    userForm.clearErrors();
    showCreateUserModal.value = true;
};

const closeCreateUserModal = () => {
    showCreateUserModal.value = false;
    userForm.clearErrors();
};

const submitNewUser = () => {
    userForm
        .transform((data) => ({
            ...data,
            kra_pin: data.kra_pin ? data.kra_pin.trim().toUpperCase() : '',
            company_name: data.company_name ? data.company_name.trim() : '',
        }))
        .post(route('admin.users.store'), {
            preserveScroll: true,
            onSuccess: () => {
                showCreateUserModal.value = false;
                userForm.reset();
            },
        });
};

// --- Update Role & Status ---
const updateUser = (user, newRole, newStatus) => {
    router.patch(
        route('admin.users.update', user.id),
        {
            role: newRole,
            status: newStatus,
        },
        { preserveScroll: true }
    );
};

// --- Delete User ---
const deleteUser = (user) => {
    if (confirm(`Permanently remove ${user.name} (${user.email})?`)) {
        router.delete(route('admin.users.destroy', user.id), {
            preserveScroll: true,
        });
    }
};
</script>

<template>
    <Head title="IT Admin & System Management" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-xl font-semibold leading-tight text-gray-800">
                    IT Administration & System Governance
                </h2>
                <div class="flex items-center gap-3">
                    <a
                        :href="route('exports.payments')"
                        class="rounded-md border border-gray-300 bg-white px-3.5 py-2 text-xs font-semibold text-gray-700 shadow-sm hover:bg-gray-50"
                    >
                        ↓ Export M-Pesa Audit (CSV)
                    </a>
                    <button
                        type="button"
                        @click="openCreateUserModal"
                        class="rounded-md bg-indigo-600 px-3.5 py-2 text-xs font-semibold text-white shadow-sm hover:bg-indigo-700"
                    >
                        + Add User / Staff
                    </button>
                </div>
            </div>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
                <!-- Summary Cards -->
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-4">
                    <div class="rounded-lg bg-white p-5 shadow-sm border border-gray-200">
                        <p class="text-xs font-medium uppercase text-gray-500">Total Users</p>
                        <p class="mt-2 text-2xl font-bold text-gray-900">{{ stats?.total_users ?? users?.length ?? 0 }}</p>
                    </div>
                    <div class="rounded-lg bg-white p-5 shadow-sm border border-gray-200">
                        <p class="text-xs font-medium uppercase text-gray-500">Pending Approvals</p>
                        <p class="mt-2 text-2xl font-bold text-amber-600">{{ stats?.pending_users ?? 0 }}</p>
                    </div>
                    <div class="rounded-lg bg-white p-5 shadow-sm border border-gray-200">
                        <p class="text-xs font-medium uppercase text-gray-500">Active Suppliers</p>
                        <p class="mt-2 text-2xl font-bold text-emerald-600">{{ stats?.suppliers ?? 0 }}</p>
                    </div>
                    <div class="rounded-lg bg-white p-5 shadow-sm border border-gray-200">
                        <p class="text-xs font-medium uppercase text-gray-500">M-Pesa Transactions</p>
                        <p class="mt-2 text-2xl font-bold text-indigo-600">{{ payments?.length ?? 0 }}</p>
                    </div>
                </div>

                <!-- Navigation Tabs -->
                <div class="border-b border-gray-200 flex gap-6">
                    <button
                        type="button"
                        @click="activeTab = 'users'"
                        :class="activeTab === 'users' ? 'border-indigo-600 text-indigo-600' : 'border-transparent text-gray-500 hover:text-gray-700'"
                        class="border-b-2 pb-3 text-sm font-semibold"
                    >
                        Users & Role Access ({{ filteredUsers.length }})
                    </button>
                    <button
                        type="button"
                        @click="activeTab = 'payments'"
                        :class="activeTab === 'payments' ? 'border-indigo-600 text-indigo-600' : 'border-transparent text-gray-500 hover:text-gray-700'"
                        class="border-b-2 pb-3 text-sm font-semibold"
                    >
                        M-Pesa Payment Audit Log ({{ filteredPayments.length }})
                    </button>
                </div>

                <!-- TAB 1: Users & RBAC Management -->
                <div v-if="activeTab === 'users'" class="space-y-4">
                    <div class="rounded-lg bg-white p-4 shadow-sm border border-gray-200 grid grid-cols-1 gap-3 sm:grid-cols-12">
                        <div class="sm:col-span-6">
                            <input
                                v-model="userSearch"
                                type="text"
                                placeholder="Search name, email, company, or KRA PIN..."
                                class="w-full rounded-md border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                            />
                        </div>
                        <div class="sm:col-span-3">
                            <select
                                v-model="roleFilter"
                                class="w-full rounded-md border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                <option value="">All Roles</option>
                                <option value="admin">IT Admin</option>
                                <option value="buyer">Buyer</option>
                                <option value="supplier">Supplier</option>
                                <option value="finance_admin">Finance Admin</option>
                            </select>
                        </div>
                        <div class="sm:col-span-3">
                            <select
                                v-model="statusFilter"
                                class="w-full rounded-md border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                <option value="">All Account Statuses</option>
                                <option value="active">Active</option>
                                <option value="pending">Pending</option>
                                <option value="suspended">Suspended</option>
                            </select>
                        </div>
                    </div>

                    <div class="overflow-hidden rounded-lg bg-white shadow-sm border border-gray-200">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-3 text-left font-semibold text-gray-600">User</th>
                                    <th class="px-4 py-3 text-left font-semibold text-gray-600">Company / KRA PIN</th>
                                    <th class="px-4 py-3 text-left font-semibold text-gray-600">Role</th>
                                    <th class="px-4 py-3 text-left font-semibold text-gray-600">Status</th>
                                    <th class="px-4 py-3 text-right font-semibold text-gray-600">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                <tr v-for="u in filteredUsers" :key="u.id">
                                    <td class="px-4 py-3">
                                        <p class="font-semibold text-gray-900">{{ u.name }}</p>
                                        <p class="text-xs text-gray-500">{{ u.email }}</p>
                                    </td>
                                    <td class="px-4 py-3">
                                        <p class="text-gray-800">{{ u.company_name || '—' }}</p>
                                        <p class="font-mono text-xs text-gray-500">{{ u.kra_pin || 'No PIN' }}</p>
                                    </td>
                                    <td class="px-4 py-3">
                                        <select
                                            :value="u.role"
                                            :disabled="u.id === currentUser.id"
                                            @change="updateUser(u, $event.target.value, u.status)"
                                            class="rounded-md border-gray-300 text-xs focus:border-indigo-500 focus:ring-indigo-500 disabled:opacity-50"
                                        >
                                            <option value="admin">IT Admin</option>
                                            <option value="buyer">Buyer</option>
                                            <option value="supplier">Supplier</option>
                                            <option value="finance_admin">Finance Admin</option>
                                        </select>
                                    </td>
                                    <td class="px-4 py-3">
                                        <select
                                            :value="u.status || 'active'"
                                            :disabled="u.id === currentUser.id"
                                            @change="updateUser(u, u.role, $event.target.value)"
                                            :class="{
                                                'text-green-700 bg-green-50 border-green-200': (u.status || 'active') === 'active',
                                                'text-amber-700 bg-amber-50 border-amber-200': u.status === 'pending',
                                                'text-red-700 bg-red-50 border-red-200': u.status === 'suspended',
                                            }"
                                            class="rounded-md text-xs font-semibold disabled:opacity-50"
                                        >
                                            <option value="active">Active</option>
                                            <option value="pending">Pending</option>
                                            <option value="suspended">Suspended</option>
                                        </select>
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <button
                                            v-if="u.id !== currentUser.id"
                                            type="button"
                                            @click="deleteUser(u)"
                                            class="text-xs font-semibold text-red-600 hover:text-red-800"
                                        >
                                            Delete
                                        </button>
                                        <span v-else class="text-xs text-gray-400">Current Session</span>
                                    </td>
                                </tr>
                                <tr v-if="!filteredUsers.length">
                                    <td colspan="5" class="px-4 py-8 text-center text-sm text-gray-500">
                                        No user accounts match the active filters.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- TAB 2: M-Pesa Payment Audit Log -->
                <div v-if="activeTab === 'payments'" class="space-y-4">
                    <div class="rounded-lg bg-white p-4 shadow-sm border border-gray-200">
                        <input
                            v-model="paymentSearch"
                            type="text"
                            placeholder="Search M-Pesa receipt reference, PO #, phone number, or supplier..."
                            class="w-full sm:w-96 rounded-md border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                        />
                    </div>

                    <div class="overflow-hidden rounded-lg bg-white shadow-sm border border-gray-200">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-3 text-left font-semibold text-gray-600">Receipt Ref</th>
                                    <th class="px-4 py-3 text-left font-semibold text-gray-600">PO #</th>
                                    <th class="px-4 py-3 text-left font-semibold text-gray-600">Supplier</th>
                                    <th class="px-4 py-3 text-left font-semibold text-gray-600">Phone</th>
                                    <th class="px-4 py-3 text-right font-semibold text-gray-600">Amount (KES)</th>
                                    <th class="px-4 py-3 text-center font-semibold text-gray-600">Status</th>
                                    <th class="px-4 py-3 text-right font-semibold text-gray-600">Date</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                <tr v-for="pay in filteredPayments" :key="pay.id">
                                    <td class="px-4 py-3 font-mono text-xs font-semibold text-gray-900">
                                        {{ pay.transaction_reference || 'Pending Callback' }}
                                    </td>
                                    <td class="px-4 py-3 font-medium text-gray-800">PO-{{ pay.purchase_order_id }}</td>
                                    <td class="px-4 py-3 text-gray-700">{{ pay.purchase_order?.supplier?.company_name || '—' }}</td>
                                    <td class="px-4 py-3 font-mono text-xs text-gray-600">{{ pay.phone_number }}</td>
                                    <td class="px-4 py-3 text-right font-semibold text-gray-900">
                                        {{ Number(pay.amount).toLocaleString() }}
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        <span
                                            :class="{
                                                'bg-green-100 text-green-800': pay.status === 'completed',
                                                'bg-amber-100 text-amber-800': pay.status === 'pending',
                                                'bg-red-100 text-red-800': pay.status === 'failed',
                                            }"
                                            class="rounded-full px-2.5 py-0.5 text-xs font-semibold uppercase"
                                        >
                                            {{ pay.status }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-right text-xs text-gray-500">
                                        {{ new Date(pay.created_at).toLocaleString() }}
                                    </td>
                                </tr>
                                <tr v-if="!filteredPayments.length">
                                    <td colspan="7" class="px-4 py-8 text-center text-sm text-gray-500">
                                        No M-Pesa payment records found.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal: Create User / Staff -->
        <div v-if="showCreateUserModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div class="w-full max-w-md rounded-lg bg-white p-6 shadow-xl">
                <h3 class="text-lg font-bold text-gray-900">Provision New User</h3>
                <form @submit.prevent="submitNewUser" class="mt-4 space-y-3">
                    <div
                        v-if="Object.keys(userForm.errors).length"
                        class="rounded-md border border-red-200 bg-red-50 p-3 text-xs text-red-700"
                    >
                        <ul class="list-disc space-y-1 pl-4">
                            <li v-for="(error, field) in userForm.errors" :key="field">{{ error }}</li>
                        </ul>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-gray-700">Full Name</label>
                        <input v-model="userForm.name" type="text" required class="mt-1 w-full rounded-md border-gray-300 text-sm" />
                        <p v-if="userForm.errors.name" class="mt-1 text-xs text-red-600">{{ userForm.errors.name }}</p>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-gray-700">Email Address</label>
                        <input v-model="userForm.email" type="email" required class="mt-1 w-full rounded-md border-gray-300 text-sm" />
                        <p v-if="userForm.errors.email" class="mt-1 text-xs text-red-600">{{ userForm.errors.email }}</p>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-gray-700">Role</label>
                            <select v-model="userForm.role" class="mt-1 w-full rounded-md border-gray-300 text-sm">
                                <option value="buyer">Buyer</option>
                                <option value="supplier">Supplier</option>
                                <option value="finance_admin">Finance Admin</option>
                                <option value="admin">IT Admin</option>
                            </select>
                            <p v-if="userForm.errors.role" class="mt-1 text-xs text-red-600">{{ userForm.errors.role }}</p>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-700">Status</label>
                            <select v-model="userForm.status" class="mt-1 w-full rounded-md border-gray-300 text-sm">
                                <option value="active">Active</option>
                                <option value="pending">Pending</option>
                            </select>
                            <p v-if="userForm.errors.status" class="mt-1 text-xs text-red-600">{{ userForm.errors.status }}</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-gray-700">Company Name</label>
                            <input v-model="userForm.company_name" type="text" class="mt-1 w-full rounded-md border-gray-300 text-sm" />
                            <p v-if="userForm.errors.company_name" class="mt-1 text-xs text-red-600">{{ userForm.errors.company_name }}</p>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-700">M-Pesa Phone</label>
                            <input
                                v-model="userForm.phone_number"
                                type="text"
                                required
                                placeholder="2547..."
                                class="mt-1 w-full rounded-md border-gray-300 text-sm"
                            />
                            <p v-if="userForm.errors.phone_number" class="mt-1 text-xs text-red-600">{{ userForm.errors.phone_number }}</p>
                        </div>
                    </div>

                    <div v-if="userForm.role === 'supplier'">
                        <label class="block text-xs font-medium text-gray-700">KRA PIN</label>
                        <input
                            v-model="userForm.kra_pin"
                            type="text"
                            placeholder="P051234567Z"
                            class="mt-1 w-full rounded-md border-gray-300 font-mono text-sm uppercase"
                        />
                        <p v-if="userForm.errors.kra_pin" class="mt-1 text-xs text-red-600">{{ userForm.errors.kra_pin }}</p>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-gray-700">Temporary Password</label>
                        <input v-model="userForm.password" type="password" required class="mt-1 w-full rounded-md border-gray-300 text-sm" />
                        <p v-if="userForm.errors.password" class="mt-1 text-xs text-red-600">{{ userForm.errors.password }}</p>
                    </div>

                    <div class="flex justify-end gap-3 pt-4 border-t">
                        <button type="button" @click="closeCreateUserModal" class="rounded-md border px-4 py-2 text-sm text-gray-600">
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="userForm.processing"
                            class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700 disabled:opacity-50"
                        >
                            {{ userForm.processing ? 'Creating...' : 'Create User' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
