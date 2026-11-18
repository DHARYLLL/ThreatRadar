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
    import AppHead from '@/components/AppHead.svelte';
    import ThreatBadge from '@/components/threatradar/ThreatBadge.svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { Select, SelectContent, SelectItem, SelectTrigger } from '@/components/ui/select';
    import { debounce } from '@/lib/utils';
    import { create, show } from '@/routes/threats/correlation';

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
                Group potentially related threat findings by shared IPs, domains, hashes, assets, or timestamps
            </p>
        </div>
        <Link href={create()}>
            <Button class="btn-create">
                <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M12 5v14M5 12h14" />
                </svg>
                New Correlation Group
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
                            <td class="group-num">{g.group_number}</td>
                            <td class="group-name">{g.name}</td>
                            <td>
                                <ThreatBadge variant={statusVariant(g.status)} size="sm">
                                    {formatStatus(g.status)}
                                </ThreatBadge>
                            </td>
                            <td class="muted-cell">{g.findings_count} finding(s)</td>
                            <td class="muted-cell">{g.creator_name ?? 'System'}</td>
                            <td class="muted-cell">{g.reviewer_name ?? 'Pending'}</td>
                            <td class="muted-cell">{formatDate(g.created_at)}</td>
                            <td class="text-right">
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
        <div class="empty-state">
            <svg class="empty-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                <circle cx="18" cy="18" r="3" />
                <circle cx="6" cy="6" r="3" />
                <path d="M6 21V9a9 9 0 0 0 9 9" />
            </svg>
            <h3 class="empty-title">No correlation groups found</h3>
            <p class="empty-text">
                {#if search || status}
                    Try adjusting your search or status filter.
                {:else}
                    Create a correlation group to link related threat findings for analyst review.
                {/if}
            </p>
            <Link href={create()}>
                <Button class="btn-create mt-4">New Correlation Group</Button>
            </Link>
        </div>
    {/if}
</div>

<style>
    .corr-shell {
        max-width: 1280px;
        margin: 0 auto;
        padding: 24px;
    }

    .corr-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 28px;
        gap: 16px;
        flex-wrap: wrap;
    }

    .corr-title {
        font-size: 28px;
        font-weight: 800;
        color: #f3f6ff;
        line-height: 1.2;
        margin-bottom: 4px;
    }

    .corr-subtitle {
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

    .corr-filters {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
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

    .corr-stats {
        display: flex;
        gap: 28px;
        margin-bottom: 20px;
        padding: 16px 20px;
        background: rgba(12, 18, 38, 0.45);
        border: 1px solid rgba(150, 175, 230, 0.1);
        border-radius: 14px;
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

    .corr-table-wrapper {
        overflow-x: auto;
        background: rgba(12, 18, 38, 0.55);
        border: 1px solid rgba(150, 175, 230, 0.12);
        border-radius: 16px;
        backdrop-filter: blur(14px);
    }

    .corr-table {
        width: 100%;
        border-collapse: collapse;
    }

    .corr-table thead {
        background: rgba(6, 10, 24, 0.6);
        border-bottom: 1px solid rgba(150, 175, 230, 0.12);
    }

    .corr-table th {
        padding: 14px 16px;
        text-align: left;
        font-size: 12px;
        font-weight: 600;
        color: #9aa6c4;
        text-transform: uppercase;
        letter-spacing: 0.05em;
    }

    .corr-table tbody tr {
        border-bottom: 1px solid rgba(150, 175, 230, 0.08);
        transition: background 0.2s;
    }

    .corr-table tbody tr:hover {
        background: rgba(93, 240, 168, 0.05);
    }

    .corr-table td {
        padding: 14px 16px;
        font-size: 14px;
        color: #f3f6ff;
    }

    .group-num {
        font-weight: 600;
        color: #5df0a8;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    }

    .group-name {
        font-weight: 600;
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
