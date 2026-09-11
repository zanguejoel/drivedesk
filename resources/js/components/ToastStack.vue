<script>
// Deliberately written in the Options API with Vuex map helpers — the Vue 2 style
// this project's older screens used — to show both idioms side by side.
import { mapActions, mapGetters } from 'vuex';

export default {
    name: 'ToastStack',

    computed: {
        ...mapGetters('notifications', ['visible']),
    },

    methods: {
        ...mapActions('notifications', ['dismiss']),

        iconFor(type) {
            return { success: '✓', error: '!', info: 'i' }[type] ?? 'i';
        },
    },
};
</script>

<template>
    <div class="toast-stack" aria-live="polite">
        <TransitionGroup name="toast">
            <div v-for="toast in visible" :key="toast.id" class="toast" :class="`toast--${toast.type}`" role="status">
                <span class="toast__icon">{{ iconFor(toast.type) }}</span>
                <p class="toast__message">{{ toast.message }}</p>
                <button class="toast__close" type="button" aria-label="Dismiss" @click="dismiss(toast.id)">✕</button>
            </div>
        </TransitionGroup>
    </div>
</template>

<style lang="scss" scoped>
@use '@scss/tokens' as *;

.toast-stack {
    position: fixed;
    right: 1.25rem;
    bottom: 1.25rem;
    z-index: 60;
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
    width: min(24rem, calc(100vw - 2.5rem));
}

.toast {
    display: flex;
    align-items: flex-start;
    gap: 0.75rem;
    padding: 0.75rem 0.9rem;
    border-radius: $radius;
    background: $slate-900;
    color: #fff;
    box-shadow: $shadow-pop;

    &__icon {
        display: grid;
        flex: none;
        place-items: center;
        width: 1.35rem;
        height: 1.35rem;
        border-radius: 999px;
        font-size: 0.75rem;
        font-weight: 700;
    }

    &__message {
        flex: 1;
        font-size: 0.875rem;
        line-height: 1.35rem;
    }

    &__close {
        color: $slate-400;
        font-size: 0.75rem;

        &:hover {
            color: #fff;
        }
    }

    &--success &__icon {
        background: $success;
    }

    &--error &__icon {
        background: $danger;
    }

    &--info &__icon {
        background: $brand-500;
    }
}

.toast-enter-active,
.toast-leave-active {
    transition: all 200ms $ease-out;
}

.toast-enter-from,
.toast-leave-to {
    opacity: 0;
    transform: translateY(12px);
}
</style>
