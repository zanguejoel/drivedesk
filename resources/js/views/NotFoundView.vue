<template>
    <div class="grid min-h-full place-items-center p-6 text-center">
        <div>
            <p class="text-sm font-semibold text-indigo-600">404</p>
            <h1 class="mt-2 text-3xl font-semibold tracking-tight text-slate-900">This page drove off the lot.</h1>
            <RouterLink :to="{ name: 'dashboard' }" class="btn btn-primary mt-6">Back to the dashboard</RouterLink>
        </div>
    </div>
</template>
