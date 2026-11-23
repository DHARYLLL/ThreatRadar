<script module lang="ts">
    import { index as integrationsIndex } from '@/routes/integrations';
    import { index } from '@/routes/integrations/sources';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Integrations',
                href: integrationsIndex(),
            },
            {
                title: 'Event Sources',
                href: index(),
            },
        ],
    };
</script>

<script lang="ts">
    import { Link, router } from '@inertiajs/svelte';
    import { Radio } from '@lucide/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import EmptyState from '@/components/threatradar/EmptyState.svelte';
    import ResponsiveTable from '@/components/threatradar/ResponsiveTable.svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { Select, SelectContent, SelectItem, SelectTrigger } from '@/components/ui/select';
    import { debounce } from '@/lib/utils';
    import { show as showIntegration } from '@/routes/integrations';
    import { create, edit, show } from '@/routes/integrations/sources';

    interface EventSourceItem {
        id: number;
        integration_id: number | null;
        name: string;
        source_type: string;
        description: string | null;
        created_at: string;
        integration_name: string | null;
        events_count: number;
    }

    interface PaginationLink {
        url: string | null;
        label: string;
        active: boolean;
    }

    interface Pagination {
        current_page: number;
        data: EventSourceItem[];
        from: number | null;
        last_page: number;
        links: PaginationLink[];
        to: number | null;
        total: number;
    }

    let {
        sources,
        filters = {},
    }: {
        sources: Pagination;
        filters: { search?: string | null; type?: string | null };
    } = $props();

    let search = $state(filters.search ?? '');
    let type = $state(filters.type ?? '');

    const typeOptions = [
        { value: '', label: 'All Source Types' },
        { value: 'url_scanner', label: 'Built-In URL Scanner' },
        { value: 'virustotal', label: 'VirusTotal' },
        { value: 'manual', label: 'Manual' },
    ];

    let isFirstRun = true;

    const applyFilters = debounce(() => {
        if (isFirstRun) {
            isFirstRun = false;
            return;
        }
        router.get(
            index(),
            {
                search: search || undefined,
                type: type || undefined,
            },
            { preserveState: true, replace: true }
        );
    }, 300);

    $effect(() => {
        search;
        type;
        applyFilters();
    });

    function clearFilters() {
        search = '';
        type = '';
    }

    function formatType(val: string): string {
        const found = typeOptions.find((o) => o.value === val);
        return found ? found.label : val;
    }
</script>

<AppHead title="Event Sources" />

