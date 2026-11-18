<script module lang="ts">
    import { index } from '@/routes/threats/events';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Threat Management',
                href: index(),
            },
            {
                title: 'Security Events',
                href: index(),
            },
        ],
    };
</script>

<script lang="ts">
    import { Link, router } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import ThreatBadge from '@/components/threatradar/ThreatBadge.svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { Select, SelectContent, SelectItem, SelectTrigger } from '@/components/ui/select';
    import { debounce } from '@/lib/utils';
    import { show } from '@/routes/threats/events';

    interface EventSource {
        id: number;
        name: string;
        source_type: string;
    }

    interface LinkedFinding {
        id: number;
        finding_number: string;
        severity: 'critical' | 'high' | 'medium' | 'low';
    }

    interface SecurityEventItem {
        id: number;
        event_source_id: number | null;
        external_event_id: string | null;
        event_type: string;
        occurred_at: string | null;
        received_at: string | null;
        created_at: string;
        event_source: EventSource | null;
        creator: { name: string } | null;
        findings: LinkedFinding[];
    }

    interface PaginationLink {
        url: string | null;
        label: string;
        active: boolean;
    }

    interface Pagination {
        current_page: number;
        data: SecurityEventItem[];
        from: number | null;
        last_page: number;
        links: PaginationLink[];
        per_page: number;
        to: number | null;
        total: number;
    }

    interface Filters {
        search?: string | null;
        source?: string | null;
        type?: string | null;
        sort?: string | null;
        direction?: string | null;
    }

    let {
        events,
        sources = [],
        eventTypes = [],
        filters = {},
    }: {
        events: Pagination;
        sources: EventSource[];
        eventTypes: string[];
        filters: Filters;
    } = $props();

    let search = $state(filters.search ?? '');
    let source = $state(filters.source ?? '');
    let type = $state(filters.type ?? '');
    let sort = $state(filters.sort ?? 'received_at');
    let direction = $state(filters.direction ?? 'desc');

    let isFirstRun = true;

    const applyFilters = debounce(() => {
        if (isFirstRun) {
            isFirstRun = false;
            return;
        }
        const params: Record<string, string> = {};
        if (search) params.search = search;
        if (source) params.source = source;
        if (type) params.type = type;
        if (sort) params.sort = sort;
        if (direction) params.direction = direction;

        router.get(index.url(), params, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    }, 280);

    function toggleSort(column: string) {
        if (sort === column) {
            direction = direction === 'asc' ? 'desc' : 'asc';
        } else {
            sort = column;
            direction = 'desc';
        }
        applyFilters();
    }

    function clearFilters() {
        search = '';
        source = '';
        type = '';
        sort = 'received_at';
        direction = 'desc';
        router.get(index.url(), {}, { preserveState: true, replace: true });
    }

    function formatDate(iso: string | null): string {
        if (!iso) return '—';
        const d = new Date(iso);
        return Number.isNaN(d.getTime())
            ? iso
            : d.toLocaleString(undefined, {
                  month: 'short',
                  day: 'numeric',
                  year: 'numeric',
                  hour: '2-digit',
                  minute: '2-digit',
              });
    }

    function formatEventType(val: string): string {
        return val.replace(/_/g, ' ').replace(/\b\w/g, (l) => l.toUpperCase());
    }

    $effect(() => {
        void search;
        void source;
        void type;
        applyFilters();
    });
</script>

<AppHead title="Security Events" />

<div class="events-shell">
    <div class="events-header">
        <div>
            <h1 class="events-title">Security Events</h1>
            <p class="events-subtitle">
                Raw security telemetry collected from external integrations and internal event sources
            </p>
        </div>
        <div class="header-badge">
            <ThreatBadge variant="active" size="md" pulse={true}>
                Ingestion Pipeline Active
            </ThreatBadge>
        </div>
    </div>

    <!-- Filters -->
    <div class="events-filters">
        <div class="filter-group">
            <Label for="search">Search</Label>
            <Input
                id="search"
                type="text"
                placeholder="External ID, event type..."
                bind:value={search}
                class="filter-input"
            />
        </div>

        <div class="filter-group">
            <Label for="source">Event Source</Label>
            <Select bind:value={source}>
                <SelectTrigger class="filter-select">
                    <span>
                        {sources.find((s) => String(s.id) === source)?.name || 'All Sources'}
                    </span>
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="">All Sources</SelectItem>
                    {#each sources as s (s.id)}
                        <SelectItem value={String(s.id)}>{s.name}</SelectItem>
                    {/each}
                </SelectContent>
            </Select>
        </div>

        <div class="filter-group">
            <Label for="type">Event Type</Label>
            <Select bind:value={type}>
                <SelectTrigger class="filter-select">
                    <span>
                        {type ? formatEventType(type) : 'All Event Types'}
                    </span>
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="">All Event Types</SelectItem>
                    {#each eventTypes as et (et)}
                        <SelectItem value={et}>{formatEventType(et)}</SelectItem>
                    {/each}
                </SelectContent>
            </Select>
        </div>

        {#if search || source || type}
            <div class="filter-actions">
                <Button variant="outline" onclick={clearFilters} class="btn-reset">
                    Reset Filters
                </Button>
            </div>
        {/if}
    </div>

    <!-- Stats Summary Bar -->
    <div class="events-stats">
        <div class="stat-item">
            <span class="stat-label">Total Events</span>
            <span class="stat-value">{events.total}</span>
        </div>
        <div class="stat-item">
            <span class="stat-label">Configured Sources</span>
            <span class="stat-value">{sources.length}</span>
        </div>
        <div class="stat-item">
            <span class="stat-label">Showing</span>
            <span class="stat-value">
                {#if events.from && events.to}
                    {events.from}–{events.to}
                {:else}
                    0
                {/if}
            </span>
        </div>
    </div>

    <!-- Events Table -->
    {#if events.data.length > 0}
        <div class="events-table-wrapper">
            <table class="events-table">
                <thead>
                    <tr>
                        <th>
                            <button
                                type="button"
                                class="th-sort"
                                class:active={sort === 'external_event_id'}
                                onclick={() => toggleSort('external_event_id')}
                            >
                                External ID
                                {#if sort === 'external_event_id'}
                                    <span class="sort-icon">{direction === 'asc' ? '↑' : '↓'}</span>
                                {/if}
                            </button>
                        </th>
                        <th>
                            <button
                                type="button"
                                class="th-sort"
                                class:active={sort === 'event_type'}
                                onclick={() => toggleSort('event_type')}
                            >
                                Event Type
                                {#if sort === 'event_type'}
                                    <span class="sort-icon">{direction === 'asc' ? '↑' : '↓'}</span>
                                {/if}
                            </button>
                        </th>
                        <th>Source</th>
                        <th>Findings</th>
                        <th>
                            <button
                                type="button"
                                class="th-sort"
                                class:active={sort === 'occurred_at'}
                                onclick={() => toggleSort('occurred_at')}
                            >
                                Occurred
                                {#if sort === 'occurred_at'}
                                    <span class="sort-icon">{direction === 'asc' ? '↑' : '↓'}</span>
                                {/if}
                            </button>
                        </th>
                        <th>
                            <button
                                type="button"
                                class="th-sort"
                                class:active={sort === 'received_at'}
                                onclick={() => toggleSort('received_at')}
                            >
                                Received
                                {#if sort === 'received_at'}
                                    <span class="sort-icon">{direction === 'asc' ? '↑' : '↓'}</span>
                                {/if}
                            </button>
                        </th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    {#each events.data as ev (ev.id)}
                        <tr>
                            <td class="event-id">
                                {ev.external_event_id || `EVT-${ev.id}`}
                            </td>
                            <td>
                                <span class="event-type-pill">
                                    {formatEventType(ev.event_type)}
                                </span>
                            </td>
                            <td class="event-source">
                                {#if ev.event_source}
                                    <span>{ev.event_source.name}</span>
                                {:else}
                                    <span class="muted">Manual / Direct</span>
                                {/if}
                            </td>
                            <td>
                                {#if ev.findings && ev.findings.length > 0}
                                    <ThreatBadge variant="active" size="sm">
                                        {ev.findings.length} Linked
                                    </ThreatBadge>
                                {:else}
                                    <ThreatBadge variant="default" size="sm">
                                        Unlinked
                                    </ThreatBadge>
                                {/if}
                            </td>
                            <td class="event-date">{formatDate(ev.occurred_at)}</td>
                            <td class="event-date">{formatDate(ev.received_at)}</td>
                            <td class="event-actions">
                                <Link href={show(ev.id)}>
                                    <Button variant="ghost" size="sm" class="btn-view">
                                        Inspect
                                    </Button>
                                </Link>
                            </td>
                        </tr>
                    {/each}
                </tbody>
            </table>
        </div>

        {#if events.last_page > 1}
            <div class="pagination">
                {#each events.links as link, idx (idx)}
                    {#if link.url}
                        <button
                            type="button"
                            class="page-link"
                            class:active={link.active}
                            onclick={() => link.url && router.get(link.url, {}, { preserveState: true })}
                        >
                            {@html link.label}
                        </button>
                    {:else}
                        <span class="page-link disabled">
                            {@html link.label}
                        </span>
                    {/if}
                {/each}
            </div>
        {/if}
    {:else}
        <div class="empty-state">
            <svg
                class="empty-icon"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="1.8"
            >
                <polyline points="22 12 18 12 15 21 9 3 6 12 2 12" />
            </svg>
            <h3 class="empty-title">No security events found</h3>
            <p class="empty-text">
                {#if search || source || type}
                    Try adjusting your search or filter criteria.
                {:else}
                    Security events ingested from integrations or manual feeds will appear here.
                {/if}
            </p>
            {#if search || source || type}
                <Button variant="outline" onclick={clearFilters} class="mt-4">
                    Clear Filters
                </Button>
            {/if}
        </div>
    {/if}
</div>

<style>
    .events-shell {
        max-width: 1280px;
        margin: 0 auto;
        padding: 24px;
    }

    .events-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 28px;
        gap: 16px;
        flex-wrap: wrap;
    }

    .events-title {
        font-size: 28px;
        font-weight: 800;
        color: #f3f6ff;
        line-height: 1.2;
        margin-bottom: 4px;
    }

    .events-subtitle {
        font-size: 14px;
        color: #9aa6c4;
    }

    .events-filters {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 16px;
        padding: 20px;
        background: rgba(12, 18, 38, 0.55);
        border: 1px solid rgba(150, 175, 230, 0.12);
        border-radius: 16px;
        margin-bottom: 20px;
        backdrop-filter: blur(14px);
        align-items: end;
    }

    .filter-group {
        display: flex;
        flex-direction: column;
        gap: 6px;
    }

    .filter-actions {
        display: flex;
        align-items: flex-end;
    }

    :global(.filter-input),
    :global(.filter-select) {
        background: rgba(6, 10, 24, 0.6);
        border: 1px solid rgba(150, 175, 230, 0.15);
        color: #f3f6ff;
    }

    :global(.btn-reset) {
        border-color: rgba(150, 175, 230, 0.2);
        color: #9aa6c4;
    }

    .events-stats {
        display: flex;
        flex-wrap: wrap;
        gap: 28px;
        margin-bottom: 20px;
        padding: 16px 20px;
        background: rgba(12, 18, 38, 0.45);
        border: 1px solid rgba(150, 175, 230, 0.1);
        border-radius: 14px;
        backdrop-filter: blur(12px);
    }

    .stat-item {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .stat-label {
        font-size: 13px;
        color: #9aa6c4;
    }

    .stat-value {
        font-size: 16px;
        font-weight: 700;
        color: #5df0a8;
    }

    .events-table-wrapper {
        overflow-x: auto;
        background: rgba(12, 18, 38, 0.55);
        border: 1px solid rgba(150, 175, 230, 0.12);
        border-radius: 16px;
        backdrop-filter: blur(14px);
    }

    .events-table {
        width: 100%;
        border-collapse: collapse;
    }

    .events-table thead {
        background: rgba(6, 10, 24, 0.6);
        border-bottom: 1px solid rgba(150, 175, 230, 0.12);
    }

    .events-table th {
        padding: 14px 16px;
        text-align: left;
        font-size: 12px;
        font-weight: 600;
        color: #9aa6c4;
        text-transform: uppercase;
        letter-spacing: 0.05em;
    }

    .th-sort {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: none;
        border: none;
        color: inherit;
        font: inherit;
        cursor: pointer;
        padding: 0;
        transition: color 0.2s;
    }

    .th-sort:hover,
    .th-sort.active {
        color: #5df0a8;
    }

    .sort-icon {
        font-size: 14px;
    }

    .events-table tbody tr {
        border-bottom: 1px solid rgba(150, 175, 230, 0.08);
        transition: background 0.2s;
    }

    .events-table tbody tr:hover {
        background: rgba(93, 240, 168, 0.05);
    }

    .events-table td {
        padding: 14px 16px;
        font-size: 14px;
        color: #f3f6ff;
    }

    .event-id {
        font-weight: 600;
        color: #5df0a8;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 13px;
    }

    .event-type-pill {
        display: inline-flex;
        align-items: center;
        padding: 3px 10px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 500;
        background: rgba(16, 24, 48, 0.7);
        border: 1px solid rgba(150, 175, 230, 0.18);
        color: #f3f6ff;
    }

    .event-source {
        color: #9aa6c4;
    }

    .event-source .muted {
        color: #6b7796;
        font-style: italic;
    }

    .event-date {
        color: #9aa6c4;
        font-size: 13px;
        white-space: nowrap;
    }

    .event-actions {
        text-align: right;
    }

    :global(.btn-view) {
        color: #5df0a8;
    }

    :global(.btn-view:hover) {
        background: rgba(93, 240, 168, 0.12);
        color: #5df0a8;
    }

    .pagination {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        margin-top: 24px;
        flex-wrap: wrap;
    }

    .page-link {
        padding: 8px 14px;
        border-radius: 10px;
        font-size: 13px;
        color: #9aa6c4;
        background: rgba(12, 18, 38, 0.55);
        border: 1px solid rgba(150, 175, 230, 0.12);
        cursor: pointer;
        transition: all 0.2s;
    }

    .page-link:hover:not(.disabled) {
        border-color: rgba(93, 240, 168, 0.4);
        color: #f3f6ff;
    }

    .page-link.active {
        background: rgba(93, 240, 168, 0.16);
        border-color: #5df0a8;
        color: #5df0a8;
        font-weight: 600;
    }

    .page-link.disabled {
        opacity: 0.4;
        cursor: not-allowed;
    }

    .empty-state {
        text-align: center;
        padding: 64px 24px;
        background: rgba(12, 18, 38, 0.55);
        border: 1px solid rgba(150, 175, 230, 0.12);
        border-radius: 16px;
        backdrop-filter: blur(14px);
    }

    .empty-icon {
        width: 48px;
        height: 48px;
        margin: 0 auto 16px;
        color: #5df0a8;
        opacity: 0.7;
    }

    .empty-title {
        font-size: 18px;
        font-weight: 700;
        color: #f3f6ff;
        margin-bottom: 6px;
    }

    .empty-text {
        font-size: 14px;
        color: #9aa6c4;
    }
</style>
