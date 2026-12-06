<script lang="ts">
    import AlertCircle from '@lucide/svelte/icons/alert-circle';
    import { cn } from '@/lib/utils';

    let {
        message = '',
        id,
        class: className = '',
    }: {
        message?: string;
        id?: string;
        class?: string;
    } = $props();
</script>

{#if message}
    <div {id} class={cn('tr-field-error', className)} role="alert">
        <AlertCircle class="size-4 shrink-0 text-destructive" aria-hidden="true" />
        <span>{message}</span>
    </div>
{/if}

<style>
    .tr-field-error {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.65rem 0.9rem;
        border-radius: 0.5rem;
        background: color-mix(in oklab, var(--destructive) 12%, transparent);
        border: 1px solid color-mix(in oklab, var(--destructive) 36%, transparent);
        color: var(--destructive);
        font-size: 0.85rem;
        line-height: 1.4;
    }
</style>
