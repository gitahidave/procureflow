<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { ref, computed } from 'vue';

const props = defineProps({
    users: Array,
    payments: Array,
    rfqs: Array,
});

const currentUser = computed(() => usePage().props.auth.user);
const activeTab = ref('users');

// --- Create New User / Staff Modal ---
const showCreateUserModal = ref(false);
const createUserForm = useForm({
    name: '',
    email: '',
    password: '',
    role: 'finance_admin',
    company_name: currentUser.value?.company_name || '',
    phone_number: '',
});

const submitNewUser = () => {
    createUserForm.post(route('admin.users.store'), {
        preserveScroll: true,
        onSuccess: () => {
            showCreateUserModal.value = false;
            createUserForm.reset('name', 'email', 'password', 'phone_number');
        },
    });
};

// --- Reset Password Modal ---
const userForPasswordReset = ref(null);
const resetPasswordForm = useForm({
    password: '',
});

const submitPasswordReset = () => {
    resetPasswordForm.patch(route('admin.users.password', userForPasswordReset.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            userForPasswordReset.value = null;
            resetPasswordForm.reset();
        },
    });
};

const updateRole = (userId, newRole) => {
    router.patch(route('admin.users.role', userId), { role: newRole }, { preserveScroll: true });
};

const deleteUser = (user) => {
    if (confirm(`Revoke access and delete account for ${user.name}?`)) {
        router.delete(route('admin.users.destroy', user.id), { preserveScroll: true });
    }
};

const forceCloseRfq = (rfqId) => {
    if (confirm('Force-close this RFQ and reject all pending bids?')) {
        router.patch(route('admin.rfqs.close', rfqId), {}, { preserveScroll: true });
    }
};
</script>

