<script module lang="ts">
    import { index } from '@/routes/operations/incidents';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Operations',
                href: index(),
            },
            {
                title: 'Incidents',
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
    import { create, show } from '@/routes/operations/incidents';

    interface IncidentItem {
        id: number;
        incident_number: string;
        title: string;
        severity: 'critical' | 'high' | 'medium' | 'low';
        status: string;
        detected_at: string | null;
        resolved_at: string | null;
        closed_at: string | null;
        creator_name: string | null;
        findings_count: number;
    }

    interface PaginationLink {
        url: string | null;
        label: string;
        active: boolean;
    }

    interface Pagination {
        current_page: number;
        data: IncidentItem[];
        from: number | null;
        last_page: number;
        links: PaginationLink[];
        to: number | null;
        total: number;
    }

    let {
        incidents,
        statusCounts = { open: 0, investigating: 0, contained: 0, remediating: 0, resolved: 0, closed: 0 },
        filters = {},
    }: {
        incidents: Pagination;
        statusCounts: Record<string, number>;
        filters: { search?: string | null; status?: string | null; severity?: string | null };
    } = $props();

    let search = $state(filters.search ?? '');
    let status = $state(filters.status ?? '');
    let severity = $state(filters.severity ?? '');

    const statusOptions = [
        { value: '', label: 'All Statuses' },
        { value: 'open', label: 'Open' },
        { value: 'investigating', label: 'Investigating' },
        { value: 'contained', label: 'Contained' },
        { value: 'remediating', label: 'Remediating' },
        { value: 'resolved', label: 'Resolved' },
        { value: 'closed', label: 'Closed' },
    ];

    const severityOptions = [
        { value: '', label: 'All Severities' },
        { value: 'critical', label: 'Critical' },
        { value: 'high', label: 'High' },
        { value: 'medium', label: 'Medium' },
        { value: 'low', label: 'Low' },
    ];

    let isFirstRun = true;

    const applyFilters = debounce(() => {
        if (isFirstRun) {
            isFirstRun = false;
            return;
        }
        const params: Record<string, string> = {};
        if (search) params.search = search;
        if (status) params.status = status;
        if (severity) params.severity = severity;

        router.get(index.url(), params, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    }, 280);

    function clearFilters() {
        search = '';
        status = '';
        severity = '';
        router.get(index.url(), {}, { preserveState: true, replace: true });
    }

    function formatStatus(val: string): string {
        return val.replace(/_/g, ' ').replace(/\b\w/g, (l) => l.toUpperCase());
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

    $effect(() => {
        void search;
        void status;
        void severity;
        applyFilters();
    });
</script>

<AppHead title="Incidents" />

<div class="inc-shell">
    <div class="inc-header">
        <div>
            <h1 class="inc-title">Security Incidents</h1>
            <p class="inc-subtitle">
                Track active investigations, responder assignments, containment actions, and incident closure
            </p>
        </div>
        <Link href={create()}>
            <Button class="btn-create">
                <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M12 5v14M5 12h14" />
                </svg>
                Declare Incident
            </Button>
        </Link>
    </div>

    <!-- 6-Status Overview Strip -->
    <div class="status-strip">
        {#each statusOptions.slice(1) as opt (opt.value)}
            <div class="status-tile">
                <span class="st-label">{opt.label}</span>
                <span class="st-val">{statusCounts[opt.value] ?? 0}</span>
            </div>
        {/each}
    </div>

    <!-- Filters -->
    <div class="inc-filters">
        <div class="filter-group">
            <Label for="search">Search</Label>
            <Input
                id="search"
                type="text"
                placeholder="Incident #, title, description..."
                bind:value={search}
                class="filter-input"
            />
        </div>

        <div class="filter-group">
            <Label>Severity</Label>
            <Select bind:value={severity}>
                <SelectTrigger class="filter-select">
                    <span>{severityOptions.find((o) => o.value === severity)?.label || 'All Severities'}</span>
                </SelectTrigger>
                <SelectContent>
                    {#each severityOptions as opt (opt.value)}
                        <SelectItem value={opt.value}>{opt.label}</SelectItem>
                    {/each}
                </SelectContent>
            </Select>
        </div>

        <div class="filter-group">
            <Label>Status</Label>
            <Select bind:value={status}>
                <SelectTrigger class="filter-select">
                    <span>{statusOptions.find((o) => o.value === status)?.label || 'All Statuses'}</span>
                </SelectTrigger>
                <SelectContent>
                    {#each statusOptions as opt (opt.value)}
                        <SelectItem value={opt.value}>{opt.label}</SelectItem>
                    {/each}
                </SelectContent>
            </Select>
        </div>

        {#if search || status || severity}
            <div class="filter-actions">
                <Button variant="outline" onclick={clearFilters} class="btn-reset">
                    Reset Filters
                </Button>
            </div>
        {/if}
    </div>

    {#if incidents.data.length > 0}
        <div class="inc-table-wrapper">
            <table class="inc-table">
                <thead>
                    <tr>
                        <th>Incident #</th>
                        <th>Title</th>
                        <th>Severity</th>
                        <th>Status</th>
                        <th>Linked Findings</th>
                        <th>Creator</th>
                        <th>Detected</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    {#each incidents.data as inc (inc.id)}
                        <tr>
                            <td class="inc-num">{inc.incident_number}</td>
                            <td class="inc-name">{inc.title}</td>
                            <td>
                                <ThreatBadge variant={inc.severity} size="sm">{inc.severity}</ThreatBadge>
                            </td>
                            <td>
                                <ThreatBadge variant={inc.status === 'resolved' || inc.status === 'closed' ? 'active' : 'system'} size="sm">
                                    {formatStatus(inc.status)}
                                </ThreatBadge>
                            </td>
                            <td class="muted-cell">{inc.findings_count} finding(s)</td>
                            <td class="muted-cell">{inc.creator_name ?? 'System'}</td>
                            <td class="muted-cell">{formatDate(inc.detected_at)}</td>
                            <td class="text-right">
                                <Link href={show(inc.id)}>
                                    <Button variant="ghost" size="sm" class="btn-view">Inspect</Button>
                                </Link>
                            </td>
                        </tr>
                    {/each}
                </tbody>
            </table>
        </div>

        {#if incidents.last_page > 1}
            <div class="pagination">
                {#each incidents.links as link, idx (idx)}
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
                        <span class="page-link disabled">{@html link.label}</span>
                    {/if}
                {/each}
            </div>
        {/if}
    {:else}
        <div class="empty-state">
            <h3 class="empty-title">No security incidents found</h3>
            <p class="empty-text">
                {#if search || status || severity}
                    Try adjusting your search or filter criteria.
                {:else}
                    Declare an incident when a threat finding requires coordinated response.
                {/if}
            </p>
            <Link href={create()}>
                <Button class="btn-create mt-4">Declare Incident</Button>
            </Link>
        </div>
    {/if}
</div>

<style>
    .inc-shell {
        max-width: 1280px;
        margin: 0 auto;
        padding: 24px;
    }

    .inc-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 24px;
        gap: 16px;
        flex-wrap: wrap;
    }

    .inc-title {
        font-size: 28px;
        font-weight: 800;
        color: #f3f6ff;
        line-height: 1.2;
        margin-bottom: 4px;
    }

    .inc-subtitle {
        font-size: 14px;
        color: #9aa6c4;
    }

    :global(.btn-create) {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: linear-gradient(180deg, #5df0a8, #2fd38a);
        color: #032018;
        font-weight: 600;
        padding: 12px 20px;
        border-radius: 999px;
        box-shadow: 0 10px 30px -8px rgba(93, 240, 168, 0.55);
    }

    :global(.btn-create .icon) {
        width: 18px;
        height: 18px;
    }

    .status-strip {
        display: grid;
        grid-template-columns: repeat(6, 1fr);
        gap: 12px;
        margin-bottom: 20px;
    }

    .status-tile {
        padding: 14px 16px;
        border-radius: 14px;
        background: rgba(12, 18, 38, 0.55);
        border: 1px solid rgba(150, 175, 230, 0.12);
        backdrop-filter: blur(12px);
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .st-label {
        font-size: 12.5px;
        color: #9aa6c4;
    }

    .st-val {
        font-size: 18px;
        font-weight: 800;
        color: #5df0a8;
    }

    .inc-filters {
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

    .inc-table-wrapper {
        overflow-x: auto;
        background: rgba(12, 18, 38, 0.55);
        border: 1px solid rgba(150, 175, 230, 0.12);
        border-radius: 16px;
        backdrop-filter: blur(14px);
    }

    .inc-table {
        width: 100%;
        border-collapse: collapse;
    }

    .inc-table thead {
        background: rgba(6, 10, 24, 0.6);
        border-bottom: 1px solid rgba(150, 175, 230, 0.12);
    }

    .inc-table th {
        padding: 14px 16px;
        text-align: left;
        font-size: 12px;
        font-weight: 600;
        color: #9aa6c4;
        text-transform: uppercase;
        letter-spacing: 0.05em;
    }

    .inc-table tbody tr {
        border-bottom: 1px solid rgba(150, 175, 230, 0.08);
        transition: background 0.2s;
    }

    .inc-table tbody tr:hover {
        background: rgba(93, 240, 168, 0.05);
    }

    .inc-table td {
        padding: 14px 16px;
        font-size: 14px;
        color: #f3f6ff;
    }

    .inc-num {
        font-weight: 600;
        color: #5df0a8;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    }

    .inc-name {
        font-weight: 600;
        max-width: 280px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .muted-cell {
        color: #9aa6c4;
        font-size: 13px;
    }

    :global(.btn-view) {
        color: #5df0a8;
    }

    .pagination {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        margin-top: 24px;
    }

    .page-link {
        padding: 8px 14px;
        border-radius: 10px;
        font-size: 13px;
        color: #9aa6c4;
        background: rgba(12, 18, 38, 0.55);
        border: 1px solid rgba(150, 175, 230, 0.12);
        cursor: pointer;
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

    @media (max-width: 980px) {
        .status-strip {
            grid-template-columns: repeat(3, 1fr);
        }
    }

    @media (max-width: 560px) {
        .status-strip {
            grid-template-columns: repeat(2, 1fr);
        }
    }
</style>
