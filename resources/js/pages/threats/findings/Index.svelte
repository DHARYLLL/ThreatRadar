<script module lang="ts">
    import { index } from '@/routes/threats/findings';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Threat Management',
                href: index(),
            },
            {
                title: 'Threat Findings',
                href: index(),
            },
        ],
    };
</script>

<script lang="ts">
    import { Link, router } from '@inertiajs/svelte';
    import Globe from '@lucide/svelte/icons/globe';
    import Shield from '@lucide/svelte/icons/shield';
    import AppHead from '@/components/AppHead.svelte';
    import EmptyState from '@/components/threatradar/EmptyState.svelte';
    import ThreatBadge from '@/components/threatradar/ThreatBadge.svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { Select, SelectContent, SelectItem, SelectTrigger } from '@/components/ui/select';
    import { index as scansIndex } from '@/routes/scans';
    import { show } from '@/routes/threats/findings';
    import { debounce } from '@/lib/utils';

    interface ThreatCategory {
        id: number;
        name: string;
        description: string | null;
    }

    interface Finding {
        id: number;
        finding_number: string;
        title: string;
        severity: 'critical' | 'high' | 'medium' | 'low';
        status: string;
        detected_at: string | null;
        created_at: string;
        category: ThreatCategory | null;
        creator: { name: string } | null;
        security_event: { id: number; event_type: string } | null;
    }

    interface PaginationLink {
        url: string | null;
        label: string;
        active: boolean;
    }

    interface Pagination {
        current_page: number;
        data: Finding[];
        first_page_url: string;
        from: number | null;
        last_page: number;
        last_page_url: string;
        links: PaginationLink[];
        next_page_url: string | null;
        path: string;
        per_page: number;
        prev_page_url: string | null;
        to: number | null;
        total: number;
    }

    let {
        findings,
        categories,
        filters = {},
    }: {
        findings: Pagination;
        categories: ThreatCategory[];
        filters?: {
            search?: string;
            severity?: string;
            status?: string;
            category?: string;
            sort?: string;
            direction?: string;
        };
    } = $props();

    const filterMap = !Array.isArray(filters) && filters ? filters : {};

    let search = $state(typeof filterMap.search === 'string' ? filterMap.search : '');
    let severity = $state(typeof filterMap.severity === 'string' ? filterMap.severity : '');
    let status = $state(typeof filterMap.status === 'string' ? filterMap.status : '');
    let category = $state(filterMap.category != null ? String(filterMap.category) : '');
    let sort = $state(typeof filterMap.sort === 'string' ? filterMap.sort : '');
    let direction = $state(typeof filterMap.direction === 'string' && filterMap.direction ? filterMap.direction : 'desc');

    const severityOptions = [
        { value: '', label: 'All Severities' },
        { value: 'critical', label: 'Critical' },
        { value: 'high', label: 'High' },
        { value: 'medium', label: 'Medium' },
        { value: 'low', label: 'Low' },
    ];

    const statusOptions = [
        { value: '', label: 'All Statuses' },
        { value: 'new', label: 'New' },
        { value: 'investigating', label: 'Investigating' },
        { value: 'confirmed', label: 'Confirmed' },
        { value: 'false_positive', label: 'False Positive' },
        { value: 'resolved', label: 'Resolved' },
    ];

    const sortOptions = [
        { value: '', label: 'Default (Newest)' },
        { value: 'finding_number', label: 'Finding Number' },
        { value: 'severity', label: 'Severity' },
        { value: 'detected_at', label: 'Detected Date' },
    ];

    let isFirstRun = true;

    const applyFilters = debounce(() => {
        router.get(
            index(),
            {
                search: search || undefined,
                severity: severity || undefined,
                status: status || undefined,
                category: category || undefined,
                sort: sort || undefined,
                direction: sort ? direction || 'desc' : undefined,
            },
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        );
    }, 300);

    function handleSortChange(newSort: string) {
        if (sort === newSort) {
            direction = direction === 'asc' ? 'desc' : 'asc';
        } else {
            sort = newSort;
            direction = 'desc';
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
                  hour: '2-digit',
                  minute: '2-digit',
              });
    }

    function formatStatus(status: string): string {
        return status.replace('_', ' ').replace(/\b\w/g, (l) => l.toUpperCase());
    }

    $effect(() => {
        void search;
        void severity;
        void status;
        void category;
        void sort;
        void direction;

        if (isFirstRun) {
            isFirstRun = false;
            return;
        }

        applyFilters();
    });
</script>

<AppHead title="Threat Findings" />

