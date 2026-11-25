<script module lang="ts">
    import { index } from "@/routes/integrations";

    export const layout = {
        breadcrumbs: [
            {
                title: "Integrations",
                href: index(),
            },
            {
                title: "Connectors",
                href: index(),
            },
        ],
    };
</script>

<script lang="ts">
    import { Link, page, router } from "@inertiajs/svelte";
    import { Cpu } from "@lucide/svelte";
    import AppHead from "@/components/AppHead.svelte";
    import EmptyState from "@/components/threatradar/EmptyState.svelte";
    import ResponsiveTable from "@/components/threatradar/ResponsiveTable.svelte";
    import ThreatBadge from "@/components/threatradar/ThreatBadge.svelte";
    import { Button } from "@/components/ui/button";
    import { Input } from "@/components/ui/input";
    import { Label } from "@/components/ui/label";
    import {
        Select,
        SelectContent,
        SelectItem,
        SelectTrigger,
    } from "@/components/ui/select";
    import { can } from "@/lib/permissions";
    import { debounce } from "@/lib/utils";
    import { create, edit, show } from "@/routes/integrations";

    const userPermissions = $derived(page.props.auth?.permissions ?? []);

    interface IntegrationItem {
        id: number;
        name: string;
        provider: string;
        status: string;
        last_connected_at: string | null;
        created_at: string;
        sources_count: number;
    }

    interface PaginationLink {
        url: string | null;
        label: string;
        active: boolean;
    }

    interface Pagination {
        current_page: number;
        data: IntegrationItem[];
        from: number | null;
        last_page: number;
        links: PaginationLink[];
        to: number | null;
        total: number;
    }

    let {
        integrations,
        filters = {},
    }: {
        integrations: Pagination;
        filters: {
            search?: string | null;
            provider?: string | null;
            status?: string | null;
        };
    } = $props();

    let search = $state(filters.search ?? "");
    let provider = $state(filters.provider ?? "");
    let status = $state(filters.status ?? "");

    const providerOptions = [
        { value: "", label: "All Providers" },
        { value: "virustotal", label: "VirusTotal" },
    ];

    const statusOptions = [
        { value: "", label: "All Statuses" },
        { value: "active", label: "Active" },
        { value: "inactive", label: "Inactive" },
        { value: "error", label: "Error" },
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
                provider: provider || undefined,
                status: status || undefined,
            },
            { preserveState: true, replace: true },
        );
    }, 300);

    $effect(() => {
        search;
        provider;
        status;
        applyFilters();
    });

    function clearFilters() {
        search = "";
        provider = "";
        status = "";
    }

    function formatDate(iso: string | null): string {
        if (!iso) {
            return "Never";
        }
        return new Date(iso).toLocaleString();
    }

    function formatProvider(val: string): string {
        const found = providerOptions.find((o) => o.value === val);
        return found ? found.label : val;
    }

    function getStatusVariant(val: string): "active" | "critical" | "default" {
        if (val === "active") return "active";
        if (val === "error") return "critical";
        return "default";
    }
</script>

<AppHead title="Integrations" />

