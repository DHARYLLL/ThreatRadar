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
    import AppHead from '@/components/AppHead.svelte';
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
        { value: 'wazuh', label: 'Wazuh' },
        { value: 'syslog', label: 'Syslog' },
        { value: 'webhook', label: 'Webhook' },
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
            <div class="empty-state">
                <div class="empty-icon">📡</div>
                <h2 class="empty-title">No Event Sources Found</h2>
                <p class="empty-desc">
                    No telemetry sources match your current filters, or none have been registered yet.
                </p>
                <Link href={create()}>
                    <Button class="btn-primary">Add Event Source</Button>
                </Link>
            </div>
        {:else}
            <div class="table-scroll">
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
                                <td>
                                    <Link href={show({ source: item.id })} class="row-link">
                                        {item.name}
                                    </Link>
                                </td>
                                <td>
                                    <span class="type-pill">{formatType(item.source_type)}</span>
                                </td>
                                <td>
                                    {#if item.integration_id && item.integration_name}
                                        <Link href={showIntegration({ integration: item.integration_id })} class="integration-link">
                                            {item.integration_name}
                                        </Link>
                                    {:else}
                                        <span class="muted">Manual / Standalone</span>
                                    {/if}
                                </td>
                                <td class="num-cell">{item.events_count}</td>
                                <td class="desc-cell">{item.description ?? '—'}</td>
                                <td class="actions-cell">
                                    <Link href={show({ source: item.id })} class="action-link">View</Link>
                                    <Link href={edit({ source: item.id })} class="action-link">Edit</Link>
                                </td>
                            </tr>
                        {/each}
                    </tbody>
                </table>
            </div>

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
        display: flex;
        flex-direction: column;
        gap: 1.25rem;
        padding: 1.5rem;
        max-width: 1440px;
        margin: 0 auto;
    }

    .page-header {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 1rem;
    }

    .page-title {
        font-size: 1.5rem;
        font-weight: 700;
        color: #f3f6ff;
        letter-spacing: -0.02em;
    }

    .page-subtitle {
        font-size: 0.875rem;
        color: #9aa6c4;
        margin-top: 0.2rem;
    }

    :global(.btn-primary) {
        background: #5df0a8 !important;
        color: #04060f !important;
        font-weight: 600 !important;
        border: none !important;
    }

    .filter-panel,
    .table-panel {
        background: rgba(12, 18, 38, 0.55);
        backdrop-filter: blur(16px);
        -webkit-backdrop-filter: blur(16px);
        border: 1px solid rgba(154, 166, 196, 0.14);
        border-radius: 0.875rem;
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
        background: rgba(4, 6, 15, 0.65) !important;
        border-color: rgba(154, 166, 196, 0.2) !important;
        color: #f3f6ff !important;
    }

    :global(.btn-clear) {
        background: transparent !important;
        border-color: rgba(154, 166, 196, 0.25) !important;
        color: #9aa6c4 !important;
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
        color: #9aa6c4;
        border-bottom: 1px solid rgba(154, 166, 196, 0.14);
        background: rgba(4, 6, 15, 0.4);
    }

    .data-table td {
        padding: 0.9rem 1.15rem;
        font-size: 0.875rem;
        color: #f3f6ff;
        border-bottom: 1px solid rgba(154, 166, 196, 0.08);
    }

    .data-table tbody tr:hover {
        background: rgba(93, 240, 168, 0.04);
    }

    :global(.row-link) {
        font-weight: 600;
        color: #f3f6ff;
        text-decoration: none;
    }

    :global(.row-link:hover),
    :global(.integration-link:hover) {
        color: #5df0a8;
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
        background: rgba(154, 166, 196, 0.12);
        color: #f3f6ff;
        border: 1px solid rgba(154, 166, 196, 0.2);
    }

    .muted {
        color: #9aa6c4;
        font-size: 0.8125rem;
    }

    .num-cell {
        font-variant-numeric: tabular-nums;
        color: #9aa6c4;
    }

    .desc-cell {
        color: #9aa6c4;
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
        color: #5df0a8;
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
        color: #f3f6ff;
    }

    .empty-desc {
        font-size: 0.875rem;
        color: #9aa6c4;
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
        border-top: 1px solid rgba(154, 166, 196, 0.12);
    }

    .pagination-info {
        font-size: 0.8125rem;
        color: #9aa6c4;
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
        background: rgba(4, 6, 15, 0.5);
        color: #9aa6c4;
        border: 1px solid rgba(154, 166, 196, 0.18);
        cursor: pointer;
    }

    .page-btn.active {
        background: #5df0a8;
        color: #04060f;
        border-color: #5df0a8;
        font-weight: 600;
    }

    .page-btn:disabled {
        opacity: 0.45;
        cursor: not-allowed;
    }
</style>
