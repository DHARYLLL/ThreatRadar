<script module lang="ts">
    import { index } from "@/routes/threats/findings";

    export const layout = {
        breadcrumbs: [
            {
                title: "Threat Operations",
                href: index(),
            },
            {
                title: "Threat Findings",
                href: index(),
            },
        ],
    };
</script>

<script lang="ts">
    import { Link, router } from "@inertiajs/svelte";
    import Globe from "@lucide/svelte/icons/globe";
    import Shield from "@lucide/svelte/icons/shield";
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
    import { debounce } from "@/lib/utils";
    import { index as scansIndex } from "@/routes/scans";
    import { show } from "@/routes/threats/findings";

    interface ThreatCategory {
        id: number;
        name: string;
        description: string | null;
    }

    interface Finding {
        id: number;
        finding_number: string;
        title: string;
        severity: "critical" | "high" | "medium" | "low";
        status: string;
        detected_at: string | null;
        created_at: string;
        latest_risk_score?: number | string | null;
        latest_risk_level?: "critical" | "high" | "medium" | "low" | null;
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
            risk_level?: string;
            sort?: string;
            direction?: string;
        };
    } = $props();

    const filterMap = !Array.isArray(filters) && filters ? filters : {};

    let search = $state(
        typeof filterMap.search === "string" ? filterMap.search : "",
    );
    let severity = $state(
        typeof filterMap.severity === "string" ? filterMap.severity : "",
    );
    let status = $state(
        typeof filterMap.status === "string" ? filterMap.status : "",
    );
    let category = $state(
        filterMap.category != null ? String(filterMap.category) : "",
    );
    let riskLevel = $state(
        typeof filterMap.risk_level === "string" ? filterMap.risk_level : "",
    );
    let sort = $state(typeof filterMap.sort === "string" ? filterMap.sort : "");
    let direction = $state(
        typeof filterMap.direction === "string" && filterMap.direction
            ? filterMap.direction
            : "desc",
    );

    const severityOptions = [
        { value: "", label: "All Severities" },
        { value: "critical", label: "Critical" },
        { value: "high", label: "High" },
        { value: "medium", label: "Medium" },
        { value: "low", label: "Low" },
    ];

    const riskLevelOptions = [
        { value: "", label: "All Risk Levels" },
        { value: "critical", label: "Critical (80–100)" },
        { value: "high", label: "High (60–79.99)" },
        { value: "medium", label: "Medium (40–59.99)" },
        { value: "low", label: "Low (20–39.99)" },
    ];

    const statusOptions = [
        { value: "", label: "All Statuses" },
        { value: "new", label: "New" },
        { value: "investigating", label: "Investigating" },
        { value: "confirmed", label: "Confirmed" },
        { value: "false_positive", label: "False Positive" },
        { value: "resolved", label: "Resolved" },
    ];

    const sortOptions = [
        { value: "", label: "Default (Newest)" },
        { value: "finding_number", label: "Finding Number" },
        { value: "severity", label: "Severity" },
        { value: "risk_score", label: "Risk Score" },
        { value: "detected_at", label: "Detected Date" },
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
                risk_level: riskLevel || undefined,
                sort: sort || undefined,
                direction: sort ? direction || "desc" : undefined,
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
            direction = direction === "asc" ? "desc" : "asc";
        } else {
            sort = newSort;
            direction = "desc";
        }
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

    function formatStatus(status: string): string {
        return status
            .replace("_", " ")
            .replace(/\b\w/g, (l) => l.toUpperCase());
    }

    $effect(() => {
        void search;
        void severity;
        void status;
        void category;
        void riskLevel;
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

<div class="tr-page">
    <PageHeader
        title="Threat Findings"
        description="Automated website threat findings with integrated empirical risk scoring, raw telemetry inspection, and analyst triage"
    >
        {#snippet actions()}
            <Link href={scansIndex()}>
                <Button size="sm">
                    <Globe class="size-3.5" />
                    <span>Scan Website</span>
                </Button>
            </Link>
        {/snippet}
    </PageHeader>

    <FilterBar>
        <div
            class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-6 items-end"
        >
            <div class="space-y-1.5">
                <Label
                    for="search"
                    class="text-xs font-medium text-muted-foreground"
                >
                    Search
                </Label>
                <Input
                    id="search"
                    type="text"
                    placeholder="Search findings..."
                    bind:value={search}
                />
            </div>

            <div class="space-y-1.5">
                <Label
                    for="severity"
                    class="text-xs font-medium text-muted-foreground"
                >
                    Severity
                </Label>
                <Select bind:value={severity}>
                    <SelectTrigger class="w-full">
                        <span>
                            {severityOptions.find((o) => o.value === severity)
                                ?.label || "All Severities"}
                        </span>
                    </SelectTrigger>
                    <SelectContent>
                        {#each severityOptions as option}
                            <SelectItem value={option.value}>
                                {option.label}
                            </SelectItem>
                        {/each}
                    </SelectContent>
                </Select>
            </div>

            <div class="space-y-1.5">
                <Label
                    for="risk_level"
                    class="text-xs font-medium text-muted-foreground"
                >
                    Risk Level
                </Label>
                <Select bind:value={riskLevel}>
                    <SelectTrigger class="w-full">
                        <span>
                            {riskLevelOptions.find((o) => o.value === riskLevel)
                                ?.label || "All Risk Levels"}
                        </span>
                    </SelectTrigger>
                    <SelectContent>
                        {#each riskLevelOptions as option}
                            <SelectItem value={option.value}>
                                {option.label}
                            </SelectItem>
                        {/each}
                    </SelectContent>
                </Select>
            </div>

            <div class="space-y-1.5">
                <Label
                    for="status"
                    class="text-xs font-medium text-muted-foreground"
                >
                    Status
                </Label>
                <Select bind:value={status}>
                    <SelectTrigger class="w-full">
                        <span>
                            {statusOptions.find((o) => o.value === status)
                                ?.label || "All Statuses"}
                        </span>
                    </SelectTrigger>
                    <SelectContent>
                        {#each statusOptions as option}
                            <SelectItem value={option.value}>
                                {option.label}
                            </SelectItem>
                        {/each}
                    </SelectContent>
                </Select>
            </div>

            <div class="space-y-1.5">
                <Label
                    for="category"
                    class="text-xs font-medium text-muted-foreground"
                >
                    Category
                </Label>
                <Select bind:value={category}>
                    <SelectTrigger class="w-full">
                        <span>
                            {categories.find((c) => String(c.id) === category)
                                ?.name || "All Categories"}
                        </span>
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="">All Categories</SelectItem>
                        {#each categories as cat}
                            <SelectItem value={String(cat.id)}>
                                {cat.name}
                            </SelectItem>
                        {/each}
                    </SelectContent>
                </Select>
            </div>

            <div class="space-y-1.5">
                <Label
                    for="sort"
                    class="text-xs font-medium text-muted-foreground"
                >
                    Sort By
                </Label>
                <Select bind:value={sort}>
                    <SelectTrigger class="w-full">
                        <span>
                            {sortOptions.find((o) => o.value === sort)?.label ||
                                "Default (Newest)"}
                        </span>
                    </SelectTrigger>
                    <SelectContent>
                        {#each sortOptions as option}
                            <SelectItem value={option.value}>
                                {option.label}
                            </SelectItem>
                        {/each}
                    </SelectContent>
                </Select>
            </div>
        </div>
    </FilterBar>

    <div class="tr-panel grid grid-cols-2 divide-x divide-border overflow-clip">
        <div class="p-4 space-y-0.5">
            <div class="text-xs font-medium text-muted-foreground">
                Total Findings
            </div>
            <div class="tr-kpi-value text-2xl text-foreground">
                {findings.total}
            </div>
        </div>
        <div class="p-4 space-y-0.5">
            <div class="text-xs font-medium text-muted-foreground">Showing</div>
            <div class="tr-kpi-value text-2xl text-foreground">
                {findings.from ?? 0}–{findings.to ?? 0}
            </div>
        </div>
    </div>

    <div class="tr-panel overflow-clip">
        {#if findings.data.length > 0}
            <ResponsiveTable label="Threat Findings">
                <table>
                    <thead>
                        <tr>
                            <th>
                                <button
                                    type="button"
                                    class="inline-flex items-center gap-1.5 uppercase tracking-wider cursor-pointer transition-colors hover:text-primary {sort ===
                                    'finding_number'
                                        ? 'text-primary'
                                        : ''}"
                                    onclick={() =>
                                        handleSortChange("finding_number")}
                                >
                                    Finding #
                                    {#if sort === "finding_number"}
                                        <span>
                                            {direction === "asc" ? "↑" : "↓"}
                                        </span>
                                    {/if}
                                </button>
                            </th>
                            <th>Title</th>
                            <th>Category</th>
                            <th>
                                <button
                                    type="button"
                                    class="inline-flex items-center gap-1.5 uppercase tracking-wider cursor-pointer transition-colors hover:text-primary {sort ===
                                    'severity'
                                        ? 'text-primary'
                                        : ''}"
                                    onclick={() => handleSortChange("severity")}
                                >
                                    Severity
                                    {#if sort === "severity"}
                                        <span>
                                            {direction === "asc" ? "↑" : "↓"}
                                        </span>
                                    {/if}
                                </button>
                            </th>
                            <th>
                                <button
                                    type="button"
                                    class="inline-flex items-center gap-1.5 uppercase tracking-wider cursor-pointer transition-colors hover:text-primary {sort ===
                                    'risk_score'
                                        ? 'text-primary'
                                        : ''}"
                                    onclick={() =>
                                        handleSortChange("risk_score")}
                                >
                                    Risk Score
                                    {#if sort === "risk_score"}
                                        <span>
                                            {direction === "asc" ? "↑" : "↓"}
                                        </span>
                                    {/if}
                                </button>
                            </th>
                            <th>Status</th>
                            <th>
                                <button
                                    type="button"
                                    class="inline-flex items-center gap-1.5 uppercase tracking-wider cursor-pointer transition-colors hover:text-primary {sort ===
                                    'detected_at'
                                        ? 'text-primary'
                                        : ''}"
                                    onclick={() =>
                                        handleSortChange("detected_at")}
                                >
                                    Detected
                                    {#if sort === "detected_at"}
                                        <span>
                                            {direction === "asc" ? "↑" : "↓"}
                                        </span>
                                    {/if}
                                </button>
                            </th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        {#each findings.data as finding}
                            <tr>
                                <td data-label="Finding #">
                                    <Link
                                        href={show(finding.id)}
                                        class="font-mono text-xs font-semibold text-primary hover:underline"
                                    >
                                        {finding.finding_number}
                                    </Link>
                                </td>
                                <td
                                    data-label="Title"
                                    class="max-w-[300px] truncate font-medium text-foreground"
                                >
                                    {finding.title}
                                </td>
                                <td
                                    data-label="Category"
                                    class="text-xs text-muted-foreground capitalize"
                                >
                                    {finding.category?.name || "—"}
                                </td>
                                <td data-label="Severity">
                                    <ThreatBadge
                                        variant={finding.severity}
                                        size="sm"
                                    >
                                        {finding.severity}
                                    </ThreatBadge>
                                </td>
                                <td data-label="Risk Score">
                                    {#if finding.latest_risk_score !== null && finding.latest_risk_score !== undefined}
                                        <div class="flex items-center gap-2">
                                            <span class="font-mono text-xs font-semibold text-foreground tr-tabular">
                                                {Number(finding.latest_risk_score).toFixed(1)}
                                            </span>
                                            {#if finding.latest_risk_level}
                                                <ThreatBadge
                                                    variant={finding.latest_risk_level}
                                                    size="sm"
                                                >
                                                    {finding.latest_risk_level}
                                                </ThreatBadge>
                                            {/if}
                                        </div>
                                    {:else}
                                        <span class="text-xs text-muted-foreground">—</span>
                                    {/if}
                                </td>
                                <td
                                    data-label="Status"
                                    class="text-xs text-muted-foreground"
                                >
                                    {formatStatus(finding.status)}
                                </td>
                                <td
                                    data-label="Detected"
                                    class="text-xs text-muted-foreground tr-tabular whitespace-nowrap"
                                >
                                    {formatDate(finding.detected_at)}
                                </td>
                                <td data-label="Actions" class="text-right">
                                    <Link href={show(finding.id)}>
                                        <Button
                                            variant="ghost"
                                            size="sm"
                                            class="text-primary hover:text-primary"
                                        >
                                            View
                                        </Button>
                                    </Link>
                                </td>
                            </tr>
                        {/each}
                    </tbody>
                </table>
            </ResponsiveTable>

            <PaginationBar
                from={findings.from}
                to={findings.to}
                total={findings.total}
                lastPage={findings.last_page}
                links={findings.links}
                itemLabel="findings"
            />
        {:else}
            <EmptyState
                title="No threat findings detected"
                description={search || severity || status || category || riskLevel
                    ? "Try adjusting your filters or search criteria."
                    : "Run a website scan in the Link Scanner to automatically detect and generate threat findings."}
            >
                {#snippet icon()}
                    <Shield class="size-5 text-primary" />
                {/snippet}
                {#snippet action()}
                    <Link href={scansIndex()}>
                        <Button size="sm">
                            <Globe class="size-3.5" />
                            <span>Scan Website</span>
                        </Button>
                    </Link>
                {/snippet}
            </EmptyState>
        {/if}
    </div>
</div>
