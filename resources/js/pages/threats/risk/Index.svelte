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
    import FilterBar from "@/components/threatradar/FilterBar.svelte";
    import PageHeader from "@/components/threatradar/PageHeader.svelte";
    import PaginationBar from "@/components/threatradar/PaginationBar.svelte";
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

<div class="tr-page">
    <PageHeader
        title="Risk Assessments"
        description="Automated baseline scores via R = (0.40L + 0.40I + 0.20A) × 20 with historical analyst reassessment"
    >
        {#snippet actions()}
            {#if can(userPermissions, "risk.assess")}
                <Link href={create()}>
                    <Button variant="secondary" size="sm">Reassess Finding Risk</Button>
                </Link>
            {/if}
        {/snippet}
    </PageHeader>

    <!-- Risk Distribution Summary -->
    <div class="tr-panel grid grid-cols-2 sm:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-border overflow-clip">
        <div class="p-4 space-y-0.5">
            <div class="flex items-center gap-1.5 text-xs font-medium text-muted-foreground">
                <span class="size-1.5 rounded-full bg-[var(--tr-signal-critical)]" aria-hidden="true"></span>
                <span>Critical (80–100)</span>
            </div>
            <div class="tr-kpi-value text-2xl text-[var(--tr-signal-critical)]">{distribution.critical}</div>
        </div>
        <div class="p-4 space-y-0.5">
            <div class="flex items-center gap-1.5 text-xs font-medium text-muted-foreground">
                <span class="size-1.5 rounded-full bg-[var(--tr-signal-high)]" aria-hidden="true"></span>
                <span>High (60–79.99)</span>
            </div>
            <div class="tr-kpi-value text-2xl text-[var(--tr-signal-high)]">{distribution.high}</div>
        </div>
        <div class="p-4 space-y-0.5">
            <div class="flex items-center gap-1.5 text-xs font-medium text-muted-foreground">
                <span class="size-1.5 rounded-full bg-[var(--tr-signal-medium)]" aria-hidden="true"></span>
                <span>Medium (40–59.99)</span>
            </div>
            <div class="tr-kpi-value text-2xl text-[var(--tr-signal-medium)]">{distribution.medium}</div>
        </div>
        <div class="p-4 space-y-0.5">
            <div class="flex items-center gap-1.5 text-xs font-medium text-muted-foreground">
                <span class="size-1.5 rounded-full bg-[var(--tr-signal-low)]" aria-hidden="true"></span>
                <span>Low (20–39.99)</span>
            </div>
            <div class="tr-kpi-value text-2xl text-[var(--tr-signal-low)]">{distribution.low}</div>
        </div>
    </div>

    <!-- Filters -->
    <FilterBar>
        <div class="grid grid-cols-1 gap-4 md:grid-cols-12 items-end">
            <div class="md:col-span-6 space-y-1.5">
                <Label for="search" class="text-xs font-medium text-muted-foreground">Search</Label>
                <Input
                    id="search"
                    type="text"
                    placeholder="Finding #, title, or asset..."
                    bind:value={search}
                />
            </div>

            <div class="md:col-span-4 space-y-1.5">
                <Label for="level" class="text-xs font-medium text-muted-foreground">Risk Level</Label>
                <Select bind:value={level}>
                    <SelectTrigger class="w-full">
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
                <div class="md:col-span-2">
                    <Button
                        variant="outline"
                        onclick={clearFilters}
                        class="w-full"
                    >
                        Reset Filters
                    </Button>
                </div>
            {/if}
        </div>
    </FilterBar>

    <div class="tr-panel overflow-clip">
        {#if assessments.data.length > 0}
            <ResponsiveTable label="Risk Assessments">
                <table>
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
                                    <Link
                                        href={show(a.id)}
                                        class="font-mono text-xs font-semibold text-primary hover:underline"
                                    >
                                        {a.finding_number}
                                    </Link>
                                    <div class="max-w-[260px] truncate text-sm font-medium text-foreground">
                                        {a.finding_title}
                                    </div>
                                </td>
                                <td class="text-xs text-muted-foreground" data-label="Asset Scope">
                                    {a.asset_name ?? "Finding-Level"}
                                </td>
                                <td
                                    class="font-mono text-xs text-muted-foreground tr-tabular"
                                    data-label="Factors (L / I / A)"
                                >
                                    {a.likelihood} / {a.impact} / {a.asset_criticality}
                                </td>
                                <td
                                    class="font-mono text-xs font-semibold text-foreground tr-tabular"
                                    data-label="Score"
                                >
                                    {Number(a.risk_score).toFixed(2)}
                                </td>
                                <td data-label="Risk Level">
                                    <ThreatBadge
                                        variant={a.risk_level}
                                        size="sm"
                                    >
                                        {a.risk_level}
                                    </ThreatBadge>
                                </td>
                                <td class="text-xs text-muted-foreground" data-label="Assessor">
                                    {a.assessor_name ?? "Automated"}
                                </td>
                                <td class="text-xs text-muted-foreground tr-tabular" data-label="Assessed At">
                                    {formatDate(a.assessed_at)}
                                </td>
                                <td class="text-right" data-label="Actions">
                                    <Link href={show(a.id)}>
                                        <Button
                                            variant="ghost"
                                            size="sm"
                                            class="text-primary hover:text-primary"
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

            <PaginationBar
                from={assessments.from}
                to={assessments.to}
                total={assessments.total}
                lastPage={assessments.last_page}
                links={assessments.links}
                itemLabel="assessments"
            />
        {:else}
            <EmptyState
                title="No risk assessments recorded"
                description={search || level
                    ? "Try adjusting your search or risk-level filter."
                    : "Run a website scan to automatically calculate empirical risk scores for detected threat findings."}
            >
                {#snippet icon()}
                    <Gauge class="size-5 text-primary" />
                {/snippet}
                {#snippet action()}
                    <Link href={scansIndex()}>
                        <Button size="sm">Scan Website</Button>
                    </Link>
                {/snippet}
            </EmptyState>
        {/if}
    </div>
</div>
