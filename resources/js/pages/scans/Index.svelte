<script module lang="ts">
    import { index } from "@/routes/scans";

    export const layout = {
        breadcrumbs: [
            {
                title: "Platform",
                href: index(),
            },
            {
                title: "Link Scanner",
                href: index(),
            },
        ],
    };
</script>

<script lang="ts">
    import { Link, page, router } from "@inertiajs/svelte";
    import ArrowRight from "@lucide/svelte/icons/arrow-right";
    import Globe from "@lucide/svelte/icons/globe";
    import Search from "@lucide/svelte/icons/search";
    import AppHead from "@/components/AppHead.svelte";
    import EmptyState from "@/components/threatradar/EmptyState.svelte";
    import FilterBar from "@/components/threatradar/FilterBar.svelte";
    import FormFieldError from "@/components/threatradar/FormFieldError.svelte";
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
    import { show, store } from "@/routes/scans";

    const userPermissions = $derived(page.props.auth?.permissions ?? []);
    const canSubmitScan = $derived(can(userPermissions, "threats.manage"));

    interface ScanItem {
        id: number;
        scan_number: string;
        submitted_url: string;
        normalized_url: string;
        final_url: string | null;
        domain: string;
        resolved_ip: string | null;
        http_status_code: number | null;
        status: string;
        verdict: "critical" | "high" | "medium" | "low" | "safe" | "unknown";
        risk_score: number | null;
        findings_count: number;
        completed_at: string | null;
        created_at: string;
        submitter?: { id: number; name: string } | null;
        asset?: {
            id: number;
            asset_tag: string | null;
            name: string;
            criticality: string;
        } | null;
    }

    interface PaginationLink {
        url: string | null;
        label: string;
        active: boolean;
    }

    interface Pagination {
        current_page: number;
        data: ScanItem[];
        from: number | null;
        last_page: number;
        links: PaginationLink[];
        to: number | null;
        total: number;
    }

    let {
        scans,
        verdictCounts = {
            total: 0,
            critical: 0,
            high: 0,
            medium: 0,
            low: 0,
            safe: 0,
        },
        filters = {},
        errors = {},
    }: {
        scans: Pagination;
        verdictCounts: {
            total: number;
            critical: number;
            high: number;
            medium: number;
            low: number;
            safe: number;
        };
        filters: {
            search?: string | null;
            verdict?: string | null;
            status?: string | null;
        };
        errors?: Record<string, string>;
    } = $props();

    let scanUrl = $state("");
    let scanCriticality = $state("medium");
    let scanNotes = $state("");
    let isScanning = $state(false);

    let search = $state(filters.search ?? "");
    let verdict = $state(filters.verdict ?? "");
    let status = $state(filters.status ?? "");

    const criticalityOptions = [
        { value: "critical", label: "Critical Asset (A = 5)" },
        { value: "high", label: "High Criticality (A = 4)" },
        { value: "medium", label: "Medium Criticality (A = 3)" },
        { value: "low", label: "Low Criticality (A = 2)" },
    ];

    const verdictOptions = [
        { value: "", label: "All Verdicts" },
        { value: "critical", label: "Critical" },
        { value: "high", label: "High" },
        { value: "medium", label: "Medium" },
        { value: "low", label: "Low" },
        { value: "safe", label: "Safe" },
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
                verdict: verdict || undefined,
                status: status || undefined,
            },
            { preserveState: true, replace: true },
        );
    }, 300);

    $effect(() => {
        search;
        verdict;
        status;
        applyFilters();
    });

    function clearFilters() {
        search = "";
        verdict = "";
        status = "";
    }

    function handleScanSubmit(e: SubmitEvent) {
        e.preventDefault();
        if (!scanUrl.trim() || isScanning) return;
        isScanning = true;
        router.post(
            store.url(),
            {
                url: scanUrl,
                criticality: scanCriticality,
                notes: scanNotes || undefined,
            },
            {
                onFinish: () => {
                    isScanning = false;
                },
            },
        );
    }

    function getVerdictVariant(
        v: string,
    ): "critical" | "high" | "medium" | "low" | "active" | "default" {
        if (v === "critical" || v === "high" || v === "medium" || v === "low")
            return v;
        if (v === "safe") return "active";
        return "default";
    }

    function formatDate(iso: string | null): string {
        if (!iso) return "-";
        return new Date(iso).toLocaleString();
    }
</script>

<AppHead title="Website Link Scanner" />

