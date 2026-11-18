<script module lang="ts">
    import { index as integrationsIndex } from '@/routes/integrations';
    import { index } from '@/routes/integrations/wazuh';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Integrations',
                href: integrationsIndex(),
            },
            {
                title: 'Wazuh Agents',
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
    import { show } from '@/routes/integrations/wazuh';
    import { show as showAsset } from '@/routes/operations/assets';

    interface AgentItem {
        id: number;
        external_agent_id: string;
        name: string;
        status: string;
        last_keep_alive: string | null;
        integration_name: string;
        asset_id: number | null;
        asset_name: string | null;
        asset_tag: string | null;
    }

    interface IntegrationOption {
        id: number;
        name: string;
    }

    interface PaginationLink {
        url: string | null;
        label: string;
        active: boolean;
    }

    interface Pagination {
        current_page: number;
        data: AgentItem[];
        from: number | null;
        last_page: number;
        links: PaginationLink[];
        to: number | null;
        total: number;
    }

    let {
        agents,
        integrations = [],
        filters = {},
    }: {
        agents: Pagination;
        integrations: IntegrationOption[];
        filters: { search?: string | null; status?: string | null; integration?: string | null };
    } = $props();

    let search = $state(filters.search ?? '');
    let status = $state(filters.status ?? '');
    let integration = $state(filters.integration ?? '');

    const statusOptions = [
        { value: '', label: 'All Statuses' },
        { value: 'active', label: 'Active' },
        { value: 'disconnected', label: 'Disconnected' },
        { value: 'pending', label: 'Pending' },
        { value: 'never_connected', label: 'Never Connected' },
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
                status: status || undefined,
                integration: integration || undefined,
            },
            { preserveState: true, replace: true }
        );
    }, 300);

    $effect(() => {
        search;
        status;
        integration;
        applyFilters();
    });

    function clearFilters() {
        search = '';
        status = '';
        integration = '';
    }

    function formatDate(iso: string | null): string {
        if (!iso) return 'Never';
        return new Date(iso).toLocaleString();
    }

    function getStatusVariant(val: string): 'active' | 'critical' | 'medium' | 'default' {
        if (val === 'active') return 'active';
        if (val === 'disconnected') return 'critical';
        if (val === 'pending') return 'medium';
        return 'default';
    }
</script>

<AppHead title="Wazuh Agents" />

<div class="page-shell">
    <div class="page-header">
        <div>
            <h1 class="page-title">Wazuh Agents</h1>
            <p class="page-subtitle">
                Monitor endpoint agent heartbeats, manager status, and asset mappings
            </p>
        </div>
    </div>

    <div class="filter-panel">
        <div class="filter-grid">
            <div class="filter-field">
                <Label for="search">Search</Label>
                <Input
                    id="search"
                    type="text"
                    placeholder="Search agent name, external ID, or asset..."
                    bind:value={search}
                    class="glass-input"
                />
            </div>

            <div class="filter-field">
                <Label>Status</Label>
                <Select type="single" bind:value={status}>
                    <SelectTrigger class="glass-select">
                        {statusOptions.find((o) => o.value === status)?.label ?? 'All Statuses'}
                    </SelectTrigger>
                    <SelectContent>
                        {#each statusOptions as opt (opt.value)}
                            <SelectItem value={opt.value}>{opt.label}</SelectItem>
                        {/each}
                    </SelectContent>
                </Select>
            </div>

            <div class="filter-field">
                <Label>Integration</Label>
                <Select type="single" bind:value={integration}>
                    <SelectTrigger class="glass-select">
                        {integrations.find((i) => String(i.id) === integration)?.name ?? 'All Integrations'}
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="">All Integrations</SelectItem>
                        {#each integrations as item (item.id)}
                            <SelectItem value={String(item.id)}>{item.name}</SelectItem>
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
        {#if agents.data.length === 0}
            <div class="empty-state">
                <div class="empty-icon">🛡️</div>
                <h2 class="empty-title">No Wazuh Agents Found</h2>
                <p class="empty-desc">
                    No registered Wazuh agents match your current filters, or none have been synced yet.
                </p>
            </div>
        {:else}
            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>External ID</th>
                            <th>Agent Name</th>
                            <th>Integration</th>
                            <th>Mapped Asset</th>
                            <th>Status</th>
                            <th>Last Keep-Alive</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        {#each agents.data as agent (agent.id)}
                            <tr>
                                <td class="mono-cell">{agent.external_agent_id}</td>
                                <td>
                                    <Link href={show({ agent: agent.id })} class="row-link">
                                        {agent.name}
                                    </Link>
                                </td>
                                <td class="muted-cell">{agent.integration_name}</td>
                                <td>
                                    {#if agent.asset_id && agent.asset_name}
                                        <Link href={showAsset({ asset: agent.asset_id })} class="asset-link">
                                            {agent.asset_name}
                                            {#if agent.asset_tag}
                                                <span class="asset-tag">({agent.asset_tag})</span>
                                            {/if}
                                        </Link>
                                    {:else}
                                        <span class="unmapped-pill">Unmapped</span>
                                    {/if}
                                </td>
                                <td>
                                    <ThreatBadge variant={getStatusVariant(agent.status)}>{agent.status}</ThreatBadge>
                                </td>
                                <td class="date-cell">{formatDate(agent.last_keep_alive)}</td>
                                <td class="actions-cell">
                                    <Link href={show({ agent: agent.id })} class="action-link">View</Link>
                                </td>
                            </tr>
                        {/each}
                    </tbody>
                </table>
            </div>

            {#if agents.last_page > 1}
                <div class="pagination-bar">
                    <span class="pagination-info">
                        Showing {agents.from ?? 0} to {agents.to ?? 0} of {agents.total} agents
                    </span>
                    <div class="pagination-links">
                        {#each agents.links as link, i (i)}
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
        grid-template-columns: 2fr 1fr 1fr auto;
        gap: 1rem;
        align-items: end;
    }

    @media (max-width: 900px) {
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

    .mono-cell {
        font-family: monospace;
        font-size: 0.8125rem;
        color: #9aa6c4;
    }

    .muted-cell {
        color: #9aa6c4;
    }

    :global(.row-link) {
        font-weight: 600;
        color: #f3f6ff;
        text-decoration: none;
    }

    :global(.row-link:hover),
    :global(.asset-link:hover) {
        color: #5df0a8;
    }

    :global(.asset-link) {
        color: #d6fbe9;
        text-decoration: none;
    }

    .asset-tag {
        color: #9aa6c4;
        font-size: 0.75rem;
    }

    .unmapped-pill {
        display: inline-block;
        padding: 0.15rem 0.55rem;
        border-radius: 999px;
        font-size: 0.75rem;
        background: rgba(154, 166, 196, 0.12);
        color: #9aa6c4;
        border: 1px solid rgba(154, 166, 196, 0.2);
    }

    .date-cell {
        color: #9aa6c4;
        font-size: 0.8125rem;
    }

    .actions-cell {
        text-align: right;
        white-space: nowrap;
    }

    :global(.action-link) {
        color: #5df0a8;
        font-size: 0.8125rem;
        font-weight: 500;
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
