<script module lang="ts">
    import { index } from "@/routes/operations/incidents";

    export const layout = {
        breadcrumbs: [
            {
                title: "Operations",
                href: index(),
            },
            {
                title: "Incidents",
                href: index(),
            },
        ],
    };
</script>

<script lang="ts">
    import { Link, page, router } from "@inertiajs/svelte";
    import Flame from "@lucide/svelte/icons/flame";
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
    import { canAny } from "@/lib/permissions";
    import { debounce } from "@/lib/utils";
    import { create, show } from "@/routes/operations/incidents";

    const userPermissions = $derived(page.props.auth?.permissions ?? []);

    interface IncidentItem {
        id: number;
        incident_number: string;
        title: string;
        severity: "critical" | "high" | "medium" | "low";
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
        statusCounts = {
            open: 0,
            investigating: 0,
            contained: 0,
            remediating: 0,
            resolved: 0,
            closed: 0,
        },
        filters = {},
    }: {
        incidents: Pagination;
        statusCounts: Record<string, number>;
        filters: {
            search?: string | null;
            status?: string | null;
            severity?: string | null;
        };
    } = $props();

    let search = $state(filters.search ?? "");
    let status = $state(filters.status ?? "");
    let severity = $state(filters.severity ?? "");

    const statusOptions = [
        { value: "", label: "All Statuses" },
        { value: "open", label: "Open" },
        { value: "investigating", label: "Investigating" },
        { value: "contained", label: "Contained" },
        { value: "remediating", label: "Remediating" },
        { value: "resolved", label: "Resolved" },
        { value: "closed", label: "Closed" },
    ];

    const severityOptions = [
        { value: "", label: "All Severities" },
        { value: "critical", label: "Critical" },
        { value: "high", label: "High" },
        { value: "medium", label: "Medium" },
        { value: "low", label: "Low" },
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
        search = "";
        status = "";
        severity = "";
        router.get(index.url(), {}, { preserveState: true, replace: true });
    }

    function formatStatus(val: string): string {
        return val.replace(/_/g, " ").replace(/\b\w/g, (l) => l.toUpperCase());
    }

    function formatDate(iso: string | null): string {
        if (!iso) return "—";
        const d = new Date(iso);
        return Number.isNaN(d.getTime())
            ? iso
            : d.toLocaleString(undefined, {
                  month: "short",
                  day: "numeric",
                  year: "numeric",
                  hour: "2-digit",
                  minute: "2-digit",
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
                Track active investigations, responder assignments, containment
                actions, and incident closure
            </p>
        </div>
        {#if canAny(userPermissions, ["incidents.manage", "threats.manage"])}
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
                    Declare Incident
                </Button>
            </Link>
        {/if}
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
                    <span
                        >{severityOptions.find((o) => o.value === severity)
                            ?.label || "All Severities"}</span
                    >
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
                    <span
                        >{statusOptions.find((o) => o.value === status)
                            ?.label || "All Statuses"}</span
                    >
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
                <Button
                    variant="outline"
                    onclick={clearFilters}
                    class="btn-reset"
                >
                    Reset Filters
                </Button>
            </div>
        {/if}
    </div>

    {#if incidents.data.length > 0}
        <div class="inc-table-wrapper">
            <ResponsiveTable label="Security Incidents">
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
                                <td class="inc-num" data-label="Incident #"
                                    >{inc.incident_number}</td
                                >
                                <td class="inc-name" data-label="Title"
                                    >{inc.title}</td
                                >
                                <td data-label="Severity">
                                    <ThreatBadge
                                        variant={inc.severity}
                                        size="sm">{inc.severity}</ThreatBadge
                                    >
                                </td>
                                <td data-label="Status">
                                    <ThreatBadge
                                        variant={inc.status === "resolved" ||
                                        inc.status === "closed"
                                            ? "active"
                                            : "system"}
                                        size="sm"
                                    >
                                        {formatStatus(inc.status)}
                                    </ThreatBadge>
                                </td>
                                <td
                                    class="muted-cell tr-tabular"
                                    data-label="Linked Findings"
                                    >{inc.findings_count} finding(s)</td
                                >
                                <td class="muted-cell" data-label="Creator"
                                    >{inc.creator_name ?? "System"}</td
                                >
                                <td class="muted-cell" data-label="Detected"
                                    >{formatDate(inc.detected_at)}</td
                                >
                                <td class="text-right" data-label="Actions">
                                    <Link href={show(inc.id)}>
                                        <Button
                                            variant="ghost"
                                            size="sm"
                                            class="btn-view">Inspect</Button
                                        >
                                    </Link>
                                </td>
                            </tr>
                        {/each}
                    </tbody>
                </table>
            </ResponsiveTable>
        </div>

        {#if incidents.last_page > 1}
            <div class="pagination">
                {#each incidents.links as link, idx (idx)}
                    {#if link.url}
                        <button
                            type="button"
                            class="page-link"
                            class:active={link.active}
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
                    {:else}
                        <span class="page-link disabled"
                            >{@html link.label}</span
                        >
                    {/if}
                {/each}
            </div>
        {/if}
    {:else}
        <div class="inc-table-wrapper">
            <EmptyState
                title="No security incidents found"
                description={search || status || severity
                    ? "Try adjusting your search or filter criteria."
                    : "Declare an incident when a threat finding requires coordinated response."}
            >
                {#snippet icon()}
                    <Flame class="size-6 text-[#38BDF8]" />
                {/snippet}
                {#snippet action()}
                    <Link href={create()}>
                        <Button class="btn-create">Declare Incident</Button>
                    </Link>
                {/snippet}
            </EmptyState>
        </div>
    {/if}
</div>

<style>
    .inc-shell {
        width: 100%;
        max-width: 1380px;
        margin: 0 auto;
        padding: 1.5rem 1.5rem 3rem;
    }

    .inc-header {
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        gap: 1rem;
        flex-wrap: wrap;
        padding-bottom: 1.25rem;
        border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        margin-bottom: 1.25rem;
    }

    .inc-title {
        font-size: 1.5rem;
        font-weight: 700;
        letter-spacing: -0.02em;
        line-height: 1.25;
        color: #f4f6fb;
        margin-bottom: 0.25rem;
    }

    .inc-subtitle {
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

    .status-strip {
        display: grid;
        grid-template-columns: repeat(6, 1fr);
        gap: 12px;
        margin-bottom: 20px;
    }

    .status-tile {
        padding: 14px 16px;
        border-radius: 12px;
        background: #0e131f;
        border: 1px solid rgba(255, 255, 255, 0.08);
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .st-label {
        font-size: 12.5px;
        color: #98a2b3;
    }

    .st-val {
        font-size: 18px;
        font-weight: 800;
        color: #38bdf8;
    }

    .inc-filters {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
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

    .inc-table-wrapper {
        overflow-x: auto;
        background: #0e131f;
        border: 1px solid rgba(255, 255, 255, 0.08);
        border-radius: 12px;
    }

    .inc-table {
        width: 100%;
        border-collapse: collapse;
    }

    .inc-table thead {
        background: #090d16;
        border-bottom: 1px solid rgba(255, 255, 255, 0.08);
    }

    .inc-table th {
        padding: 14px 16px;
        text-align: left;
        font-size: 12px;
        font-weight: 600;
        color: #98a2b3;
        text-transform: uppercase;
        letter-spacing: 0.05em;
    }

    .inc-table tbody tr {
        border-bottom: 1px solid rgba(255, 255, 255, 0.06);
        transition: background 0.2s;
    }

    .inc-table tbody tr:hover {
        background: rgba(56, 189, 248, 0.05);
    }

    .inc-table td {
        padding: 14px 16px;
        font-size: 14px;
        color: #f4f6fb;
    }

    .inc-num {
        font-weight: 600;
        color: #38bdf8;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas,
            monospace;
    }

    .inc-name {
        font-weight: 600;
        max-width: 280px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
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
