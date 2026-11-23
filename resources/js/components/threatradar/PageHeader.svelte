<script lang="ts">
    import type { Snippet } from 'svelte';

    let {
        title,
        description = '',
        actions,
    }: {
        title: string;
        description?: string;
        actions?: Snippet;
    } = $props();
</script>

<div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between border-b border-white/[0.08] pb-5">
    <div class="min-w-0 space-y-1">
        <h1 class="text-2xl font-bold tracking-tight text-[#F4F6FB]">
            {title}
        </h1>
        {#if description}
            <p class="max-w-[68ch] text-sm text-[#98A2B3]">
                {description}
            </p>
        {/if}
    </div>
    {#if actions}
        <div class="flex shrink-0 flex-wrap items-center gap-2.5">
            {@render actions()}
        </div>
    {/if}
</div>
