<script module lang="ts">
    import { index } from '@/routes/operations/assets';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Operations',
                href: index(),
            },
            {
                title: 'Assets',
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
    import { create, show, types } from '@/routes/operations/assets';

    interface AssetType {
        id: number;
        name: string;
    }

    interface AssetItem {
        id: number;
        asset_tag: string | null;
        name: string;
        hostname: string | null;
        ip_address: string | null;
        operating_system: string | null;
        location: string | null;
        criticality: 'critical' | 'high' | 'medium' | 'low';
        status: string;
        asset_type_name: string | null;
        owner_name: string | null;
        findings_count: number;
    }

    interface PaginationLink {
        url: string | null;
        label: string;
        active: boolean;
    }

    interface Pagination {
        current_page: number;
        data: AssetItem[];
        from: number | null;
        last_page: number;
        links: PaginationLink[];
        to: number | null;
        total: number;
    }

    let {
        assets,
        assetTypes = [],
        filters = {},
    }: {
        assets: Pagination;
        assetTypes: AssetType[];
        filters: { search?: string | null; type?: string | null; criticality?: string | null; status?: string | null };
    } = $props();

    let search = $state(filters.search ?? '');
    let type = $state(filters.type ?? '');
    let criticality = $state(filters.criticality ?? '');
    let status = $state(filters.status ?? '');

    const criticalityOptions = [
        { value: '', label: 'All Criticalities' },
        { value: 'critical', label: 'Critical' },
        { value: 'high', label: 'High' },
        { value: 'medium', label: 'Medium' },
        { value: 'low', label: 'Low' },
    ];

    const statusOptions = [
        { value: '', label: 'All Statuses' },
        { value: 'active', label: 'Active' },
        { value: 'inactive', label: 'Inactive' },
        { value: 'decommissioned', label: 'Decommissioned' },
    ];

    let isFirstRun = true;

    const applyFilters = debounce(() => {
        if (isFirstRun) {
            isFirstRun = false;
            return;
        }
        const params: Record<string, string> = {};
        if (search) params.search = search;
        if (type) params.type = type;
        if (criticality) params.criticality = criticality;
        if (status) params.status = status;

        router.get(index.url(), params, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    }, 280);

    function clearFilters() {
        search = '';
        type = '';
        criticality = '';
        status = '';
        router.get(index.url(), {}, { preserveState: true, replace: true });
    }

    function formatStatus(val: string): string {
        return val.replace(/_/g, ' ').replace(/\b\w/g, (l) => l.toUpperCase());
    }

    $effect(() => {
        void search;
        void type;
        void criticality;
        void status;
        applyFilters();
    });
</script>

<AppHead title="Assets" />

<div class="assets-shell">
    <div class="assets-header">
        <div>
            <h1 class="assets-title">Managed Assets</h1>
            <p class="assets-subtitle">
                Organizational servers, applications, and endpoints with criticality ratings and finding telemetry
            </p>
        </div>
        <div class="header-actions">
            <Link href={types()}>
                <Button variant="outline" class="btn-types">Asset Types ({assetTypes.length})</Button>
            </Link>
            <Link href={create()}>
                <Button class="btn-create">
                    <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M12 5v14M5 12h14" />
                    </svg>
                    Register Asset
                </Button>
            </Link>
        </div>
    </div>

    <div class="assets-filters">
        <div class="filter-group">
            <Label for="search">Search</Label>
            <Input
                id="search"
                type="text"
                placeholder="Tag, name, hostname, IP..."
                bind:value={search}
                class="filter-input"
            />
        </div>

        <div class="filter-group">
            <Label>Asset Type</Label>
            <Select bind:value={type}>
                <SelectTrigger class="filter-select">
                    <span>{assetTypes.find((t) => String(t.id) === type)?.name || 'All Types'}</span>
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="">All Types</SelectItem>
                    {#each assetTypes as t (t.id)}
                        <SelectItem value={String(t.id)}>{t.name}</SelectItem>
                    {/each}
                </SelectContent>
            </Select>
        </div>

        <div class="filter-group">
            <Label>Criticality</Label>
            <Select bind:value={criticality}>
                <SelectTrigger class="filter-select">
                    <span>{criticalityOptions.find((o) => o.value === criticality)?.label || 'All Criticalities'}</span>
                </SelectTrigger>
                <SelectContent>
                    {#each criticalityOptions as opt (opt.value)}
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

        {#if search || type || criticality || status}
            <div class="filter-actions">
                <Button variant="outline" onclick={clearFilters} class="btn-reset">
                    Reset Filters
                </Button>
            </div>
        {/if}
    </div>

    <div class="assets-stats">
        <div class="stat-item">
            <span class="stat-label">Total Assets</span>
            <span class="stat-value">{assets.total}</span>
        </div>
        <div class="stat-item">
            <span class="stat-label">Asset Types</span>
            <span class="stat-value">{assetTypes.length}</span>
        </div>
        <div class="stat-item">
            <span class="stat-label">Showing</span>
            <span class="stat-value">
                {#if assets.from && assets.to}
                    {assets.from}–{assets.to}
                {:else}
                    0
                {/if}
            </span>
        </div>
    </div>

    {#if assets.data.length > 0}
        <div class="assets-table-wrapper">
            <table class="assets-table">
                <thead>
                    <tr>
                        <th>Tag</th>
                        <th>Asset Name</th>
                        <th>Type</th>
                        <th>Hostname / IP</th>
                        <th>Criticality</th>
                        <th>Status</th>
                        <th>Findings</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    {#each assets.data as a (a.id)}
                        <tr>
                            <td class="asset-tag">{a.asset_tag || `AST-${a.id}`}</td>
                            <td>
                                <div class="asset-name">{a.name}</div>
                                <div class="asset-sub">{a.operating_system ?? '—'}</div>
                            </td>
                            <td class="muted-cell">{a.asset_type_name ?? '—'}</td>
                            <td>
                                <div class="mono-cell">{a.ip_address ?? '—'}</div>
                                <div class="asset-sub">{a.hostname ?? ''}</div>
                            </td>
                            <td>
                                <ThreatBadge variant={a.criticality} size="sm">{a.criticality}</ThreatBadge>
                            </td>
                            <td>
                                <ThreatBadge variant={a.status === 'active' ? 'active' : 'default'} size="sm">
                                    {formatStatus(a.status)}
                                </ThreatBadge>
                            </td>
                            <td class="muted-cell">{a.findings_count} finding(s)</td>
                            <td class="text-right">
                                <Link href={show(a.id)}>
                                    <Button variant="ghost" size="sm" class="btn-view">Inspect</Button>
                                </Link>
                            </td>
                        </tr>
                    {/each}
                </tbody>
            </table>
        </div>

        {#if assets.last_page > 1}
            <div class="pagination">
                {#each assets.links as link, idx (idx)}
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
            <h3 class="empty-title">No managed assets found</h3>
            <p class="empty-text">
                {#if search || type || criticality || status}
                    Try adjusting your search or filter criteria.
                {:else}
                    Register your first organizational asset to track criticality and threat findings.
                {/if}
            </p>
            <Link href={create()}>
                <Button class="btn-create mt-4">Register Asset</Button>
            </Link>
        </div>
    {/if}
</div>

<style>
    .assets-shell {
        max-width: 1280px;
        margin: 0 auto;
        padding: 24px;
    }

    .assets-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 24px;
        gap: 16px;
        flex-wrap: wrap;
    }

    .assets-title {
        font-size: 28px;
        font-weight: 800;
        color: #f3f6ff;
        line-height: 1.2;
        margin-bottom: 4px;
    }

    .assets-subtitle {
        font-size: 14px;
        color: #9aa6c4;
    }

    .header-actions {
        display: flex;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
    }

    :global(.btn-types) {
        border-color: rgba(150, 175, 230, 0.22);
        color: #f3f6ff;
        background: rgba(255, 255, 255, 0.04);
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

    .assets-filters {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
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

    .assets-stats {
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

    .assets-table-wrapper {
        overflow-x: auto;
        background: rgba(12, 18, 38, 0.55);
        border: 1px solid rgba(150, 175, 230, 0.12);
        border-radius: 16px;
        backdrop-filter: blur(14px);
    }

    .assets-table {
        width: 100%;
        border-collapse: collapse;
    }

    .assets-table thead {
        background: rgba(6, 10, 24, 0.6);
        border-bottom: 1px solid rgba(150, 175, 230, 0.12);
    }

    .assets-table th {
        padding: 14px 16px;
        text-align: left;
        font-size: 12px;
        font-weight: 600;
        color: #9aa6c4;
        text-transform: uppercase;
        letter-spacing: 0.05em;
    }

    .assets-table tbody tr {
        border-bottom: 1px solid rgba(150, 175, 230, 0.08);
        transition: background 0.2s;
    }

    .assets-table tbody tr:hover {
        background: rgba(93, 240, 168, 0.05);
    }

    .assets-table td {
        padding: 14px 16px;
        font-size: 14px;
        color: #f3f6ff;
    }

    .asset-tag {
        font-weight: 600;
        color: #5df0a8;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    }

    .asset-name {
        font-weight: 600;
    }

    .asset-sub {
        font-size: 12px;
        color: #6b7796;
        margin-top: 2px;
    }

    .mono-cell {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 13px;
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
</style>
