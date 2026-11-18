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
    import AppHead from '@/components/AppHead.svelte';
    import ThreatBadge from '@/components/threatradar/ThreatBadge.svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { Select, SelectContent, SelectItem, SelectTrigger } from '@/components/ui/select';
    import { create, show } from '@/routes/threats/findings';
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

    let search = $state(filters.search || '');
    let severity = $state(filters.severity || '');
    let status = $state(filters.status || '');
    let category = $state(filters.category || '');
    let sort = $state(filters.sort || '');
    let direction = $state(filters.direction || 'desc');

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

    const applyFilters = debounce(() => {
        router.get(
            index(),
            {
                search: search || undefined,
                severity: severity || undefined,
                status: status || undefined,
                category: category || undefined,
                sort: sort || undefined,
                direction: direction || undefined,
            },
            {
                preserveState: true,
                preserveScroll: true,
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
        applyFilters();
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
        applyFilters();
    });
</script>

<AppHead title="Threat Findings" />

<div class="findings-shell">
    <div class="findings-header">
        <div>
            <h1 class="findings-title">Threat Findings</h1>
            <p class="findings-subtitle">
                Manage and track security threats across your organization
            </p>
        </div>
        <Link href={create()}>
            <Button class="btn-create">
                <svg
                    class="icon"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                >
                    <path d="M12 5v14M5 12h14" />
                </svg>
                Create Finding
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
        <div class="empty-state">
            <svg
                class="empty-icon"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
            >
                <path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
                <line x1="12" y1="9" x2="12" y2="13" />
                <line x1="12" y1="17" x2="12.01" y2="17" />
            </svg>
            <h3 class="empty-title">No findings found</h3>
            <p class="empty-text">
                {#if search || severity || status || category}
                    Try adjusting your filters or search criteria
                {:else}
                    Get started by creating your first threat finding
                {/if}
            </p>
            <Link href={create()}>
                <Button class="mt-4">Create Finding</Button>
            </Link>
        </div>
    {/if}
</div>

<style>
    .findings-shell {
        max-width: 1280px;
        margin: 0 auto;
        padding: 24px;
    }

    .findings-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 32px;
        gap: 16px;
    }

    .findings-title {
        font-size: 28px;
        font-weight: 800;
        color: #f3f6ff;
        line-height: 1.2;
        margin-bottom: 4px;
    }

    .findings-subtitle {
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

    :global(.btn-create:hover) {
        transform: translateY(-2px);
        box-shadow: 0 16px 38px -8px rgba(93, 240, 168, 0.7);
    }

    :global(.btn-create .icon) {
        width: 18px;
        height: 18px;
    }

    .findings-filters {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        gap: 16px;
        padding: 20px;
        background: rgba(12, 18, 38, 0.55);
        border: 1px solid rgba(150, 175, 230, 0.12);
        border-radius: 16px;
        margin-bottom: 20px;
        backdrop-filter: blur(14px);
    }

    .filter-group {
        display: flex;
        flex-direction: column;
        gap: 6px;
    }

    :global(.filter-input),
    :global(.filter-select) {
        background: rgba(6, 10, 24, 0.6);
        border: 1px solid rgba(150, 175, 230, 0.15);
        color: #f3f6ff;
    }

    .findings-stats {
        display: flex;
        gap: 24px;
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

    .findings-table-wrapper {
        overflow-x: auto;
        background: rgba(12, 18, 38, 0.55);
        border: 1px solid rgba(150, 175, 230, 0.12);
        border-radius: 16px;
        backdrop-filter: blur(14px);
    }

    .findings-table {
        width: 100%;
        border-collapse: collapse;
    }

    .findings-table thead {
        background: rgba(6, 10, 24, 0.6);
        border-bottom: 1px solid rgba(150, 175, 230, 0.12);
    }

    .findings-table th {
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

    .th-sort:hover {
        color: #5df0a8;
    }

    .th-sort.active {
        color: #5df0a8;
    }

    .sort-icon {
        font-size: 14px;
    }

    .findings-table tbody tr {
        border-bottom: 1px solid rgba(150, 175, 230, 0.08);
        transition: background 0.2s;
    }

    .findings-table tbody tr:hover {
        background: rgba(93, 240, 168, 0.05);
    }

    .findings-table td {
        padding: 14px 16px;
        font-size: 14px;
        color: #f3f6ff;
    }

    .finding-number {
        font-weight: 600;
        color: #5df0a8;
        font-family: 'JetBrains Mono', monospace;
    }

    .finding-title {
        max-width: 300px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .finding-category {
        color: #9aa6c4;
        text-transform: capitalize;
    }

    .finding-status {
        color: #9aa6c4;
    }

    .finding-date {
        color: #9aa6c4;
        font-size: 13px;
    }

    .finding-creator {
        color: #9aa6c4;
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
        background: rgba(12, 18, 38, 0.55);
        border: 1px solid rgba(150, 175, 230, 0.12);
        border-radius: 8px;
        color: #9aa6c4;
        font-size: 13px;
        cursor: pointer;
        transition: all 0.2s;
    }

    .page-link:hover:not(.disabled) {
        background: rgba(93, 240, 168, 0.1);
        border-color: rgba(93, 240, 168, 0.3);
        color: #5df0a8;
    }

    .page-link.active {
        background: linear-gradient(180deg, #5df0a8, #2fd38a);
        border-color: transparent;
        color: #032018;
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
        background: rgba(12, 18, 38, 0.55);
        border: 1px solid rgba(150, 175, 230, 0.12);
        border-radius: 16px;
        backdrop-filter: blur(14px);
    }

    .empty-icon {
        width: 64px;
        height: 64px;
        color: #9aa6c4;
        margin-bottom: 20px;
    }

    .empty-title {
        font-size: 20px;
        font-weight: 700;
        color: #f3f6ff;
        margin-bottom: 8px;
    }

    .empty-text {
        font-size: 14px;
        color: #9aa6c4;
        text-align: center;
        max-width: 400px;
    }

    @media (max-width: 768px) {
        .findings-header {
            flex-direction: column;
            align-items: flex-start;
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