<template>
    <Head title="IT & System Administration" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h2 class="text-xl font-semibold leading-tight text-gray-800">
                        IT & System Administration
                    </h2>
                    <p class="text-xs text-gray-500 mt-0.5">
                        Provision staff accounts, assign RBAC roles, reset passwords, and audit M-Pesa logs
                    </p>
                </div>

                <div class="flex items-center gap-3">
                    <button
                        @click="showCreateUserModal = true"
                        class="rounded-md bg-indigo-600 px-3.5 py-2 text-xs font-semibold text-white shadow-sm hover:bg-indigo-700"
                    >
                        + Add User / Staff
                    </button>
                </div>
            </div>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
                <!-- Tabs -->
                <div class="flex gap-2 border-b border-gray-200 pb-3">
                    <button
                        @click="activeTab = 'users'"
                        :class="activeTab === 'users' ? 'bg-indigo-600 text-white' : 'bg-white text-gray-700 border'"
                        class="rounded-md px-3.5 py-1.5 text-xs font-semibold"
                    >
                        User Directory ({{ users.length }})
                    </button>
                    <button
                        @click="activeTab = 'payments'"
                        :class="activeTab === 'payments' ? 'bg-emerald-600 text-white' : 'bg-white text-gray-700 border'"
                        class="rounded-md px-3.5 py-1.5 text-xs font-semibold"
                    >
                        M-Pesa Audit Log ({{ payments.length }})
                    </button>
                    <button
                        @click="activeTab = 'rfqs'"
                        :class="activeTab === 'rfqs' ? 'bg-amber-600 text-white' : 'bg-white text-gray-700 border'"
                        class="rounded-md px-3.5 py-1.5 text-xs font-semibold"
                    >
                        RFQ Governance ({{ rfqs.length }})
                    </button>
                </div>

                <!-- TAB 1: User Provisioning & Management -->
                <div v-if="activeTab === 'users'" class="overflow-hidden rounded-lg bg-white shadow-sm border border-gray-200">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left font-semibold text-gray-600">Staff / Vendor</th>
                                <th class="px-4 py-3 text-left font-semibold text-gray-600">Organization</th>
                                <th class="px-4 py-3 text-left font-semibold text-gray-600">M-Pesa Phone</th>
                                <th class="px-4 py-3 text-left font-semibold text-gray-600">Role</th>
                                <th class="px-4 py-3 text-right font-semibold text-gray-600">Account Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <tr v-for="u in users" :key="u.id">
                                <td class="px-4 py-3">
                                    <p class="font-semibold text-gray-900">{{ u.name }}</p>
                                    <p class="text-xs text-gray-500">{{ u.email }}</p>
                                </td>
                                <td class="px-4 py-3 text-gray-700">{{ u.company_name }}</td>
                                <td class="px-4 py-3 font-mono text-xs text-gray-600">{{ u.phone_number }}</td>
                                <td class="px-4 py-3">
                                    <select
                                        :value="u.role"
                                        :disabled="u.id === currentUser.id"
                                        @change="updateRole(u.id, $event.target.value)"
                                        class="rounded-md border-gray-300 text-xs font-semibold disabled:bg-gray-100"
                                    >
                                        <option value="admin">IT / System Admin</option>
                                        <option value="buyer">Procurement Officer (Buyer)</option>
                                        <option value="finance_admin">Finance Admin</option>
                                        <option value="supplier">Supplier / Vendor</option>
                                    </select>
                                </td>
                                <td class="px-4 py-3 text-right space-x-2">
                                    <button
                                        @click="userForPasswordReset = u"
                                        class="rounded border border-gray-300 px-2.5 py-1 text-xs font-medium text-gray-700 hover:bg-gray-50"
                                    >
                                        Reset Password
                                    </button>
                                    <button
                                        v-if="u.id !== currentUser.id"
                                        @click="deleteUser(u)"
                                        class="rounded bg-red-50 px-2.5 py-1 text-xs font-medium text-red-600 hover:bg-red-100"
                                    >
                                        Remove
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- TAB 2: M-Pesa Payment Audit Log -->
                <div v-if="activeTab === 'payments'" class="overflow-hidden rounded-lg bg-white shadow-sm border border-gray-200">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left font-semibold text-gray-600">M-Pesa Reference</th>
                                <th class="px-4 py-3 text-left font-semibold text-gray-600">PO / RFQ</th>
                                <th class="px-4 py-3 text-left font-semibold text-gray-600">Recipient</th>
                                <th class="px-4 py-3 text-right font-semibold text-gray-600">Amount (KES)</th>
                                <th class="px-4 py-3 text-center font-semibold text-gray-600">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <tr v-for="pay in payments" :key="pay.id">
                                <td class="px-4 py-3 font-mono text-xs font-bold">{{ pay.transaction_reference || 'N/A' }}</td>
                                <td class="px-4 py-3">PO-{{ pay.purchase_order_id }} • {{ pay.purchase_order?.rfq?.title }}</td>
                                <td class="px-4 py-3">{{ pay.purchase_order?.supplier?.company_name }} ({{ pay.phone_number }})</td>
                                <td class="px-4 py-3 text-right font-semibold">{{ Number(pay.amount).toLocaleString() }}</td>
                                <td class="px-4 py-3 text-center uppercase text-xs font-bold">{{ pay.status }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- TAB 3: RFQ Governance -->
                <div v-if="activeTab === 'rfqs'" class="overflow-hidden rounded-lg bg-white shadow-sm border border-gray-200">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left font-semibold text-gray-600">RFQ Title</th>
                                <th class="px-4 py-3 text-left font-semibold text-gray-600">Buyer</th>
                                <th class="px-4 py-3 text-center font-semibold text-gray-600">Status</th>
                                <th class="px-4 py-3 text-right font-semibold text-gray-600">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <tr v-for="rfq in rfqs" :key="rfq.id">
                                <td class="px-4 py-3 font-medium">{{ rfq.title }}</td>
                                <td class="px-4 py-3">{{ rfq.buyer?.company_name }}</td>
                                <td class="px-4 py-3 text-center uppercase text-xs font-bold">{{ rfq.status }}</td>
                                <td class="px-4 py-3 text-right">
                                    <button
                                        v-if="rfq.status === 'open'"
                                        @click="forceCloseRfq(rfq.id)"
                                        class="rounded bg-red-600 px-3 py-1 text-xs font-semibold text-white hover:bg-red-700"
                                    >
                                        Force Close
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Modal: Onboard New Staff / User -->
        <div v-if="showCreateUserModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div class="w-full max-w-md rounded-lg bg-white p-6 shadow-xl">
                <h3 class="text-lg font-bold text-gray-900">Onboard New Staff / User</h3>
                <p class="text-xs text-gray-500 mt-0.5">Create an account and assign system access immediately.</p>

                <form @submit.prevent="submitNewUser" class="mt-4 space-y-3">
                    <div>
                        <label class="block text-xs font-medium text-gray-700">Full Name</label>
                        <input v-model="createUserForm.name" type="text" required class="mt-1 w-full rounded-md border-gray-300 text-sm" />
                        <p v-if="createUserForm.errors.name" class="text-xs text-red-600 mt-1">{{ createUserForm.errors.name }}</p>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-gray-700">Work Email</label>
                        <input v-model="createUserForm.email" type="email" required class="mt-1 w-full rounded-md border-gray-300 text-sm" />
                        <p v-if="createUserForm.errors.email" class="text-xs text-red-600 mt-1">{{ createUserForm.errors.email }}</p>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-gray-700">System Role</label>
                            <select v-model="createUserForm.role" class="mt-1 w-full rounded-md border-gray-300 text-sm">
                                <option value="finance_admin">Finance Admin</option>
                                <option value="buyer">Procurement Officer</option>
                                <option value="supplier">Supplier / Vendor</option>
                                <option value="admin">IT / System Admin</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-gray-700">M-Pesa Phone (254...)</label>
                            <input v-model="createUserForm.phone_number" type="text" placeholder="254712345678" required class="mt-1 w-full rounded-md border-gray-300 text-sm" />
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-gray-700">Company / Department Name</label>
                        <input v-model="createUserForm.company_name" type="text" required class="mt-1 w-full rounded-md border-gray-300 text-sm" />
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-gray-700">Temporary Password</label>
                        <input v-model="createUserForm.password" type="password" required class="mt-1 w-full rounded-md border-gray-300 text-sm" />
                        <p v-if="createUserForm.errors.password" class="text-xs text-red-600 mt-1">{{ createUserForm.errors.password }}</p>
                    </div>

                    <div class="flex justify-end gap-3 pt-4 border-t">
                        <button type="button" @click="showCreateUserModal = false" class="rounded-md border px-4 py-2 text-sm text-gray-600">Cancel</button>
                        <button type="submit" :disabled="createUserForm.processing" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">
                            Create Account
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal: Reset User Password -->
        <div v-if="userForPasswordReset" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div class="w-full max-w-sm rounded-lg bg-white p-6 shadow-xl">
                <h3 class="text-base font-bold text-gray-900">Reset Password: {{ userForPasswordReset.name }}</h3>
                <form @submit.prevent="submitPasswordReset" class="mt-4 space-y-4">
                    <div>
                        <label class="block text-xs font-medium text-gray-700">New Temporary Password</label>
                        <input v-model="resetPasswordForm.password" type="password" required class="mt-1 w-full rounded-md border-gray-300 text-sm" />
                        <p v-if="resetPasswordForm.errors.password" class="text-xs text-red-600 mt-1">{{ resetPasswordForm.errors.password }}</p>
                    </div>
                    <div class="flex justify-end gap-2 pt-3 border-t">
                        <button type="button" @click="userForPasswordReset = null" class="rounded-md border px-3 py-1.5 text-xs text-gray-600">Cancel</button>
                        <button type="submit" :disabled="resetPasswordForm.processing" class="rounded-md bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700">
                            Update Password
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