<div class="page-shell">
    <div class="page-header">
        <div>
            <h1 class="page-title">Event Sources</h1>
            <p class="page-subtitle">
                Manage telemetry ingestion streams, syslog listeners, and manual event origins
            </p>
        </div>
        <Link href={create()}>
            <Button class="btn-primary">Add Event Source</Button>
        </Link>
    </div>

    <div class="filter-panel">
        <div class="filter-grid">
            <div class="filter-field">
                <Label for="search">Search</Label>
                <Input
                    id="search"
                    type="text"
                    placeholder="Search source name or description..."
                    bind:value={search}
                    class="glass-input"
                />
            </div>

            <div class="filter-field">
                <Label>Source Type</Label>
                <Select type="single" bind:value={type}>
                    <SelectTrigger class="glass-select">
                        {typeOptions.find((o) => o.value === type)?.label ?? 'All Source Types'}
                    </SelectTrigger>
                    <SelectContent>
                        {#each typeOptions as opt (opt.value)}
                            <SelectItem value={opt.value}>{opt.label}</SelectItem>
                        {/each}
                    </SelectContent>
                </Select>
            </div>

            <div class="filter-actions">
                <Button variant="outline" onclick={clearFilters} class="btn-clear">Reset</Button>
            </div>
        </div>
    </div>

    <div class="table-panel">
        {#if sources.data.length === 0}
            <EmptyState
                title="No Event Sources Found"
                description="No telemetry sources match your current filters, or none have been registered yet."
            >
                {#snippet icon()}
                    <Radio class="h-7 w-7 text-[#38BDF8]" />
                {/snippet}
                {#snippet action()}
                    <Link href={create()}>
                        <Button class="btn-primary">Add Event Source</Button>
                    </Link>
                {/snippet}
            </EmptyState>
        {:else}
            <ResponsiveTable label="Telemetry Event Sources">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Source Name</th>
                            <th>Type</th>
                            <th>Integration</th>
                            <th>Ingested Events</th>
                            <th>Description</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        {#each sources.data as item (item.id)}
                            <tr>
                                <td data-label="Source Name">
                                    <Link href={show({ source: item.id })} class="row-link">
                                        {item.name}
                                    </Link>
                                </td>
                                <td data-label="Type">
                                    <span class="type-pill">{formatType(item.source_type)}</span>
                                </td>
                                <td data-label="Integration">
                                    {#if item.integration_id && item.integration_name}
                                        <Link href={showIntegration({ integration: item.integration_id })} class="integration-link">
                                            {item.integration_name}
                                        </Link>
                                    {:else}
                                        <span class="muted">Manual / Standalone</span>
                                    {/if}
                                </td>
                                <td class="num-cell tr-tabular" data-label="Ingested Events">{item.events_count}</td>
                                <td class="desc-cell" data-label="Description">{item.description ?? '—'}</td>
                                <td class="actions-cell" data-label="Actions">
                                    <Link href={show({ source: item.id })} class="action-link">View</Link>
                                    <Link href={edit({ source: item.id })} class="action-link">Edit</Link>
                                </td>
                            </tr>
                        {/each}
                    </tbody>
                </table>
            </ResponsiveTable>

            {#if sources.last_page > 1}
                <div class="pagination-bar">
                    <span class="pagination-info">
                        Showing {sources.from ?? 0} to {sources.to ?? 0} of {sources.total} sources
                    </span>
                    <div class="pagination-links">
                        {#each sources.links as link, i (i)}
                            <button
                                type="button"
                                class="page-btn"
                                class:active={link.active}
                                disabled={!link.url}
                                onclick={() => link.url && router.get(link.url, {}, { preserveState: true })}
                            >
                                {@html link.label}
                            </button>
                        {/each}
                    </div>
                </div>
            {/if}
        {/if}
    </div>
</div>

<style>
    .page-shell {
        width: 100%;
        max-width: 1380px;
        margin: 0 auto;
        padding: 1.5rem 1.5rem 3rem;
        display: flex;
        flex-direction: column;
        gap: 1.25rem;
    }

    .page-header {
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        gap: 1rem;
        flex-wrap: wrap;
        padding-bottom: 1.25rem;
        border-bottom: 1px solid rgba(255, 255, 255, 0.08);
    }

    .page-title {
        font-size: 1.5rem;
        font-weight: 700;
        letter-spacing: -0.02em;
        line-height: 1.25;
        color: #f4f6fb;
        margin-bottom: 0.25rem;
    }

    .page-subtitle {
        font-size: 0.875rem;
        color: #98a2b3;
        margin-top: 0.2rem;
    }

    :global(.btn-primary) {
        background: #38bdf8 !important;
        color: #04060f !important;
        font-weight: 600 !important;
        border: none !important;
    }

    .filter-panel,
    .table-panel {
        background: #0e131f;
        border: 1px solid rgba(255, 255, 255, 0.08);
        border-radius: 12px;
        padding: 1.15rem;
    }

    .filter-grid {
        display: grid;
        grid-template-columns: 2fr 1fr auto;
        gap: 1rem;
        align-items: end;
    }

    @media (max-width: 800px) {
        .filter-grid {
            grid-template-columns: 1fr;
        }
    }

    .filter-field {
        display: flex;
        flex-direction: column;
        gap: 0.4rem;
    }

    :global(.glass-input),
    :global(.glass-select) {
        background: #090d16 !important;
        border-color: rgba(154, 166, 196, 0.2) !important;
        color: #f4f6fb !important;
    }

    :global(.btn-clear) {
        background: transparent !important;
        border-color: rgba(255, 255, 255, 0.14) !important;
        color: #98a2b3 !important;
    }

    .table-panel {
        padding: 0;
        overflow: hidden;
    }

    .table-scroll {
        overflow-x: auto;
    }

    .data-table {
        width: 100%;
        border-collapse: collapse;
        text-align: left;
    }

    .data-table th {
        padding: 0.875rem 1.15rem;
        font-size: 0.75rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #98a2b3;
        border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        background: #090d16;
    }

    .data-table td {
        padding: 0.9rem 1.15rem;
        font-size: 0.875rem;
        color: #f4f6fb;
        border-bottom: 1px solid rgba(255, 255, 255, 0.06);
    }

    .data-table tbody tr:hover {
        background: rgba(56, 189, 248, 0.04);
    }

    :global(.row-link) {
        font-weight: 600;
        color: #f4f6fb;
        text-decoration: none;
    }

    :global(.row-link:hover),
    :global(.integration-link:hover) {
        color: #38bdf8;
    }

    :global(.integration-link) {
        color: #d6fbe9;
        text-decoration: none;
    }

    .type-pill {
        display: inline-block;
        padding: 0.2rem 0.6rem;
        border-radius: 999px;
        font-size: 0.75rem;
        font-weight: 500;
        background: rgba(255, 255, 255, 0.08);
        color: #f4f6fb;
        border: 1px solid rgba(154, 166, 196, 0.2);
    }

    .muted {
        color: #98a2b3;
        font-size: 0.8125rem;
    }

    .num-cell {
        font-variant-numeric: tabular-nums;
        color: #98a2b3;
    }

    .desc-cell {
        color: #98a2b3;
        max-width: 320px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .actions-cell {
        text-align: right;
        white-space: nowrap;
    }

    :global(.action-link) {
        color: #38bdf8;
        font-size: 0.8125rem;
        font-weight: 500;
        margin-left: 0.85rem;
        text-decoration: none;
    }

    :global(.action-link:hover) {
        text-decoration: underline;
    }

    .text-right {
        text-align: right;
    }

    .empty-state {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
        padding: 3.5rem 1.5rem;
        gap: 0.75rem;
    }

    .empty-icon {
        font-size: 2rem;
    }

    .empty-title {
        font-size: 1.125rem;
        font-weight: 600;
        color: #f4f6fb;
    }

    .empty-desc {
        font-size: 0.875rem;
        color: #98a2b3;
        max-width: 420px;
        margin-bottom: 0.5rem;
    }

    .pagination-bar {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 1rem;
        padding: 0.9rem 1.15rem;
        border-top: 1px solid rgba(255, 255, 255, 0.08);
    }

    .pagination-info {
        font-size: 0.8125rem;
        color: #98a2b3;
    }

    .pagination-links {
        display: flex;
        gap: 0.35rem;
        flex-wrap: wrap;
    }

    .page-btn {
        padding: 0.35rem 0.7rem;
        border-radius: 0.45rem;
        font-size: 0.8125rem;
        background: #090d16;
        color: #98a2b3;
        border: 1px solid rgba(255, 255, 255, 0.14);
        cursor: pointer;
    }

    .page-btn.active {
        background: #38bdf8;
        color: #04060f;
        border-color: #38bdf8;
        font-weight: 600;
    }

    .page-btn:disabled {
        opacity: 0.45;
        cursor: not-allowed;
    }
</style>
