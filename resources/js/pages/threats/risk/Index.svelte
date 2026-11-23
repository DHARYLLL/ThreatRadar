<script module lang="ts">
    import { index } from "@/routes/threats/risk";

    export const layout = {
        breadcrumbs: [
            {
                title: "Threat Management",
                href: index(),
            },
            {
                title: "Risk Assessments",
                href: index(),
            },
        ],
    };
</script>

<script lang="ts">
    import { Link, page, router } from "@inertiajs/svelte";
    import Gauge from "@lucide/svelte/icons/gauge";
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
    import { index as scansIndex } from "@/routes/scans";
    import { create, show } from "@/routes/threats/risk";

    const userPermissions = $derived(page.props.auth?.permissions ?? []);

    interface AssessmentItem {
        id: number;
        finding_id: number;
        finding_number: string;
        finding_title: string;
        asset_name: string | null;
        asset_tag: string | null;
        assessor_name: string | null;
        likelihood: number;
        impact: number;
        asset_criticality: number;
        risk_score: number;
        risk_level: "critical" | "high" | "medium" | "low";
        assessed_at: string;
    }

    interface PaginationLink {
        url: string | null;
        label: string;
        active: boolean;
    }

    interface Pagination {
        current_page: number;
        data: AssessmentItem[];
        from: number | null;
        last_page: number;
        links: PaginationLink[];
        to: number | null;
        total: number;
    }

    let {
        assessments,
        distribution = { critical: 0, high: 0, medium: 0, low: 0 },
        filters = {},
    }: {
        assessments: Pagination;
        distribution: {
            critical: number;
            high: number;
            medium: number;
            low: number;
        };
        filters: { search?: string | null; level?: string | null };
    } = $props();

    let search = $state(filters.search ?? "");
    let level = $state(filters.level ?? "");

    const levelOptions = [
        { value: "", label: "All Risk Levels" },
        { value: "critical", label: "Critical (80–100)" },
        { value: "high", label: "High (60–79.99)" },
        { value: "medium", label: "Medium (40–59.99)" },
        { value: "low", label: "Low (20–39.99)" },
    ];

    let isFirstRun = true;

    const applyFilters = debounce(() => {
        if (isFirstRun) {
            isFirstRun = false;
            return;
        }
        const params: Record<string, string> = {};
        if (search) params.search = search;
        if (level) params.level = level;

        router.get(index.url(), params, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    }, 280);

    function clearFilters() {
        search = "";
        level = "";
        router.get(index.url(), {}, { preserveState: true, replace: true });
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
        void level;
        applyFilters();
    });
</script>

<AppHead title="Risk Assessments" />