<div class="findings-shell">
    <div class="findings-header">
        <div>
            <h1 class="findings-title">Threat Findings</h1>
            <p class="findings-subtitle">
                Automated website threat findings generated from Link Scanner audits for analyst triage
            </p>
        </div>
        <Link href={scansIndex()}>
            <Button class="btn-create">
                <Globe class="size-4" />
                Scan Website
            </Button>
        </Link>
    </div>

    <div class="findings-filters">
        <div class="filter-group">
            <Label for="search">Search</Label>
            <Input
                id="search"
                type="text"
                placeholder="Search findings..."
                bind:value={search}
                class="filter-input"
            />
        </div>

        <div class="filter-group">
            <Label for="severity">Severity</Label>
            <Select bind:value={severity}>
                <SelectTrigger class="filter-select">
                    <span>{severityOptions.find((o) => o.value === severity)?.label || 'All Severities'}</span>
                </SelectTrigger>
                <SelectContent>
                    {#each severityOptions as option}
                        <SelectItem value={option.value}>{option.label}</SelectItem>
                    {/each}
                </SelectContent>
            </Select>
        </div>

        <div class="filter-group">
            <Label for="status">Status</Label>
            <Select bind:value={status}>
                <SelectTrigger class="filter-select">
                    <span>{statusOptions.find((o) => o.value === status)?.label || 'All Statuses'}</span>
                </SelectTrigger>
                <SelectContent>
                    {#each statusOptions as option}
                        <SelectItem value={option.value}>{option.label}</SelectItem>
                    {/each}
                </SelectContent>
            </Select>
        </div>

        <div class="filter-group">
            <Label for="category">Category</Label>
            <Select bind:value={category}>
                <SelectTrigger class="filter-select">
                    <span>
                        {categories.find((c) => String(c.id) === category)?.name || 'All Categories'}
                    </span>
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="">All Categories</SelectItem>
                    {#each categories as cat}
                        <SelectItem value={String(cat.id)}>{cat.name}</SelectItem>
                    {/each}
                </SelectContent>
            </Select>
        </div>

        <div class="filter-group">
            <Label for="sort">Sort By</Label>
            <Select bind:value={sort}>
                <SelectTrigger class="filter-select">
                    <span>{sortOptions.find((o) => o.value === sort)?.label || 'Default (Newest)'}</span>
                </SelectTrigger>
                <SelectContent>
                    {#each sortOptions as option}
                        <SelectItem value={option.value}>{option.label}</SelectItem>
                    {/each}
                </SelectContent>
            </Select>
        </div>
    </div>

    <div class="findings-stats">
        <div class="stat-item">
            <span class="stat-label">Total Findings</span>
            <span class="stat-value">{findings.total}</span>
        </div>
        <div class="stat-item">
            <span class="stat-label">Showing</span>
            <span class="stat-value">
                {findings.from ?? 0}–{findings.to ?? 0}
            </span>
        </div>
    </div>

    {#if findings.data.length > 0}
        <div class="findings-table-wrapper">
            <table class="findings-table">
                <thead>
                    <tr>
                        <th>
                            <button
                                class="th-sort"
                                class:active={sort === 'finding_number'}
                                onclick={() => handleSortChange('finding_number')}
                            >
                                Finding #
                                {#if sort === 'finding_number'}
                                    <span class="sort-icon">{direction === 'asc' ? '↑' : '↓'}</span>
                                {/if}
                            </button>
                        </th>
                        <th>Title</th>
                        <th>Category</th>
                        <th>
                            <button
                                class="th-sort"
                                class:active={sort === 'severity'}
                                onclick={() => handleSortChange('severity')}
                            >
                                Severity
                                {#if sort === 'severity'}
                                    <span class="sort-icon">{direction === 'asc' ? '↑' : '↓'}</span>
                                {/if}
                            </button>
                        </th>
                        <th>Status</th>
                        <th>
                            <button
                                class="th-sort"
                                class:active={sort === 'detected_at'}
                                onclick={() => handleSortChange('detected_at')}
                            >
                                Detected
                                {#if sort === 'detected_at'}
                                    <span class="sort-icon">{direction === 'asc' ? '↑' : '↓'}</span>
                                {/if}
                            </button>
                        </th>
                        <th>Creator</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    {#each findings.data as finding}
                        <tr class="finding-row">
                            <td class="finding-number">{finding.finding_number}</td>
                            <td class="finding-title">{finding.title}</td>
                            <td class="finding-category">
                                {finding.category?.name || '—'}
                            </td>
                            <td>
                                <ThreatBadge variant={finding.severity} size="sm">
                                    {finding.severity}
                                </ThreatBadge>
                            </td>
                            <td class="finding-status">{formatStatus(finding.status)}</td>
                            <td class="finding-date">{formatDate(finding.detected_at)}</td>
                            <td class="finding-creator">{finding.creator?.name || 'System'}</td>
                            <td class="finding-actions">
                                <Link href={show(finding.id)}>
                                    <Button variant="ghost" size="sm">View</Button>
                                </Link>
                            </td>
                        </tr>
                    {/each}
                </tbody>
            </table>
        </div>

        {#if findings.last_page > 1}
            <div class="pagination">
                {#each findings.links as link}
                    {#if link.url}
                        <button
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
        <div class="findings-table-wrapper">
            <EmptyState
                title="No threat findings detected"
                description={search || severity || status || category
                    ? 'Try adjusting your filters or search criteria.'
                    : 'Run a website scan in the Link Scanner to automatically detect and generate threat findings.'}
            >
                {#snippet icon()}
                    <Shield class="size-5 text-[#38BDF8]" />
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
    .findings-shell {
        width: 100%;
        max-width: 1380px;
        margin: 0 auto;
        padding: 1.5rem 1.5rem 3rem;
    }

    .findings-header {
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        gap: 1rem;
        flex-wrap: wrap;
        padding-bottom: 1.25rem;
        border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        margin-bottom: 1.25rem;
    }

    .findings-title {
        font-size: 1.5rem;
        font-weight: 700;
        letter-spacing: -0.02em;
        line-height: 1.25;
        color: #f4f6fb;
        margin-bottom: 0.25rem;
    }

    .findings-subtitle {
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

    :global(.btn-create:hover) {
        transform: translateY(-2px);
        box-shadow: 0 16px 38px -8px rgba(56, 189, 248, 0.7);
    }

    :global(.btn-create .icon) {
        width: 18px;
        height: 18px;
    }

    .findings-filters {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        gap: 16px;
        padding: 1rem;
        background: #0e131f;
        border: 1px solid rgba(255, 255, 255, 0.08);
        border-radius: 12px;
        margin-bottom: 20px;
    }

    .filter-group {
        display: flex;
        flex-direction: column;
        gap: 6px;
    }

    :global(.filter-input),
    :global(.filter-select) {
        background: #090d16;
        border: 1px solid rgba(255, 255, 255, 0.14);
        color: #f4f6fb;
    }

    .findings-stats {
        display: flex;
        gap: 24px;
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

    .findings-table-wrapper {
        overflow-x: auto;
        background: #0e131f;
        border: 1px solid rgba(255, 255, 255, 0.08);
        border-radius: 12px;
    }

    .findings-table {
        width: 100%;
        border-collapse: collapse;
    }

    .findings-table thead {
        background: #090d16;
        border-bottom: 1px solid rgba(255, 255, 255, 0.08);
    }

    .findings-table th {
        padding: 14px 16px;
        text-align: left;
        font-size: 12px;
        font-weight: 600;
        color: #98a2b3;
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

    .th-sort:hover {
        color: #38bdf8;
    }

    .th-sort.active {
        color: #38bdf8;
    }

    .sort-icon {
        font-size: 14px;
    }

    .findings-table tbody tr {
        border-bottom: 1px solid rgba(255, 255, 255, 0.06);
        transition: background 0.2s;
    }

    .findings-table tbody tr:hover {
        background: rgba(56, 189, 248, 0.05);
    }

    .findings-table td {
        padding: 14px 16px;
        font-size: 14px;
        color: #f4f6fb;
    }

    .finding-number {
        font-weight: 600;
        color: #38bdf8;
        font-family: 'JetBrains Mono', monospace;
    }

    .finding-title {
        max-width: 300px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .finding-category {
        color: #98a2b3;
        text-transform: capitalize;
    }

    .finding-status {
        color: #98a2b3;
    }

    .finding-date {
        color: #98a2b3;
        font-size: 13px;
    }

    .finding-creator {
        color: #98a2b3;
    }

    .finding-actions {
        text-align: right;
    }

    .pagination {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        margin-top: 20px;
    }

    .page-link {
        padding: 8px 12px;
        background: #0e131f;
        border: 1px solid rgba(255, 255, 255, 0.08);
        border-radius: 8px;
        color: #98a2b3;
        font-size: 13px;
        cursor: pointer;
        transition: all 0.2s;
    }

    .page-link:hover:not(.disabled) {
        background: rgba(56, 189, 248, 0.1);
        border-color: rgba(56, 189, 248, 0.3);
        color: #38bdf8;
    }

    .page-link.active {
        background: #38bdf8;
        border-color: transparent;
        color: #031525;
        font-weight: 600;
    }

    .page-link.disabled {
        opacity: 0.4;
        cursor: not-allowed;
    }

    .empty-state {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        padding: 80px 20px;
        background: #0e131f;
        border: 1px solid rgba(255, 255, 255, 0.08);
        border-radius: 12px;
    }

    .empty-icon {
        width: 64px;
        height: 64px;
        color: #98a2b3;
        margin-bottom: 20px;
    }

    .empty-title {
        font-size: 20px;
        font-weight: 700;
        color: #f4f6fb;
        margin-bottom: 8px;
    }

    .empty-text {
        font-size: 14px;
        color: #98a2b3;
        text-align: center;
        max-width: 400px;
    }

    @media (max-width: 768px) {
        .findings-header {
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        gap: 1rem;
        flex-wrap: wrap;
        padding-bottom: 1.25rem;
        border-bottom: 1px solid rgba(255, 255, 255, 0.08);
    }

        .findings-filters {
            grid-template-columns: 1fr;
        }

        .findings-table-wrapper {
            overflow-x: scroll;
        }

        .findings-table {
            min-width: 900px;
        }
    }
</style>
