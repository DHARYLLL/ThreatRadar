<script module lang="ts">
    import { index } from '@/routes/threats/correlation';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Threat Management',
                href: index(),
            },
            {
                title: 'Event Correlation',
                href: index(),
            },
        ],
    };
</script>

<script lang="ts">
    import { Link, router } from '@inertiajs/svelte';
    import GitBranch from '@lucide/svelte/icons/git-branch';
    import Globe from '@lucide/svelte/icons/globe';
    import AppHead from '@/components/AppHead.svelte';
    import EmptyState from '@/components/threatradar/EmptyState.svelte';
    import ResponsiveTable from '@/components/threatradar/ResponsiveTable.svelte';
    import ThreatBadge from '@/components/threatradar/ThreatBadge.svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { Select, SelectContent, SelectItem, SelectTrigger } from '@/components/ui/select';
    import { debounce } from '@/lib/utils';
    import { index as scansIndex } from '@/routes/scans';
    import { show } from '@/routes/threats/correlation';

    interface CorrelationGroupItem {
        id: number;
        group_number: string;
        name: string;
        description: string | null;
        status: string;
        reviewed_at: string | null;
        created_at: string;
        creator_name: string | null;
        reviewer_name: string | null;
        findings_count: number;
    }

    interface PaginationLink {
        url: string | null;
        label: string;
        active: boolean;
    }

    interface Pagination {
        current_page: number;
        data: CorrelationGroupItem[];
        from: number | null;
        last_page: number;
        links: PaginationLink[];
        to: number | null;
        total: number;
    }

    let {
        groups,
        filters = {},
    }: {
        groups: Pagination;
        filters: { search?: string | null; status?: string | null };
    } = $props();

    let search = $state(filters.search ?? '');
    let status = $state(filters.status ?? '');

    const statusOptions = [
        { value: '', label: 'All Statuses' },
        { value: 'proposed', label: 'Proposed' },
        { value: 'under_review', label: 'Under Review' },
        { value: 'confirmed', label: 'Confirmed' },
        { value: 'rejected', label: 'Rejected' },
        { value: 'closed', label: 'Closed' },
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

        router.get(index.url(), params, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    }, 280);

    function clearFilters() {
        search = '';
        status = '';
        router.get(index.url(), {}, { preserveState: true, replace: true });
    }

    function formatStatus(val: string): string {
        return val.replace(/_/g, ' ').replace(/\b\w/g, (l) => l.toUpperCase());
    }

    function statusVariant(val: string): 'active' | 'high' | 'medium' | 'low' | 'default' {
        switch (val) {
            case 'confirmed':
                return 'active';
            case 'under_review':
                return 'medium';
            case 'rejected':
                return 'high';
            case 'proposed':
                return 'low';
            default:
                return 'default';
        }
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
              });
    }

    $effect(() => {
        void search;
        void status;
        applyFilters();
    });
</script>

<AppHead title="Event Correlation" />