<div class="risk-shell">
    <div class="risk-header">
        <div>
            <h1 class="risk-title">Risk Assessments</h1>
            <p class="risk-subtitle">
                Automated baseline scores via R = (0.40L + 0.40I + 0.20A) × 20
                with historical analyst reassessment
            </p>
        </div>
        {#if can(userPermissions, "risk.assess")}
            <Link href={create()}>
                <Button variant="secondary">Reassess Finding Risk</Button>
            </Link>
        {/if}
    </div>

    <!-- Risk Distribution Summary -->
    <div class="dist-grid">
        <div class="dist-card crit">
            <span class="dist-label">Critical (80–100)</span>
            <span class="dist-val">{distribution.critical}</span>
        </div>
        <div class="dist-card high">
            <span class="dist-label">High (60–79.99)</span>
            <span class="dist-val">{distribution.high}</span>
        </div>
        <div class="dist-card med">
            <span class="dist-label">Medium (40–59.99)</span>
            <span class="dist-val">{distribution.medium}</span>
        </div>
        <div class="dist-card low">
            <span class="dist-label">Low (20–39.99)</span>
            <span class="dist-val">{distribution.low}</span>
        </div>
    </div>

    <!-- Filters -->
    <div class="risk-filters">
        <div class="filter-group">
            <Label for="search">Search</Label>
            <Input
                id="search"
                type="text"
                placeholder="Finding #, title, or asset..."
                bind:value={search}
                class="filter-input"
            />
        </div>

        <div class="filter-group">
            <Label for="level">Risk Level</Label>
            <Select bind:value={level}>
                <SelectTrigger class="filter-select">
                    <span>
                        {levelOptions.find((o) => o.value === level)?.label ||
                            "All Risk Levels"}
                    </span>
                </SelectTrigger>
                <SelectContent>
                    {#each levelOptions as opt (opt.value)}
                        <SelectItem value={opt.value}>{opt.label}</SelectItem>
                    {/each}
                </SelectContent>
            </Select>
        </div>

        {#if search || level}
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

    {#if assessments.data.length > 0}
        <div class="risk-table-wrapper">
            <ResponsiveTable label="Risk Assessments">
                <table class="risk-table">
                    <thead>
                        <tr>
                            <th>Finding</th>
                            <th>Asset Scope</th>
                            <th>Factors (L / I / A)</th>
                            <th>Score</th>
                            <th>Risk Level</th>
                            <th>Assessor</th>
                            <th>Assessed At</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        {#each assessments.data as a (a.id)}
                            <tr>
                                <td data-label="Finding">
                                    <div class="finding-num">
                                        {a.finding_number}
                                    </div>
                                    <div class="finding-title">
                                        {a.finding_title}
                                    </div>
                                </td>
                                <td class="muted-cell" data-label="Asset Scope">
                                    {a.asset_name ?? "Finding-Level"}
                                </td>
                                <td
                                    class="mono-cell tr-tabular"
                                    data-label="Factors (L / I / A)"
                                >
                                    {a.likelihood} / {a.impact} / {a.asset_criticality}
                                </td>
                                <td
                                    class="score-cell tr-tabular"
                                    data-label="Score"
                                    >{Number(a.risk_score).toFixed(2)}</td
                                >
                                <td data-label="Risk Level">
                                    <ThreatBadge
                                        variant={a.risk_level}
                                        size="sm"
                                    >
                                        {a.risk_level}
                                    </ThreatBadge>
                                </td>
                                <td class="muted-cell" data-label="Assessor"
                                    >{a.assessor_name ?? "Automated"}</td
                                >
                                <td class="muted-cell" data-label="Assessed At"
                                    >{formatDate(a.assessed_at)}</td
                                >
                                <td class="text-right" data-label="Actions">
                                    <Link href={show(a.id)}>
                                        <Button
                                            variant="ghost"
                                            size="sm"
                                            class="btn-view"
                                        >
                                            History
                                        </Button>
                                    </Link>
                                </td>
                            </tr>
                        {/each}
                    </tbody>
                </table>
            </ResponsiveTable>
        </div>

        {#if assessments.last_page > 1}
            <div class="pagination">
                {#each assessments.links as link, idx (idx)}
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
        <div class="risk-table-wrapper">
            <EmptyState
                title="No risk assessments recorded"
                description={search || level
                    ? "Try adjusting your search or risk-level filter."
                    : "Run a website scan to automatically calculate empirical risk scores for detected threat findings."}
            >
                {#snippet icon()}
                    <Gauge class="size-6 text-[#38BDF8]" />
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
    .risk-shell {
        width: 100%;
        max-width: 1380px;
        margin: 0 auto;
        padding: 1.5rem 1.5rem 3rem;
    }

    .risk-header {
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        gap: 1rem;
        flex-wrap: wrap;
        padding-bottom: 1.25rem;
        border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        margin-bottom: 1.25rem;
    }

    .risk-title {
        font-size: 1.5rem;
        font-weight: 700;
        letter-spacing: -0.02em;
        line-height: 1.25;
        color: #f4f6fb;
        margin-bottom: 0.25rem;
    }

    .risk-subtitle {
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

    .dist-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 14px;
        margin-bottom: 20px;
    }

    .dist-card {
        padding: 16px 18px;
        border-radius: 12px;
        background: #0e131f;
        border: 1px solid rgba(255, 255, 255, 0.08);
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .dist-card.crit {
        border-color: rgba(239, 68, 68, 0.25);
    }

    .dist-card.high {
        border-color: rgba(249, 115, 22, 0.25);
    }

    .dist-card.med {
        border-color: rgba(245, 158, 11, 0.25);
    }

    .dist-card.low {
        border-color: rgba(56, 189, 248, 0.25);
    }

    .dist-label {
        font-size: 12.5px;
        color: #98a2b3;
    }

    .dist-val {
        font-size: 22px;
        font-weight: 800;
        color: #f4f6fb;
    }

    .risk-filters {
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

    .risk-table-wrapper {
        overflow-x: auto;
        background: #0e131f;
        border: 1px solid rgba(255, 255, 255, 0.08);
        border-radius: 12px;
    }

    .risk-table {
        width: 100%;
        border-collapse: collapse;
    }

    .risk-table thead {
        background: #090d16;
        border-bottom: 1px solid rgba(255, 255, 255, 0.08);
    }

    .risk-table th {
        padding: 14px 16px;
        text-align: left;
        font-size: 12px;
        font-weight: 600;
        color: #98a2b3;
        text-transform: uppercase;
        letter-spacing: 0.05em;
    }

    .risk-table tbody tr {
        border-bottom: 1px solid rgba(255, 255, 255, 0.06);
        transition: background 0.2s;
    }

    .risk-table tbody tr:hover {
        background: rgba(56, 189, 248, 0.05);
    }

    .risk-table td {
        padding: 14px 16px;
        font-size: 14px;
        color: #f4f6fb;
    }

    .finding-num {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas,
            monospace;
        font-size: 12px;
        font-weight: 700;
        color: #38bdf8;
    }

    .finding-title {
        font-size: 13.5px;
        max-width: 260px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .mono-cell {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas,
            monospace;
        color: #98a2b3;
    }

    .score-cell {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas,
            monospace;
        font-weight: 800;
        color: #f4f6fb;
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

    @media (max-width: 900px) {
        .dist-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }
</style>