<div class="page-shell">
    <div class="page-header">
        <div>
            <h1 class="page-title">Integrations</h1>
            <p class="page-subtitle">
                Manage external Threat Intelligence API connectors and webhook
                endpoints
            </p>
        </div>
        {#if can(userPermissions, "integrations.manage")}
            <Link href={create()}>
                <Button class="btn-primary">Add Integration</Button>
            </Link>
        {/if}
    </div>

    <div class="filter-panel">
        <div class="filter-grid">
            <div class="filter-field filter-search">
                <Label for="search">Search</Label>
                <Input
                    id="search"
                    type="text"
                    placeholder="Search connector name or provider..."
                    bind:value={search}
                    class="glass-input"
                />
            </div>

            <div class="filter-field">
                <Label>Provider</Label>
                <Select type="single" bind:value={provider}>
                    <SelectTrigger class="glass-select">
                        {providerOptions.find((o) => o.value === provider)
                            ?.label ?? "All Providers"}
                    </SelectTrigger>
                    <SelectContent>
                        {#each providerOptions as opt (opt.value)}
                            <SelectItem value={opt.value}
                                >{opt.label}</SelectItem
                            >
                        {/each}
                    </SelectContent>
                </Select>
            </div>

            <div class="filter-field">
                <Label>Status</Label>
                <Select type="single" bind:value={status}>
                    <SelectTrigger class="glass-select">
                        {statusOptions.find((o) => o.value === status)?.label ??
                            "All Statuses"}
                    </SelectTrigger>
                    <SelectContent>
                        {#each statusOptions as opt (opt.value)}
                            <SelectItem value={opt.value}
                                >{opt.label}</SelectItem
                            >
                        {/each}
                    </SelectContent>
                </Select>
            </div>

            <div class="filter-actions">
                <Button
                    variant="outline"
                    onclick={clearFilters}
                    class="btn-clear">Reset</Button
                >
            </div>
        </div>
    </div>

    <div class="table-panel">
        {#if integrations.data.length === 0}
            <EmptyState
                title="No Integrations Found"
                description="No external connectors match your current filters, or none have been configured yet."
            >
                {#snippet icon()}
                    <Cpu class="h-7 w-7 text-[#38BDF8]" />
                {/snippet}
                {#snippet action()}
                    <Link href={create()}>
                        <Button class="btn-primary">Add Integration</Button>
                    </Link>
                {/snippet}
            </EmptyState>
        {:else}
            <ResponsiveTable label="Integration Connectors">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Connector</th>
                            <th>Provider</th>
                            <th>Status</th>
                            <th>Sources</th>
                            <th>Last Connected</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        {#each integrations.data as item (item.id)}
                            <tr>
                                <td data-label="Connector">
                                    <Link
                                        href={show({ integration: item.id })}
                                        class="row-link"
                                    >
                                        {item.name}
                                    </Link>
                                </td>
                                <td data-label="Provider">
                                    <span class="provider-pill"
                                        >{formatProvider(item.provider)}</span
                                    >
                                </td>
                                <td data-label="Status">
                                    <ThreatBadge
                                        variant={getStatusVariant(item.status)}
                                        >{item.status}</ThreatBadge
                                    >
                                </td>
                                <td
                                    class="num-cell tr-tabular"
                                    data-label="Sources"
                                    >{item.sources_count}</td
                                >
                                <td
                                    class="date-cell"
                                    data-label="Last Connected"
                                    >{formatDate(item.last_connected_at)}</td
                                >
                                <td class="actions-cell" data-label="Actions">
                                    <Link
                                        href={show({ integration: item.id })}
                                        class="action-link">View</Link
                                    >
                                    <Link
                                        href={edit({ integration: item.id })}
                                        class="action-link">Edit</Link
                                    >
                                </td>
                            </tr>
                        {/each}
                    </tbody>
                </table>
            </ResponsiveTable>

            {#if integrations.last_page > 1}
                <div class="pagination-bar">
                    <span class="pagination-info">
                        Showing {integrations.from ?? 0} to {integrations.to ??
                            0} of {integrations.total} connectors
                    </span>
                    <div class="pagination-links">
                        {#each integrations.links as link, i (i)}
                            <button
                                type="button"
                                class="page-btn"
                                class:active={link.active}
                                disabled={!link.url}
                                onclick={() =>
                                    link.url &&
                                    router.get(
                                        link.url,
                                        {},
                                        { preserveState: true },
                                    )}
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

    :global(.btn-primary:hover) {
        background: #5cc9fa !important;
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

    :global(.row-link:hover) {
        color: #38bdf8;
    }

    .provider-pill {
        display: inline-block;
        padding: 0.2rem 0.6rem;
        border-radius: 999px;
        font-size: 0.75rem;
        font-weight: 500;
        background: rgba(255, 255, 255, 0.08);
        color: #f4f6fb;
        border: 1px solid rgba(154, 166, 196, 0.2);
    }

    .num-cell {
        font-variant-numeric: tabular-nums;
        color: #98a2b3;
    }

    .date-cell {
        color: #98a2b3;
        font-size: 0.8125rem;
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
