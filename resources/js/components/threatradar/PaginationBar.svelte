<script lang="ts">
    import { router } from '@inertiajs/svelte';

    interface PaginationLink {
        url: string | null;
        label: string;
        active: boolean;
    }

    let {
        from = 0,
        to = 0,
        total = 0,
        lastPage = 1,
        links = [],
        itemLabel = 'records',
    }: {
        from?: number | null;
        to?: number | null;
        total?: number;
        lastPage?: number;
        links?: PaginationLink[];
        itemLabel?: string;
    } = $props();
</script>

{#if lastPage > 1}
    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-border px-4 py-3 text-xs text-muted-foreground">
        <span class="tr-tabular">
            Showing <strong class="font-medium text-foreground">{from ?? 0}</strong> to
            <strong class="font-medium text-foreground">{to ?? 0}</strong> of
            <strong class="font-medium text-foreground">{total}</strong> {itemLabel}
        </span>
        <div class="flex flex-wrap items-center gap-1">
            {#each links as link, idx (idx)}
                <button
                    type="button"
                    disabled={!link.url}
                    onclick={() => link.url && router.get(link.url, {}, { preserveState: true })}
                    class="inline-flex h-8 min-w-8 items-center justify-center rounded-lg border px-2.5 text-xs font-medium transition-colors cursor-pointer disabled:pointer-events-none disabled:opacity-40 {link.active
                        ? 'border-primary/40 bg-primary/12 text-primary'
                        : 'border-border bg-card text-muted-foreground hover:border-ring/50 hover:text-foreground'}"
                >
                    {@html link.label}
                </button>
            {/each}
        </div>
    </div>
{/if}
