<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import axios from 'axios';

const form = useForm({
    kra_pin: '',
    company_name: '',
    address: '',
    county: '',
    name: '',
    email: '',
    phone_number: '',
    password: '',
    password_confirmation: '',
});

const companyExists = ref(false);
const lookupMessage = ref('');
const checkingPin = ref(false);

const verifyCompanyPin = async () => {
    if (!form.kra_pin || form.kra_pin.length < 11) return;

    checkingPin.value = true;
    lookupMessage.value = '';

    try {
        const { data } = await axios.post(route('register.check-pin'), {
            kra_pin: form.kra_pin,
        });

        companyExists.value = data.exists;
        lookupMessage.value = data.message;

        if (data.exists && data.company) {
            form.company_name = data.company.name;
            form.address = data.company.address || '';
            form.county = data.company.county || '';
        }
    } catch (error) {
        companyExists.value = false;
        lookupMessage.value = error.response?.data?.message || 'Invalid KRA PIN format (e.g., P051234567X).';
    } finally {
        checkingPin.value = false;
    }
};

const submit = () => {
    form.post(route('register'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Organization Onboarding" />

        <form @submit.prevent="submit" class="space-y-4">
            <!-- KRA PIN Lookup Field -->
            <div>
                <InputLabel for="kra_pin" value="Company KRA PIN" />
                <div class="relative mt-1">
                    <TextInput
                        id="kra_pin"
                        type="text"
                        class="block w-full uppercase font-mono"
                        v-model="form.kra_pin"
                        @blur="verifyCompanyPin"
                        placeholder="P051234567X"
                        maxlength="11"
                        required
                        autofocus
                    />
                    <span v-if="checkingPin" class="absolute right-3 top-2.5 text-xs text-gray-400">
                        Checking...
                    </span>
                </div>
                <p
                    v-if="lookupMessage"
                    :class="companyExists ? 'text-amber-600' : 'text-emerald-600'"
                    class="mt-1 text-xs font-medium"
                >
                    {{ lookupMessage }}
                </p>
                <InputError class="mt-1" :message="form.errors.kra_pin" />
            </div>

            <!-- Auto-Filled Corporate Details -->
            <div>
                <InputLabel for="company_name" value="Registered Company Name" />
                <TextInput
                    id="company_name"
                    type="text"
                    class="mt-1 block w-full disabled:bg-gray-100"
                    v-model="form.company_name"
                    :disabled="companyExists"
                    required
                />
                <InputError class="mt-1" :message="form.errors.company_name" />
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <InputLabel for="county" value="County" />
                    <TextInput
                        id="county"
                        type="text"
                        class="mt-1 block w-full disabled:bg-gray-100"
                        v-model="form.county"
                        :disabled="companyExists"
                        placeholder="Nairobi"
                    />
                </div>
                <div>
                    <InputLabel for="address" value="Physical Address" />
                    <TextInput
                        id="address"
                        type="text"
                        class="mt-1 block w-full disabled:bg-gray-100"
                        v-model="form.address"
                        :disabled="companyExists"
                        placeholder="Westlands"
                    />
                </div>
            </div>

            <hr class="border-gray-200" />

            <!-- Personal / Staff Details -->
            <div>
                <InputLabel for="name" value="Your Full Name" />
                <TextInput id="name" type="text" class="mt-1 block w-full" v-model="form.name" required />
                <InputError class="mt-1" :message="form.errors.name" />
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <InputLabel for="email" value="Work Email" />
                    <TextInput id="email" type="email" class="mt-1 block w-full" v-model="form.email" required />
                    <InputError class="mt-1" :message="form.errors.email" />
                </div>
                <div>
                    <InputLabel for="phone_number" value="M-Pesa Phone" />
                    <TextInput id="phone_number" type="text" class="mt-1 block w-full" v-model="form.phone_number" placeholder="254712345678" required />
                    <InputError class="mt-1" :message="form.errors.phone_number" />
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <InputLabel for="password" value="Password" />
                    <TextInput id="password" type="password" class="mt-1 block w-full" v-model="form.password" required />
                </div>
                <div>
                    <InputLabel for="password_confirmation" value="Confirm Password" />
                    <TextInput id="password_confirmation" type="password" class="mt-1 block w-full" v-model="form.password_confirmation" required />
                </div>
            </div>
            <InputError class="mt-1" :message="form.errors.password" />

            <div class="flex items-center justify-between pt-3">
                <Link :href="route('login')" class="text-xs text-gray-600 underline hover:text-gray-900">
                    Already registered?
                </Link>

                <PrimaryButton :class="{ 'opacity-25': form.processing }" :disabled="form.processing">
                    {{ companyExists ? `Request to Join ${form.company_name}` : 'Create Tenant & Admin Account' }}
                </PrimaryButton>
            </div>
        </form>
    </GuestLayout>
</template>
