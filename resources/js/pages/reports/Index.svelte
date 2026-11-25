<script module lang="ts">
    import { index } from '@/routes/reports';

    export const layout = {
        breadcrumbs: [
            { title: 'Analytics & Audit', href: index() },
            { title: 'Reports', href: index() },
        ],
    };
</script>

<script lang="ts">
    import { Link, page, router } from '@inertiajs/svelte';
    import ChartBar from '@lucide/svelte/icons/chart-bar';
    import Download from '@lucide/svelte/icons/download';
    import FileText from '@lucide/svelte/icons/file-text';
    import AppHead from '@/components/AppHead.svelte';
    import EmptyState from '@/components/threatradar/EmptyState.svelte';
    import FilterBar from '@/components/threatradar/FilterBar.svelte';
    import PageHeader from '@/components/threatradar/PageHeader.svelte';
    import PaginationBar from '@/components/threatradar/PaginationBar.svelte';
    import ResponsiveTable from '@/components/threatradar/ResponsiveTable.svelte';
    import ThreatBadge from '@/components/threatradar/ThreatBadge.svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { Select, SelectContent, SelectItem, SelectTrigger } from '@/components/ui/select';
    import { can } from '@/lib/permissions';
    import { debounce } from '@/lib/utils';
    import { csv as exportCsv, pdf as exportPdf } from '@/routes/reports/export';
    import { show as showScan } from '@/routes/scans';
    import { show as showFinding } from '@/routes/threats/findings';
    import { show as showIncident } from '@/routes/operations/incidents';
    import { show as showAsset } from '@/routes/operations/assets';

    interface OverviewData {
        kpis: {
            total_scans: number;
            total_findings: number;
            critical_high_findings: number;
            average_risk_score: number | null;
            active_incidents: number;
            resolved_incidents: number;
            mttr_hours: number | null;
            monitored_assets: number;
        };
        scans_by_verdict: Record<string, number>;
        findings_by_severity: Record<string, number>;
        findings_by_category: Array<{ name: string; total: number }>;
        risk_by_level: Record<string, number>;
        incidents_by_status: Record<string, number>;
        top_domains: Array<{
            domain: string;
            scans_count: number;
            findings_total: number;
            max_risk_score: number | null;
            last_scanned_at: string | null;
        }>;
    }

    interface PaginationLink {
        url: string | null;
        label: string;
        active: boolean;
    }

    interface Pagination {
        current_page: number;
        data: Array<Record<string, any>>;
        from: number | null;
        last_page: number;
        links: PaginationLink[];
        to: number | null;
        total: number;
    }

    let {
        overview,
        records = null,
        categories = [],
        filters = {},
    }: {
        overview: OverviewData;
        records: Pagination | null;
        categories: Array<{ id: number; name: string }>;
        filters: {
            dataset?: string;
            date_from?: string | null;
            date_to?: string | null;
            severity?: string | null;
            risk_level?: string | null;
            status?: string | null;
            verdict?: string | null;
            category_id?: number | string | null;
            criticality?: string | null;
        };
    } = $props();

    const userPermissions = $derived(page.props.auth?.permissions ?? []);
    const canExport = $derived(can(userPermissions, 'reports.export'));

    const loadedDataset = $derived(filters.dataset || 'overview');
    let dataset = $state(filters.dataset || 'overview');
    let isSwitchingTab = $state(false);
    let dateFrom = $state(filters.date_from || '');
    let dateTo = $state(filters.date_to || '');
    let severity = $state(filters.severity || '');
    let riskLevel = $state(filters.risk_level || '');
    let status = $state(filters.status || '');
    let verdict = $state(filters.verdict || '');
    let categoryId = $state(filters.category_id ? String(filters.category_id) : '');
    let criticality = $state(filters.criticality || '');

    const tabs = [
        { id: 'overview', label: 'Executive Overview' },
        { id: 'scans', label: 'URL Scans' },
        { id: 'findings', label: 'Threat Findings' },
        { id: 'incidents', label: 'Incidents' },
        { id: 'assets', label: 'Monitored Assets' },
    ];

    function buildParams(): Record<string, string> {
        const params: Record<string, string> = {};
        if (dataset) params.dataset = dataset;
        if (dateFrom) params.date_from = dateFrom;
        if (dateTo) params.date_to = dateTo;
        if (severity) params.severity = severity;
        if (riskLevel) params.risk_level = riskLevel;
        if (status) params.status = status;
        if (verdict) params.verdict = verdict;
        if (categoryId) params.category_id = categoryId;
        if (criticality) params.criticality = criticality;
        return params;
    }

    let isFirstRun = true;

    const applyFilters = debounce(() => {
        if (isSwitchingTab) {
            return;
        }
        router.get(index.url(), buildParams(), {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    }, 260);

    $effect(() => {
        void dateFrom;
        void dateTo;
        void severity;
        void riskLevel;
        void status;
        void verdict;
        void categoryId;
        void criticality;

        if (isFirstRun) {
            isFirstRun = false;
            return;
        }

        if (isSwitchingTab) {
            return;
        }

        applyFilters();
    });

    function switchTab(nextDataset: string) {
        if (nextDataset === dataset && nextDataset === loadedDataset) {
            return;
        }
        isSwitchingTab = true;
        dataset = nextDataset;
        status = '';
        router.get(index.url(), { ...buildParams(), dataset: nextDataset }, {
            preserveState: true,
            replace: true,
            onFinish: () => {
                isSwitchingTab = false;
            },
        });
    }

    function applyDatePreset(days: number | null) {
        if (days === null) {
            dateFrom = '';
            dateTo = '';
            return;
        }
        const end = new Date();
        const start = new Date();
        start.setDate(end.getDate() - days);
        dateFrom = start.toISOString().slice(0, 10);
        dateTo = end.toISOString().slice(0, 10);
    }

    function clearFilters() {
        dateFrom = '';
        dateTo = '';
        severity = '';
        riskLevel = '';
        status = '';
        verdict = '';
        categoryId = '';
        criticality = '';
        router.get(index.url(), { dataset }, { preserveState: true, replace: true });
    }

    const csvUrl = $derived(exportCsv.url({ query: buildParams() }));
    const pdfUrl = $derived(exportPdf.url({ query: buildParams() }));

    function severityColor(key: string): string {
        if (key === 'critical') return '#F43F5E';
        if (key === 'high') return '#FB923C';
        if (key === 'medium') return '#FBBF24';
        if (key === 'safe') return '#34D399';
        return '#38BDF8';
    }

    function badgeVariant(val: string): 'critical' | 'high' | 'medium' | 'low' | 'active' | 'default' {
        const lower = String(val).toLowerCase();
        if (lower === 'critical' || lower === 'high' || lower === 'medium' || lower === 'low') return lower;
        if (lower === 'safe' || lower === 'active' || lower === 'resolved') return 'active';
        return 'default';
    }

    function formatDate(iso: string | null): string {
        if (!iso) return '—';
        return new Date(iso).toLocaleString();
    }

    function formatStatus(val: string): string {
        return String(val).replace(/_/g, ' ').replace(/\b\w/g, (l) => l.toUpperCase());
    }
</script>

<AppHead title="Security Reports & Analytics" />

<div class="tr-page">
    <PageHeader
        title="Security Reports & Analytics"
        description="Operational and executive reporting derived live from PostgreSQL scan telemetry, findings, risk assessments, incidents, and assets."
    >
        {#snippet actions()}
            {#if canExport}
                <a href={csvUrl} download>
                    <Button variant="outline">
                        <Download class="size-4" />
                        <span>Export CSV</span>
                    </Button>
                </a>
                <a href={pdfUrl} download>
                    <Button>
                        <FileText class="size-4" />
                        <span>Export PDF</span>
                    </Button>
                </a>
            {/if}
        {/snippet}
    </PageHeader>

    <!-- Dataset Switcher + Date Presets -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="inline-flex flex-wrap gap-1 rounded-lg border border-white/10 bg-[#090D16] p-1">
            {#each tabs as tab (tab.id)}
                <button
                    type="button"
                    onclick={() => switchTab(tab.id)}
                    class="rounded-md px-3 py-1.5 text-xs font-medium transition-colors cursor-pointer {dataset === tab.id
                        ? 'bg-[#38BDF8] text-[#031525] font-semibold'
                        : 'text-[#98A2B3] hover:text-[#F4F6FB]'}"
                >
                    {tab.label}
                </button>
            {/each}
        </div>

        <div class="inline-flex flex-wrap items-center gap-1.5">
            <Button variant="outline" size="sm" onclick={() => applyDatePreset(7)}>Last 7 Days</Button>
            <Button variant="outline" size="sm" onclick={() => applyDatePreset(30)}>Last 30 Days</Button>
            <Button variant="outline" size="sm" onclick={() => applyDatePreset(90)}>Last 90 Days</Button>
            <Button variant="outline" size="sm" onclick={() => applyDatePreset(null)}>All Time</Button>
        </div>
    </div>

    <!-- Contextual Filter Bar -->
    <FilterBar>
        <div class="grid grid-cols-1 gap-3.5 md:grid-cols-12 items-end">
            <div class="md:col-span-2 space-y-1.5">
                <Label for="rep-from" class="text-xs font-medium text-[#98A2B3]">From Date</Label>
                <Input id="rep-from" type="date" bind:value={dateFrom} />
            </div>
            <div class="md:col-span-2 space-y-1.5">
                <Label for="rep-to" class="text-xs font-medium text-[#98A2B3]">To Date</Label>
                <Input id="rep-to" type="date" bind:value={dateTo} />
            </div>

            {#if dataset === 'scans'}
                <div class="md:col-span-3 space-y-1.5">
                    <Label class="text-xs font-medium text-[#98A2B3]">Verdict</Label>
                    <Select type="single" bind:value={verdict}>
                        <SelectTrigger class="w-full">{verdict ? formatStatus(verdict) : 'All Verdicts'}</SelectTrigger>
                        <SelectContent>
                            <SelectItem value="">All Verdicts</SelectItem>
                            <SelectItem value="critical">Critical</SelectItem>
                            <SelectItem value="high">High</SelectItem>
                            <SelectItem value="medium">Medium</SelectItem>
                            <SelectItem value="low">Low</SelectItem>
                            <SelectItem value="safe">Safe</SelectItem>
                        </SelectContent>
                    </Select>
                </div>
            {:else if dataset === 'assets'}
                <div class="md:col-span-3 space-y-1.5">
                    <Label class="text-xs font-medium text-[#98A2B3]">Criticality</Label>
                    <Select type="single" bind:value={criticality}>
                        <SelectTrigger class="w-full">{criticality ? formatStatus(criticality) : 'All Criticalities'}</SelectTrigger>
                        <SelectContent>
                            <SelectItem value="">All Criticalities</SelectItem>
                            <SelectItem value="critical">Critical</SelectItem>
                            <SelectItem value="high">High</SelectItem>
                            <SelectItem value="medium">Medium</SelectItem>
                            <SelectItem value="low">Low</SelectItem>
                        </SelectContent>
                    </Select>
                </div>
                <div class="md:col-span-3 space-y-1.5">
                    <Label class="text-xs font-medium text-[#98A2B3]">Asset Status</Label>
                    <Select type="single" bind:value={status}>
                        <SelectTrigger class="w-full">{status ? formatStatus(status) : 'All Statuses'}</SelectTrigger>
                        <SelectContent>
                            <SelectItem value="">All Statuses</SelectItem>
                            <SelectItem value="active">Active</SelectItem>
                            <SelectItem value="inactive">Inactive</SelectItem>
                            <SelectItem value="decommissioned">Decommissioned</SelectItem>
                        </SelectContent>
                    </Select>
                </div>
            {:else}
                <div class="md:col-span-2 space-y-1.5">
                    <Label class="text-xs font-medium text-[#98A2B3]">Severity</Label>
                    <Select type="single" bind:value={severity}>
                        <SelectTrigger class="w-full">{severity ? formatStatus(severity) : 'All Severities'}</SelectTrigger>
                        <SelectContent>
                            <SelectItem value="">All Severities</SelectItem>
                            <SelectItem value="critical">Critical</SelectItem>
                            <SelectItem value="high">High</SelectItem>
                            <SelectItem value="medium">Medium</SelectItem>
                            <SelectItem value="low">Low</SelectItem>
                        </SelectContent>
                    </Select>
                </div>

                {#if dataset === 'overview' || dataset === 'findings'}
                    <div class="md:col-span-2 space-y-1.5">
                        <Label class="text-xs font-medium text-[#98A2B3]">Category</Label>
                        <Select type="single" bind:value={categoryId}>
                            <SelectTrigger class="w-full">
                                {categories.find((c) => String(c.id) === categoryId)?.name ?? 'All Categories'}
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="">All Categories</SelectItem>
                                {#each categories as cat (cat.id)}
                                    <SelectItem value={String(cat.id)}>{cat.name}</SelectItem>
                                {/each}
                            </SelectContent>
                        </Select>
                    </div>
                    <div class="md:col-span-2 space-y-1.5">
                        <Label class="text-xs font-medium text-[#98A2B3]">Risk Level</Label>
                        <Select type="single" bind:value={riskLevel}>
                            <SelectTrigger class="w-full">{riskLevel ? formatStatus(riskLevel) : 'All Levels'}</SelectTrigger>
                            <SelectContent>
                                <SelectItem value="">All Levels</SelectItem>
                                <SelectItem value="critical">Critical</SelectItem>
                                <SelectItem value="high">High</SelectItem>
                                <SelectItem value="medium">Medium</SelectItem>
                                <SelectItem value="low">Low</SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                {:else if dataset === 'incidents'}
                    <div class="md:col-span-3 space-y-1.5">
                        <Label class="text-xs font-medium text-[#98A2B3]">Incident Status</Label>
                        <Select type="single" bind:value={status}>
                            <SelectTrigger class="w-full">{status ? formatStatus(status) : 'All Statuses'}</SelectTrigger>
                            <SelectContent>
                                <SelectItem value="">All Statuses</SelectItem>
                                <SelectItem value="open">Open</SelectItem>
                                <SelectItem value="investigating">Investigating</SelectItem>
                                <SelectItem value="contained">Contained</SelectItem>
                                <SelectItem value="remediating">Remediating</SelectItem>
                                <SelectItem value="resolved">Resolved</SelectItem>
                                <SelectItem value="closed">Closed</SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                {/if}
            {/if}

            <div class="md:col-span-2 md:col-start-11">
                <Button variant="outline" onclick={clearFilters} class="w-full">Reset</Button>
            </div>
        </div>
    </FilterBar>

    <!-- 6-Metric Live KPI Rail -->
    <section aria-label="Report summary KPIs" class="tr-panel grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 divide-y md:divide-y-0 md:divide-x divide-white/[0.07] overflow-hidden">
        <div class="p-4 space-y-0.5">
            <div class="text-xs font-medium text-[#98A2B3]">Website Scans</div>
            <div class="font-mono text-2xl font-bold text-[#38BDF8] tr-tabular">{overview.kpis.total_scans}</div>
        </div>
        <div class="p-4 space-y-0.5">
            <div class="text-xs font-medium text-[#98A2B3]">Threat Findings</div>
            <div class="font-mono text-2xl font-bold text-[#F4F6FB] tr-tabular">{overview.kpis.total_findings}</div>
        </div>
        <div class="p-4 space-y-0.5">
            <div class="text-xs font-medium text-[#98A2B3]">Critical &amp; High</div>
            <div class="font-mono text-2xl font-bold text-[#FDA4AF] tr-tabular">{overview.kpis.critical_high_findings}</div>
        </div>
        <div class="p-4 space-y-0.5">
            <div class="text-xs font-medium text-[#98A2B3]">Avg Scan Risk</div>
            <div class="font-mono text-2xl font-bold text-[#FBBF24] tr-tabular">
                {overview.kpis.average_risk_score !== null ? overview.kpis.average_risk_score.toFixed(1) : '—'}
            </div>
        </div>
        <div class="p-4 space-y-0.5">
            <div class="text-xs font-medium text-[#98A2B3]">Active / Resolved Inc.</div>
            <div class="font-mono text-2xl font-bold text-[#FDBA74] tr-tabular">
                {overview.kpis.active_incidents} / {overview.kpis.resolved_incidents}
            </div>
        </div>
        <div class="p-4 space-y-0.5">
            <div class="text-xs font-medium text-[#98A2B3]">MTTR / Assets</div>
            <div class="font-mono text-2xl font-bold text-[#6EE7B7] tr-tabular">
                {overview.kpis.mttr_hours !== null ? `${overview.kpis.mttr_hours}h` : '—'} · {overview.kpis.monitored_assets}
            </div>
        </div>
    </section>

    {#if loadedDataset === 'overview'}
        {@const maxVerdictCount = Math.max(1, ...['critical', 'high', 'medium', 'low', 'safe'].map((v) => overview.scans_by_verdict[v] ?? 0))}
        {@const maxCategoryCount = Math.max(1, ...overview.findings_by_category.map((c) => c.total))}
        <!-- Analytical Breakdown Panels -->
        <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
            <section class="tr-panel p-5 flex flex-col justify-between gap-4">
                <div class="space-y-4">
                    <h2 class="text-sm font-semibold text-[#F4F6FB]">Findings by Severity &amp; Scans by Verdict</h2>
                    <div class="space-y-3">
                        {#each ['critical', 'high', 'medium', 'low'] as key, idx (key)}
                            {@const count = overview.findings_by_severity[key] ?? 0}
                            {@const total = Math.max(1, overview.kpis.total_findings)}
                            {@const pct = Math.round((count / total) * 100)}
                            <div class="space-y-1">
                                <div class="flex justify-between text-xs">
                                    <span class="font-medium capitalize text-[#CBD5E1]">{key} Findings</span>
                                    <span class="font-mono text-[#98A2B3] tr-tabular">{count} ({pct}%)</span>
                                </div>
                                <div class="h-2 rounded-full bg-white/[0.06] overflow-hidden">
                                    <div
                                        class="report-bar-fill h-full rounded-full transition-[width] duration-500"
                                        style="width: {pct}%; background-color: {severityColor(key)}; animation-delay: {100 + idx * 80}ms;"
                                    ></div>
                                </div>
                            </div>
                        {/each}
                    </div>
                </div>

                <div class="border-t border-white/[0.08] pt-4 space-y-2.5">
                    <div class="text-xs font-medium text-[#98A2B3]">Scan Verdicts Distribution</div>
                    <div class="grid grid-cols-5 items-end gap-2.5 h-32 pt-2">
                        {#each ['critical', 'high', 'medium', 'low', 'safe'] as v, idx (v)}
                            {@const vCount = overview.scans_by_verdict[v] ?? 0}
                            {@const barPct = vCount > 0 ? Math.max(14, Math.round((vCount / maxVerdictCount) * 100)) : 8}
                            <div class="flex h-full flex-col items-center justify-end gap-1.5">
                                <span class="font-mono text-[11px] font-bold text-[#F4F6FB] tr-tabular">{vCount}</span>
                                <div class="w-full flex-1 flex items-end rounded-md bg-white/[0.04] p-1">
                                    <div
                                        class="report-bar-grow w-full rounded-sm transition-[height] duration-500"
                                        style="height: {barPct}%; background-color: {severityColor(v)}; animation-delay: {idx * 65}ms;"
                                    ></div>
                                </div>
                                <span class="text-[10px] font-mono uppercase text-[#98A2B3]">{v}</span>
                            </div>
                        {/each}
                    </div>
                </div>
            </section>

            <section class="tr-panel p-5 flex flex-col justify-between gap-4">
                <div class="space-y-4">
                    <h2 class="text-sm font-semibold text-[#F4F6FB]">Category Coverage &amp; Incident Lifecycle</h2>
                    <div class="space-y-3">
                        {#each overview.findings_by_category as cat, idx (cat.name)}
                            {@const catPct = cat.total > 0 ? Math.max(4, Math.round((cat.total / maxCategoryCount) * 100)) : 0}
                            <div class="space-y-1">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="font-medium text-[#CBD5E1]">{cat.name}</span>
                                    <span class="font-mono font-semibold text-[#38BDF8] tr-tabular">{cat.total}</span>
                                </div>
                                <div class="h-1.5 rounded-full bg-white/[0.06] overflow-hidden">
                                    <div
                                        class="report-bar-fill h-full rounded-full bg-[#38BDF8] transition-[width] duration-500"
                                        style="width: {catPct}%; animation-delay: {100 + idx * 70}ms;"
                                    ></div>
                                </div>
                            </div>
                        {/each}
                    </div>
                </div>
                <div class="border-t border-white/[0.08] pt-3.5 grid grid-cols-3 gap-2">
                    {#each Object.entries(overview.incidents_by_status) as [st, cnt] (st)}
                        <div class="rounded-lg border border-white/[0.06] bg-[#090D16] px-2.5 py-2 flex items-center justify-between text-xs">
                            <span class="capitalize text-[#98A2B3]">{st}</span>
                            <span class="font-mono font-bold text-[#F4F6FB] tr-tabular">{cnt}</span>
                        </div>
                    {/each}
                </div>
            </section>
        </div>

        <!-- Top Flagged Domains -->
        <section class="tr-panel overflow-hidden">
            <div class="border-b border-white/[0.08] px-5 py-3.5">
                <h2 class="text-sm font-semibold text-[#F4F6FB]">Top Scanned &amp; Flagged Website Domains</h2>
            </div>
            {#if overview.top_domains.length === 0}
                <EmptyState
                    title="No Website Scans Recorded"
                    description="Run automated scans via the Link Scanner to populate domain-level posture reporting."
                >
                    {#snippet icon()}
                        <ChartBar class="size-5 text-[#38BDF8]" />
                    {/snippet}
                </EmptyState>
            {:else}
                <ResponsiveTable label="Top Domains">
                    <table>
                        <thead>
                            <tr>
                                <th>Domain</th>
                                <th>Total Scans</th>
                                <th>Detected Findings</th>
                                <th>Peak Risk Score</th>
                                <th>Last Scanned</th>
                            </tr>
                        </thead>
                        <tbody>
                            {#each overview.top_domains as dom (dom.domain)}
                                <tr>
                                    <td data-label="Domain" class="font-mono text-xs font-semibold text-[#F4F6FB]">{dom.domain}</td>
                                    <td data-label="Total Scans" class="font-mono text-xs tr-tabular">{dom.scans_count}</td>
                                    <td data-label="Detected Findings" class="font-mono text-xs text-[#FDA4AF] tr-tabular">{dom.findings_total}</td>
                                    <td data-label="Peak Risk Score" class="font-mono text-xs tr-tabular">
                                        {dom.max_risk_score !== null ? `${dom.max_risk_score.toFixed(1)} / 100` : '—'}
                                    </td>
                                    <td data-label="Last Scanned" class="text-xs text-[#98A2B3] tr-tabular">{formatDate(dom.last_scanned_at)}</td>
                                </tr>
                            {/each}
                        </tbody>
                    </table>
                </ResponsiveTable>
            {/if}
        </section>
    {:else if records}
        <!-- Active Dataset Table -->
        <div
            class="tr-panel overflow-hidden transition-opacity duration-150"
            class:opacity-60={isSwitchingTab || dataset !== loadedDataset}
            aria-busy={isSwitchingTab || dataset !== loadedDataset}
        >
            {#if records.data.length === 0}
                <EmptyState
                    title="No Matching Records"
                    description="No stored database records match your selected date range or filters."
                >
                    {#snippet icon()}
                        <ChartBar class="size-5 text-[#38BDF8]" />
                    {/snippet}
                    {#snippet action()}
                        <Button variant="outline" onclick={clearFilters}>Clear Filters</Button>
                    {/snippet}
                </EmptyState>
            {:else}
                {#if loadedDataset === 'scans'}
                    <ResponsiveTable label="URL Scans Report">
                        <table>
                            <thead>
                                <tr>
                                    <th>Scan #</th>
                                    <th>Domain / URL</th>
                                    <th>Verdict</th>
                                    <th>Risk Score</th>
                                    <th>Findings</th>
                                    <th>Submitter</th>
                                    <th>Completed</th>
                                </tr>
                            </thead>
                            <tbody>
                                {#each records.data as row (row.id)}
                                    <tr>
                                        <td data-label="Scan #">
                                            <Link href={showScan(row.id)} class="font-mono text-xs font-semibold text-[#38BDF8] hover:underline">
                                                {row.scan_number}
                                            </Link>
                                        </td>
                                        <td data-label="Domain / URL">
                                            <div class="font-medium text-[#F4F6FB]">{row.domain}</div>
                                            <div class="max-w-xs truncate font-mono text-[11px] text-[#98A2B3]">{row.normalized_url}</div>
                                        </td>
                                        <td data-label="Verdict">
                                            <ThreatBadge variant={badgeVariant(row.verdict)} size="sm">{row.verdict}</ThreatBadge>
                                        </td>
                                        <td data-label="Risk Score" class="font-mono text-xs tr-tabular">
                                            {row.risk_score !== null ? `${Number(row.risk_score).toFixed(1)} / 100` : '—'}
                                        </td>
                                        <td data-label="Findings" class="font-mono text-xs tr-tabular">{row.findings_count}</td>
                                        <td data-label="Submitter" class="text-xs text-[#98A2B3]">{row.submitter_name ?? 'Guest / Public'}</td>
                                        <td data-label="Completed" class="text-xs text-[#98A2B3] tr-tabular">{formatDate(row.completed_at ?? row.created_at)}</td>
                                    </tr>
                                {/each}
                            </tbody>
                        </table>
                    </ResponsiveTable>
                {:else if loadedDataset === 'findings'}
                    <ResponsiveTable label="Threat Findings Report">
                        <table>
                            <thead>
                                <tr>
                                    <th>Finding #</th>
                                    <th>Title</th>
                                    <th>Category</th>
                                    <th>Severity</th>
                                    <th>Risk Score</th>
                                    <th>Status</th>
                                    <th>Detected</th>
                                </tr>
                            </thead>
                            <tbody>
                                {#each records.data as row (row.id)}
                                    <tr>
                                        <td data-label="Finding #">
                                            <Link href={showFinding(row.id)} class="font-mono text-xs font-semibold text-[#38BDF8] hover:underline">
                                                {row.finding_number}
                                            </Link>
                                        </td>
                                        <td data-label="Title" class="max-w-md truncate font-medium text-[#F4F6FB]">{row.title}</td>
                                        <td data-label="Category" class="text-xs text-[#CBD5E1]">{row.category_name ?? '—'}</td>
                                        <td data-label="Severity">
                                            <ThreatBadge variant={badgeVariant(row.severity)} size="sm">{row.severity}</ThreatBadge>
                                        </td>
                                        <td data-label="Risk Score" class="font-mono text-xs tr-tabular">
                                            {row.latest_risk_score !== null ? Number(row.latest_risk_score).toFixed(1) : '—'}
                                        </td>
                                        <td data-label="Status" class="text-xs text-[#98A2B3]">{formatStatus(row.status)}</td>
                                        <td data-label="Detected" class="text-xs text-[#98A2B3] tr-tabular">{formatDate(row.detected_at)}</td>
                                    </tr>
                                {/each}
                            </tbody>
                        </table>
                    </ResponsiveTable>
                {:else if loadedDataset === 'incidents'}
                    <ResponsiveTable label="Security Incidents Report">
                        <table>
                            <thead>
                                <tr>
                                    <th>Incident #</th>
                                    <th>Title</th>
                                    <th>Severity</th>
                                    <th>Status</th>
                                    <th>Findings</th>
                                    <th>Detected</th>
                                    <th>Resolved</th>
                                </tr>
                            </thead>
                            <tbody>
                                {#each records.data as row (row.id)}
                                    <tr>
                                        <td data-label="Incident #">
                                            <Link href={showIncident(row.id)} class="font-mono text-xs font-semibold text-[#38BDF8] hover:underline">
                                                {row.incident_number}
                                            </Link>
                                        </td>
                                        <td data-label="Title" class="max-w-md truncate font-medium text-[#F4F6FB]">{row.title}</td>
                                        <td data-label="Severity">
                                            <ThreatBadge variant={badgeVariant(row.severity)} size="sm">{row.severity}</ThreatBadge>
                                        </td>
                                        <td data-label="Status" class="text-xs text-[#CBD5E1]">{formatStatus(row.status)}</td>
                                        <td data-label="Findings" class="font-mono text-xs tr-tabular">{row.findings_count}</td>
                                        <td data-label="Detected" class="text-xs text-[#98A2B3] tr-tabular">{formatDate(row.detected_at)}</td>
                                        <td data-label="Resolved" class="text-xs text-[#98A2B3] tr-tabular">{formatDate(row.resolved_at)}</td>
                                    </tr>
                                {/each}
                            </tbody>
                        </table>
                    </ResponsiveTable>
                {:else if loadedDataset === 'assets'}
                    <ResponsiveTable label="Monitored Assets Report">
                        <table>
                            <thead>
                                <tr>
                                    <th>Tag / Name</th>
                                    <th>Type</th>
                                    <th>Host / URL</th>
                                    <th>Criticality</th>
                                    <th>Status</th>
                                    <th>Scans</th>
                                    <th>Findings</th>
                                </tr>
                            </thead>
                            <tbody>
                                {#each records.data as row (row.id)}
                                    <tr>
                                        <td data-label="Tag / Name">
                                            <Link href={showAsset(row.id)} class="font-medium text-[#38BDF8] hover:underline">
                                                {row.name}
                                            </Link>
                                            <div class="font-mono text-[11px] text-[#98A2B3]">{row.asset_tag ?? 'No Tag'}</div>
                                        </td>
                                        <td data-label="Type" class="text-xs text-[#CBD5E1]">{row.asset_type_name ?? '—'}</td>
                                        <td data-label="Host / URL" class="max-w-xs truncate font-mono text-xs text-[#98A2B3]">
                                            {row.url ?? row.hostname ?? row.ip_address ?? '—'}
                                        </td>
                                        <td data-label="Criticality">
                                            <ThreatBadge variant={badgeVariant(row.criticality)} size="sm">{row.criticality}</ThreatBadge>
                                        </td>
                                        <td data-label="Status" class="text-xs text-[#98A2B3]">{formatStatus(row.status)}</td>
                                        <td data-label="Scans" class="font-mono text-xs tr-tabular">{row.scans_count}</td>
                                        <td data-label="Findings" class="font-mono text-xs tr-tabular">{row.findings_count}</td>
                                    </tr>
                                {/each}
                            </tbody>
                        </table>
                    </ResponsiveTable>
                {/if}

                <PaginationBar
                    from={records.from}
                    to={records.to}
                    total={records.total}
                    lastPage={records.last_page}
                    links={records.links}
                    itemLabel={dataset}
                />
            {/if}
        </div>
    {/if}
</div>

<style>
    .report-bar-grow {
        transform-origin: bottom;
        animation: trReportBarGrow 0.75s cubic-bezier(0.22, 0.7, 0.2, 1) backwards;
    }

    .report-bar-fill {
        transform-origin: left;
        animation: trReportBarFill 0.85s cubic-bezier(0.22, 0.7, 0.2, 1) backwards;
    }

    @keyframes trReportBarGrow {
        from {
            transform: scaleY(0);
        }
        to {
            transform: scaleY(1);
        }
    }

    @keyframes trReportBarFill {
        from {
            transform: scaleX(0);
        }
        to {
            transform: scaleX(1);
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .report-bar-grow,
        .report-bar-fill {
            animation: none;
        }
    }
</style>