<div class="tr-page">
    <PageHeader
        title="Website Link Scanner"
        description="Submit any website URL to run passive phishing, SSL/TLS, HTTP security header, DNS, and VirusTotal analysis with automated SOC persistence."
    />

    <!-- Primary Automated URL Submission Deck -->
    {#if canSubmitScan}
        <form
            onsubmit={handleScanSubmit}
            class="tr-command-bar p-5 space-y-4"
        >
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-12 items-end">
                <div class="lg:col-span-6 space-y-1.5">
                    <Label
                        for="scan-url"
                        class="text-xs font-medium text-muted-foreground"
                        >Target Website URL</Label
                    >
                    <div class="relative">
                        <Search
                            class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 size-4 text-muted-foreground"
                        />
                        <Input
                            id="scan-url"
                            type="text"
                            placeholder="https://example.com/login"
                            bind:value={scanUrl}
                            class="h-10 pl-9 font-mono"
                            required
                        />
                    </div>
                </div>

                <div class="lg:col-span-4 space-y-1.5">
                    <Label class="text-xs font-medium text-muted-foreground"
                        >Target Asset Criticality</Label
                    >
                    <Select type="single" bind:value={scanCriticality}>
                        <SelectTrigger class="h-10 w-full">
                            {criticalityOptions.find(
                                (o) => o.value === scanCriticality,
                            )?.label ?? "Medium Criticality (A = 3)"}
                        </SelectTrigger>
                        <SelectContent>
                            {#each criticalityOptions as opt (opt.value)}
                                <SelectItem value={opt.value}
                                    >{opt.label}</SelectItem
                                >
                            {/each}
                        </SelectContent>
                    </Select>
                </div>

                <div class="lg:col-span-2">
                    <Button
                        type="submit"
                        class="h-10 w-full"
                        disabled={isScanning}
                    >
                        <span
                            >{isScanning ? "Scanning..." : "Scan Website"}</span
                        >
                        <ArrowRight class="size-3.5" />
                    </Button>
                </div>
            </div>

            <div
                class="flex flex-col md:flex-row md:items-center justify-between gap-3 border-t border-border pt-3.5"
            >
                <Input
                    type="text"
                    placeholder="Optional analyst context or investigation note..."
                    bind:value={scanNotes}
                    class="md:max-w-md h-9 text-xs"
                />
                <span class="font-mono text-[11px] text-muted-foreground">
                    Pipeline: SSRF Guard → Passive Analyzers → VirusTotal →
                    Findings &amp; Risk Score
                </span>
            </div>

            {#if errors?.url}
                <FormFieldError id="scan-url-error" message={errors.url} />
            {/if}
        </form>
    {/if}

    <!-- Verdict Summary Rail -->
    <div
        class="tr-panel grid grid-cols-2 sm:grid-cols-5 divide-y sm:divide-y-0 sm:divide-x divide-border overflow-clip"
    >
        <div class="p-4 space-y-0.5">
            <div class="text-xs font-medium text-muted-foreground">Total Scans</div>
            <div class="tr-kpi-value text-2xl text-foreground">
                {verdictCounts.total}
            </div>
        </div>
        <div class="p-4 space-y-0.5">
            <div class="flex items-center gap-1.5 text-xs font-medium text-muted-foreground">
                <span class="size-1.5 rounded-full bg-[#34D399]" aria-hidden="true"></span>
                <span>Safe Verdict</span>
            </div>
            <div class="tr-kpi-value text-2xl text-[var(--tr-signal-safe)]">
                {verdictCounts.safe}
            </div>
        </div>
        <div class="p-4 space-y-0.5">
            <div class="flex items-center gap-1.5 text-xs font-medium text-muted-foreground">
                <span class="size-1.5 rounded-full bg-[#F43F5E]" aria-hidden="true"></span>
                <span>Critical Risk</span>
            </div>
            <div class="tr-kpi-value text-2xl text-[var(--tr-signal-critical)]">
                {verdictCounts.critical}
            </div>
        </div>
        <div class="p-4 space-y-0.5">
            <div class="flex items-center gap-1.5 text-xs font-medium text-muted-foreground">
                <span class="size-1.5 rounded-full bg-[#FB923C]" aria-hidden="true"></span>
                <span>High Risk</span>
            </div>
            <div class="tr-kpi-value text-2xl text-[var(--tr-signal-high)]">
                {verdictCounts.high}
            </div>
        </div>
        <div class="p-4 space-y-0.5">
            <div class="flex items-center gap-1.5 text-xs font-medium text-muted-foreground">
                <span class="size-1.5 rounded-full bg-[#FBBF24]" aria-hidden="true"></span>
                <span>Medium Risk</span>
            </div>
            <div class="tr-kpi-value text-2xl text-[var(--tr-signal-medium)]">
                {verdictCounts.medium}
            </div>
        </div>
    </div>

    <!-- Filter Bar -->
    <FilterBar>
        <div class="grid grid-cols-1 gap-4 md:grid-cols-12 items-end">
            <div class="md:col-span-6 space-y-1.5">
                <Label for="search" class="text-xs font-medium text-muted-foreground"
                    >Search Scan History</Label
                >
                <Input
                    id="search"
                    type="text"
                    placeholder="Search scan number, URL, domain, or IP..."
                    bind:value={search}
                />
            </div>

            <div class="md:col-span-4 space-y-1.5">
                <Label class="text-xs font-medium text-muted-foreground">Verdict</Label
                >
                <Select type="single" bind:value={verdict}>
                    <SelectTrigger class="w-full">
                        {verdictOptions.find((o) => o.value === verdict)
                            ?.label ?? "All Verdicts"}
                    </SelectTrigger>
                    <SelectContent>
                        {#each verdictOptions as opt (opt.value)}
                            <SelectItem value={opt.value}
                                >{opt.label}</SelectItem
                            >
                        {/each}
                    </SelectContent>
                </Select>
            </div>

            <div class="md:col-span-2">
                <Button variant="outline" onclick={clearFilters} class="w-full">
                    Reset
                </Button>
            </div>
        </div>
    </FilterBar>

    <!-- Scan History Table -->
    <div class="tr-panel overflow-clip">
        {#if scans.data.length === 0}
            <EmptyState
                title="No Website Scans Yet"
                description="Submit a URL above to execute ThreatRadar's automated website threat detection pipeline and generate a forensic report."
            >
                {#snippet icon()}
                    <Globe class="size-5 text-primary" />
                {/snippet}
            </EmptyState>
        {:else}
            <ResponsiveTable label="Website Scan History">
                <table>
                    <thead>
                        <tr>
                            <th>Scan #</th>
                            <th>Website / Domain</th>
                            <th>Verdict</th>
                            <th>Risk Score</th>
                            <th>Findings</th>
                            <th>HTTP</th>
                            <th>Completed</th>
                            <th class="text-right">Report</th>
                        </tr>
                    </thead>
                    <tbody>
                        {#each scans.data as item (item.id)}
                            <tr>
                                <td data-label="Scan #">
                                    <Link
                                        href={show({ scan: item.id })}
                                        class="font-mono text-xs font-semibold text-primary hover:underline"
                                    >
                                        {item.scan_number}
                                    </Link>
                                </td>
                                <td data-label="Website / Domain">
                                    <div class="font-medium text-foreground">
                                        {item.domain}
                                    </div>
                                    <div
                                        class="max-w-[300px] truncate font-mono text-xs text-muted-foreground"
                                    >
                                        {item.normalized_url}
                                    </div>
                                </td>
                                <td data-label="Verdict">
                                    <ThreatBadge
                                        variant={getVerdictVariant(
                                            item.verdict,
                                        )}
                                        size="sm"
                                    >
                                        {item.verdict}
                                    </ThreatBadge>
                                </td>
                                <td
                                    data-label="Risk Score"
                                    class="font-mono text-xs font-semibold text-foreground tr-tabular"
                                >
                                    {item.risk_score !== null
                                        ? `${Number(item.risk_score).toFixed(1)} / 100`
                                        : "-"}
                                </td>
                                <td
                                    data-label="Findings"
                                    class="font-mono text-xs text-foreground tr-tabular"
                                >
                                    {item.findings_count}
                                </td>
                                <td
                                    data-label="HTTP"
                                    class="font-mono text-xs text-muted-foreground tr-tabular"
                                >
                                    {item.http_status_code ?? "-"}
                                </td>
                                <td
                                    data-label="Completed"
                                    class="text-xs text-muted-foreground tr-tabular"
                                >
                                    {formatDate(
                                        item.completed_at ?? item.created_at,
                                    )}
                                </td>
                                <td data-label="Report" class="text-right">
                                    <Link href={show({ scan: item.id })}>
                                        <Button
                                            variant="ghost"
                                            size="sm"
                                            class="text-primary hover:text-primary"
                                        >
                                            Inspect
                                        </Button>
                                    </Link>
                                </td>
                            </tr>
                        {/each}
                    </tbody>
                </table>
            </ResponsiveTable>

            <PaginationBar
                from={scans.from}
                to={scans.to}
                total={scans.total}
                lastPage={scans.last_page}
                links={scans.links}
                itemLabel="scans"
            />
        {/if}
    </div>
</div>
