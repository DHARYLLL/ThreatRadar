<script lang="ts">
    import type { Snippet } from 'svelte';

    let {
        label,
        children,
    }: {
        label: string;
        children?: Snippet;
    } = $props();
</script>

<div class="tr-table-region" role="region" aria-label={label} tabindex="0">
    {@render children?.()}
</div>

<style>
    .tr-table-region {
        overflow: auto;
        max-inline-size: 100%;
        container-type: inline-size;
        outline-offset: -2px;
    }

    .tr-table-region :global(table) {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        text-align: left;
    }

    .tr-table-region :global(thead) {
        position: sticky;
        inset-block-start: 0;
        z-index: 2;
        background: var(--tr-table-head);
    }

    .tr-table-region :global(th) {
        padding: 0.8rem 1.1rem;
        font-size: 0.72rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: var(--muted-foreground);
        border-bottom: 1px solid var(--border);
        white-space: nowrap;
    }

    .tr-table-region :global(td) {
        padding: 0.85rem 1.1rem;
        font-size: 0.875rem;
        color: var(--foreground);
        border-bottom: 1px solid var(--border);
        vertical-align: middle;
    }

    .tr-table-region :global(tbody tr:last-child td) {
        border-bottom: none;
    }

    .tr-table-region :global(tbody tr) {
        transition: background-color 120ms ease;
    }

    .tr-table-region :global(tbody tr:hover) {
        background: var(--tr-row-hover);
    }

    @container (width < 640px) {
        .tr-table-region :global(table),
        .tr-table-region :global(thead),
        .tr-table-region :global(tbody),
        .tr-table-region :global(tr),
        .tr-table-region :global(th),
        .tr-table-region :global(td) {
            display: block;
        }

        .tr-table-region :global(thead) {
            display: none;
        }

        .tr-table-region :global(tbody tr) {
            padding: 0.75rem 1rem;
            border-bottom: 1px solid var(--border);
        }

        .tr-table-region :global(td) {
            padding: 0.38rem 0;
            border-bottom: 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 0.75rem;
            text-align: right;
        }

        .tr-table-region :global(td[data-label]::before) {
            content: attr(data-label);
            font-size: 0.72rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--muted-foreground);
            text-align: left;
            flex-shrink: 0;
        }
    }
</style>
