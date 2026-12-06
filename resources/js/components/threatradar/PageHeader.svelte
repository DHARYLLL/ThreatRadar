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

<div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between border-b border-border pb-5">
    <div class="min-w-0 space-y-1.5">
        <h1 class="text-2xl font-semibold tracking-tight text-foreground text-balance">
            {title}
        </h1>
        {#if description}
            <p class="max-w-[68ch] text-sm leading-relaxed text-muted-foreground">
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
