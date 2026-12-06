<script lang="ts">
    import ShieldAlert from '@lucide/svelte/icons/shield-alert';
    import type { Snippet } from 'svelte';

    let {
        title,
        description,
        icon,
        action,
    }: {
        title: string;
        description: string;
        icon?: Snippet;
        action?: Snippet;
    } = $props();
</script>

<div class="tr-empty">
    <div class="tr-empty-icon" aria-hidden="true">
        {#if icon}
            {@render icon()}
        {:else}
            <ShieldAlert class="size-5 text-primary" />
        {/if}
    </div>
    <h2 class="tr-empty-title">{title}</h2>
    <p class="tr-empty-desc">{description}</p>
    {#if action}
        <div class="tr-empty-action">
            {@render action()}
        </div>
    {/if}
</div>

<style>
    .tr-empty {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
        padding: 3.5rem 1.5rem;
        gap: 0.55rem;
    }

    .tr-empty-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 2.75rem;
        height: 2.75rem;
        border-radius: 10px;
        background: var(--accent);
        border: 1px solid color-mix(in oklab, var(--primary) 24%, transparent);
        color: var(--primary);
        margin-bottom: 0.25rem;
    }

    .tr-empty-title {
        font-size: 1rem;
        font-weight: 600;
        color: var(--foreground);
    }

    .tr-empty-desc {
        max-width: 44ch;
        font-size: 0.875rem;
        line-height: 1.55;
        color: var(--muted-foreground);
    }

    .tr-empty-action {
        margin-top: 0.75rem;
    }
</style>
