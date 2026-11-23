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
    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-white/[0.08] px-4 py-3 text-xs text-[#98A2B3]">
        <span class="tr-tabular">
            Showing <strong class="font-medium text-[#F4F6FB]">{from ?? 0}</strong> to
            <strong class="font-medium text-[#F4F6FB]">{to ?? 0}</strong> of
            <strong class="font-medium text-[#F4F6FB]">{total}</strong> {itemLabel}
        </span>
        <div class="flex flex-wrap items-center gap-1">
            {#each links as link, idx (idx)}
                <button
                    type="button"
                    disabled={!link.url}
                    onclick={() => link.url && router.get(link.url, {}, { preserveState: true })}
                    class="inline-flex h-8 min-w-8 items-center justify-center rounded-lg border px-2.5 text-xs font-medium transition-colors cursor-pointer disabled:pointer-events-none disabled:opacity-40 {link.active
                        ? 'border-[#38BDF8]/40 bg-[#38BDF8]/15 text-[#38BDF8]'
                        : 'border-white/10 bg-[#090D16] text-[#98A2B3] hover:border-white/20 hover:text-[#F4F6FB]'}"
                >
                    {@html link.label}
                </button>
            {/each}
        </div>
    </div>
{/if}
