<script lang="ts">
    import AlertCircle from '@lucide/svelte/icons/alert-circle';

    let {
        message = '',
        id,
    }: {
        message?: string;
        id?: string;
    } = $props();
</script>

{#if message}
    <div {id} class="tr-field-error" role="alert">
        <AlertCircle class="size-4 shrink-0 text-[#ef4444]" aria-hidden="true" />
        <span>{message}</span>
    </div>
{/if}

<style>
    .tr-field-error {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.65rem 0.9rem;
        border-radius: 0.625rem;
        background: rgba(239, 68, 68, 0.14);
        border: 1px solid rgba(239, 68, 68, 0.42);
        color: #fecaca;
        font-size: 0.85rem;
        line-height: 1.4;
    }
</style>
