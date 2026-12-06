<script lang="ts">
    import type { Snippet } from 'svelte';
    import { cn } from '@/lib/utils';

    let {
        title = '',
        subtitle = '',
        class: className = '',
        bodyClass = 'p-5',
        headerAction,
        footer,
        children,
    }: {
        title?: string;
        subtitle?: string;
        class?: string;
        bodyClass?: string;
        headerAction?: Snippet;
        footer?: Snippet;
        children?: Snippet;
    } = $props();
</script>

<section class={cn('tr-bento-tile', className)}>
    {#if title || headerAction}
        <header class="flex items-start justify-between gap-3 border-b border-border px-5 py-3.5">
            <div class="min-w-0">
                {#if title}
                    <h2 class="text-sm font-semibold tracking-tight text-foreground truncate">
                        {title}
                    </h2>
                {/if}
                {#if subtitle}
                    <p class="mt-0.5 text-xs text-muted-foreground">
                        {subtitle}
                    </p>
                {/if}
            </div>
            {#if headerAction}
                <div class="shrink-0">
                    {@render headerAction()}
                </div>
            {/if}
        </header>
    {/if}

    <div class={cn('flex-1 min-w-0', bodyClass)}>
        {@render children?.()}
    </div>

    {#if footer}
        <footer class="border-t border-border bg-[var(--tr-surface-subtle)] px-5 py-2.5">
            {@render footer()}
        </footer>
    {/if}
</section>