<div class="corr-shell">
    <div class="corr-header">
        <div>
            <h1 class="corr-title">Event Correlation</h1>
            <p class="corr-subtitle">
                Automatically proposed finding clusters across shared domains, assets, and resolved IPs for analyst review
            </p>
        </div>
        <Link href={scansIndex()}>
            <Button class="btn-create">
                <Globe class="size-4" />
                Scan Website
            </Button>
        </Link>
    </div>

    <div class="corr-filters">
        <div class="filter-group">
            <Label for="search">Search</Label>
            <Input
                id="search"
                type="text"
                placeholder="Group number, name, description..."
                bind:value={search}
                class="filter-input"
            />
        </div>

        <div class="filter-group">
            <Label for="status">Review Status</Label>
            <Select bind:value={status}>
                <SelectTrigger class="filter-select">
                    <span>
                        {statusOptions.find((o) => o.value === status)?.label || 'All Statuses'}
                    </span>
                </SelectTrigger>
                <SelectContent>
                    {#each statusOptions as opt (opt.value)}
                        <SelectItem value={opt.value}>{opt.label}</SelectItem>
                    {/each}
                </SelectContent>
            </Select>
        </div>

        {#if search || status}
            <div class="filter-actions">
                <Button variant="outline" onclick={clearFilters} class="btn-reset">
                    Reset Filters
                </Button>
            </div>
        {/if}
    </div>

    <div class="corr-stats">
        <div class="stat-item">
            <span class="stat-label">Correlation Groups</span>
            <span class="stat-value">{groups.total}</span>
        </div>
        <div class="stat-item">
            <span class="stat-label">Showing</span>
            <span class="stat-value">
                {#if groups.from && groups.to}
                    {groups.from}–{groups.to}
                {:else}
                    0
                {/if}
            </span>
        </div>
    </div>

    {#if groups.data.length > 0}
        <div class="corr-table-wrapper">
            <ResponsiveTable label="Event Correlation Groups">
                <table class="corr-table">
                    <thead>
                        <tr>
                            <th>Group #</th>
                            <th>Name</th>
                            <th>Review Status</th>
                            <th>Linked Findings</th>
                            <th>Creator</th>
                            <th>Reviewer</th>
                            <th>Created</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        {#each groups.data as g (g.id)}
                            <tr>
                                <td class="group-num" data-label="Group #">{g.group_number}</td>
                                <td class="group-name" data-label="Name">{g.name}</td>
                                <td data-label="Review Status">
                                    <ThreatBadge variant={statusVariant(g.status)} size="sm">
                                        {formatStatus(g.status)}
                                    </ThreatBadge>
                                </td>
                                <td class="muted-cell tr-tabular" data-label="Linked Findings">{g.findings_count} finding(s)</td>
                                <td class="muted-cell" data-label="Creator">{g.creator_name ?? 'System'}</td>
                                <td class="muted-cell" data-label="Reviewer">{g.reviewer_name ?? 'Pending'}</td>
                                <td class="muted-cell" data-label="Created">{formatDate(g.created_at)}</td>
                                <td class="text-right" data-label="Actions">
                                    <Link href={show(g.id)}>
                                        <Button variant="ghost" size="sm" class="btn-view">
                                            Inspect
                                        </Button>
                                    </Link>
                                </td>
                            </tr>
                        {/each}
                    </tbody>
                </table>
            </ResponsiveTable>
        </div>

        {#if groups.last_page > 1}
            <div class="pagination">
                {#each groups.links as link, idx (idx)}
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
        <div class="corr-table-wrapper">
            <EmptyState
                title="No correlation groups proposed yet"
                description={search || status
                    ? 'Try adjusting your search or status filter.'
                    : 'Correlation groups are proposed automatically when URL scans detect multiple threats on the same domain, asset, or shared IP.'}
            >
                {#snippet icon()}
                    <GitBranch class="size-6 text-[#38BDF8]" />
                {/snippet}
                {#snippet action()}
                    <Link href={scansIndex()}>
                        <Button class="btn-create">Scan Website</Button>
                    </Link>
                {/snippet}
            </EmptyState>
        </div>
    {/if}
</div>

<style>
    .corr-shell {
        width: 100%;
        max-width: 1380px;
        margin: 0 auto;
        padding: 1.5rem 1.5rem 3rem;
    }

    .corr-header {
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        gap: 1rem;
        flex-wrap: wrap;
        padding-bottom: 1.25rem;
        border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        margin-bottom: 1.25rem;
    }

    .corr-title {
        font-size: 1.5rem;
        font-weight: 700;
        letter-spacing: -0.02em;
        line-height: 1.25;
        color: #f4f6fb;
        margin-bottom: 0.25rem;
    }

    .corr-subtitle {
        font-size: 14px;
        color: #98a2b3;
    }

    :global(.btn-create) {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        background: #38bdf8;
        color: #031525;
        font-weight: 600;
        padding: 0.5rem 1rem;
        border-radius: 8px;
    }

    :global(.btn-create .icon) {
        width: 18px;
        height: 18px;
    }

    .corr-filters {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 16px;
        padding: 1rem;
        background: #0e131f;
        border: 1px solid rgba(255, 255, 255, 0.08);
        border-radius: 12px;
        margin-bottom: 20px;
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
        background: #090d16;
        border: 1px solid rgba(255, 255, 255, 0.14);
        color: #f4f6fb;
    }

    :global(.btn-reset) {
        border-color: rgba(150, 175, 230, 0.2);
        color: #98a2b3;
    }

    .corr-stats {
        display: flex;
        gap: 28px;
        margin-bottom: 20px;
        padding: 0.875rem 1.25rem;
        background: #0e131f;
        border: 1px solid rgba(255, 255, 255, 0.08);
        border-radius: 12px;
    }

    .stat-item {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .stat-label {
        font-size: 13px;
        color: #98a2b3;
    }

    .stat-value {
        font-size: 16px;
        font-weight: 700;
        color: #38bdf8;
    }

    .corr-table-wrapper {
        overflow-x: auto;
        background: #0e131f;
        border: 1px solid rgba(255, 255, 255, 0.08);
        border-radius: 12px;
    }

    .corr-table {
        width: 100%;
        border-collapse: collapse;
    }

    .corr-table thead {
        background: #090d16;
        border-bottom: 1px solid rgba(255, 255, 255, 0.08);
    }

    .corr-table th {
        padding: 14px 16px;
        text-align: left;
        font-size: 12px;
        font-weight: 600;
        color: #98a2b3;
        text-transform: uppercase;
        letter-spacing: 0.05em;
    }

    .corr-table tbody tr {
        border-bottom: 1px solid rgba(255, 255, 255, 0.06);
        transition: background 0.2s;
    }

    .corr-table tbody tr:hover {
        background: rgba(56, 189, 248, 0.05);
    }

    .corr-table td {
        padding: 14px 16px;
        font-size: 14px;
        color: #f4f6fb;
    }

    .group-num {
        font-weight: 600;
        color: #38bdf8;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    }

    .group-name {
        font-weight: 600;
    }

    .muted-cell {
        color: #98a2b3;
        font-size: 13px;
    }

    :global(.btn-view) {
        color: #38bdf8;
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
        color: #98a2b3;
        background: #0e131f;
        border: 1px solid rgba(255, 255, 255, 0.08);
        cursor: pointer;
    }

    .page-link.active {
        background: rgba(56, 189, 248, 0.16);
        border-color: #38bdf8;
        color: #38bdf8;
        font-weight: 600;
    }

    .page-link.disabled {
        opacity: 0.4;
        cursor: not-allowed;
    }

    .empty-state {
        text-align: center;
        padding: 64px 24px;
        background: #0e131f;
        border: 1px solid rgba(255, 255, 255, 0.08);
        border-radius: 12px;
    }

    .empty-icon {
        width: 48px;
        height: 48px;
        margin: 0 auto 16px;
        color: #38bdf8;
        opacity: 0.7;
    }

    .empty-title {
        font-size: 18px;
        font-weight: 700;
        color: #f4f6fb;
        margin-bottom: 6px;
    }

    .empty-text {
        font-size: 14px;
        color: #98a2b3;
    }
</style>
