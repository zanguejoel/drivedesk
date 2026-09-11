<script setup>
import { reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useAuthStore } from '@/stores/auth';
import { errorMessage, validationErrors } from '@/lib/http';

const auth = useAuthStore();
const route = useRoute();
const router = useRouter();

const form = reactive({ email: '', password: '' });
const errors = ref({});
const busy = ref(false);

const DEMO = [
    { label: 'General Manager', email: 'manager@drivedesk.test', note: 'Everything, incl. cost & gross' },
    { label: 'Sales Consultant', email: 'sales@drivedesk.test', note: 'Own pipeline, no cost data' },
    { label: 'Service Technician', email: 'service@drivedesk.test', note: 'Service lane & inventory' },
];

// Only follow in-app redirects ("/pipeline"), never "//evil.example".
const redirectTarget = () => {
    const target = route.query.redirect;
    return typeof target === 'string' && target.startsWith('/') && !target.startsWith('//') ? target : { name: 'dashboard' };
};

async function submit() {
    busy.value = true;
    errors.value = {};

    try {
        await auth.login(form);
        router.replace(redirectTarget());
    } catch (error) {
        errors.value = validationErrors(error);
        if (!Object.keys(errors.value).length) errors.value = { email: [errorMessage(error)] };
    } finally {
        busy.value = false;
    }
}

function useDemo(account) {
    form.email = account.email;
    form.password = 'password';
    submit();
}
</script>

<template>
    <div class="grid min-h-full lg:grid-cols-2">
        <section class="hero relative hidden flex-col justify-between overflow-hidden p-12 text-white lg:flex">
            <div class="flex items-center gap-2.5">
                <span class="grid size-9 place-items-center rounded-[10px] bg-white/15 font-bold">D</span>
                <span class="font-semibold tracking-tight">DriveDesk</span>
            </div>

            <div class="relative max-w-md">
                <h1 class="text-4xl leading-tight font-semibold tracking-tight">One screen for the whole dealership.</h1>
                <p class="mt-4 text-base text-indigo-100">
                    Inventory, the sales pipeline, the service lane and finance quotes — with the numbers a GM actually watches.
                </p>
                <ul class="mt-8 space-y-3 text-sm text-indigo-50">
                    <li>▸ Aging stock and floor-plan capital at a glance</li>
                    <li>▸ Drag-and-drop pipeline with an audited state machine</li>
                    <li>▸ Double-booking-proof service scheduling</li>
                </ul>
            </div>

            <p class="text-xs text-indigo-200">Laravel · Vue 3 · Pinia · MySQL — portfolio project</p>
        </section>

        <section class="flex items-center justify-center p-6 sm:p-12">
            <div class="w-full max-w-sm">
                <h2 class="text-2xl font-semibold tracking-tight text-slate-900">Sign in</h2>
                <p class="mt-1 text-sm text-slate-500">Use your dealership account.</p>

                <form class="mt-8 space-y-4" @submit.prevent="submit">
                    <div>
                        <label class="label" for="email">Email</label>
                        <input id="email" v-model="form.email" type="email" autocomplete="username" class="input" :class="{ 'has-error': errors.email }" required />
                        <p v-if="errors.email" class="field-error">{{ errors.email[0] }}</p>
                    </div>
                    <div>
                        <label class="label" for="password">Password</label>
                        <input id="password" v-model="form.password" type="password" autocomplete="current-password" class="input" required />
                    </div>
                    <button class="btn btn-primary w-full" :disabled="busy">{{ busy ? 'Signing in…' : 'Sign in' }}</button>
                </form>

                <div class="mt-10">
                    <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Demo accounts</p>
                    <div class="mt-3 space-y-2">
                        <button
                            v-for="account in DEMO"
                            :key="account.email"
                            type="button"
                            class="flex w-full items-center justify-between rounded-lg border border-slate-200 bg-white px-3.5 py-2.5 text-left transition hover:border-indigo-300 hover:bg-indigo-50/50"
                            :disabled="busy"
                            @click="useDemo(account)"
                        >
                            <span>
                                <span class="block text-sm font-medium text-slate-900">{{ account.label }}</span>
                                <span class="block text-xs text-slate-500">{{ account.note }}</span>
                            </span>
                            <span class="text-xs text-indigo-600">Sign in →</span>
                        </button>
                    </div>
                </div>
            </div>
        </section>
    </div>
</template>

<style lang="scss" scoped>
@use '@scss/tokens' as *;

.hero {
    background:
        radial-gradient(circle at 20% 20%, rgb(34 211 238 / 0.35), transparent 45%),
        radial-gradient(circle at 80% 70%, rgb(168 85 247 / 0.35), transparent 50%),
        linear-gradient(160deg, $brand-700, $slate-950);
}
</style>
