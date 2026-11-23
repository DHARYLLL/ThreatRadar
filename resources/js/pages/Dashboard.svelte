<script module lang="ts">
    import { dashboard } from "@/routes";

    export const layout = {
        breadcrumbs: [
            {
                title: "Platform",
                href: dashboard(),
            },
            {
                title: "Dashboard",
                href: dashboard(),
            },
        ],
    };
</script>

<script lang="ts">
    import { Link, page, router } from "@inertiajs/svelte";
    import ArrowRight from "@lucide/svelte/icons/arrow-right";
    import Flame from "@lucide/svelte/icons/flame";
    import Globe from "@lucide/svelte/icons/globe";
    import Search from "@lucide/svelte/icons/search";
    import Shield from "@lucide/svelte/icons/shield";
    import AppHead from "@/components/AppHead.svelte";
    import PageHeader from "@/components/threatradar/PageHeader.svelte";
    import ThreatBadge from "@/components/threatradar/ThreatBadge.svelte";
    import { Button } from "@/components/ui/button";
    import { can } from "@/lib/permissions";
    import { toUrl } from "@/lib/utils";
    import { home } from "@/routes";
    import {
        index as scansIndex,
        show as showScan,
        store as storeScan,
    } from "@/routes/scans";
    import {
        index as findingsIndex,
        show as showFinding,
    } from "@/routes/threats/findings";
    import {
        index as eventsIndex,
        show as showEvent,
    } from "@/routes/threats/events";
    import {
        index as incidentsIndex,
        show as showIncident,
    } from "@/routes/operations/incidents";

    const userPermissions = $derived(page.props.auth?.permissions ?? []);
    const canSubmitScan = $derived(can(userPermissions, "threats.manage"));

    let quickScanUrl = $state("");
    let isQuickScanning = $state(false);

    function handleDashboardQuickScan(e: SubmitEvent) {
        e.preventDefault();
        if (!quickScanUrl.trim() || isQuickScanning) return;
        isQuickScanning = true;
        router.post(
            storeScan.url(),
            { url: quickScanUrl, criticality: "medium" },
            {
                onFinish: () => {
                    isQuickScanning = false;
                },
            },
        );
    }

    interface CategoryCount {
        id: number;
        name: string;
        description: string | null;
        findings_count: number;
    }

    interface TrendPoint {
        date: string;
        label: string;
        count: number;
    }

    interface RecentEvent {
        id: number;
        event_type: string;
        external_event_id: string | null;
        occurred_at: string;
        source_name: string | null;
    }

    interface RecentFinding {
        id: number;
        finding_number: string;
        title: string;
        severity: "critical" | "high" | "medium" | "low";
        status: string;
        detected_at: string;
        category_name: string | null;
    }

    interface RecentIncident {
        id: number;
        incident_number: string;
        title: string;
        severity: "critical" | "high" | "medium" | "low";
        status: string;
        detected_at: string;
    }

    interface RecentScan {
        id: number;
        scan_number: string;
        normalized_url: string;
        domain: string;
        verdict: string;
        risk_score: number | null;
        findings_count: number;
        completed_at: string | null;
    }

    interface ThreatStats {
        total_scans?: number;
        total_events?: number;
        total_findings?: number;
        critical_findings?: number;
        high_findings?: number;
        medium_findings?: number;
        low_findings?: number;
        active_incidents?: number;
        total_assets?: number;
        total_roles?: number;
        total_permissions?: number;
        findings_by_category?: CategoryCount[];
        risk_distribution?: {
            critical: number;
            high: number;
            medium: number;
            low: number;
        };
        incident_status_overview?: {
            open: number;
            investigating: number;
            contained: number;
            remediating: number;
            resolved: number;
            closed: number;
        };
        event_trend?: TrendPoint[];
        recent_scans?: RecentScan[];
        recent_events?: RecentEvent[];
        recent_findings?: RecentFinding[];
        recent_incidents?: RecentIncident[];
    }

    let {
        stats = {},
    }: {
        stats?: ThreatStats;
    } = $props();

    const totalFindings = $derived(stats.total_findings ?? 0);
    const criticalAndHigh = $derived(
        (stats.critical_findings ?? 0) + (stats.high_findings ?? 0),
    );

    const trendPoints = $derived<TrendPoint[]>(
        stats.event_trend && stats.event_trend.length > 0
            ? stats.event_trend
            : [
                  { date: "", label: "D-6", count: 0 },
                  { date: "", label: "D-5", count: 0 },
                  { date: "", label: "D-4", count: 0 },
                  { date: "", label: "D-3", count: 0 },
                  { date: "", label: "D-2", count: 0 },
                  { date: "", label: "D-1", count: 0 },
                  { date: "", label: "Today", count: 0 },
              ],
    );

    const maxTrendCount = $derived(
        Math.max(1, ...trendPoints.map((pt) => pt.count)),
    );

    const severityTiers = $derived([
        {
            label: "Critical (80-100)",
            count: stats.critical_findings ?? 0,
            pct:
                totalFindings > 0
                    ? Math.round(
                          ((stats.critical_findings ?? 0) / totalFindings) *
                              100,
                      )
                    : 0,
            color: "#F43F5E",
        },
        {
            label: "High (60-79.99)",
            count: stats.high_findings ?? 0,
            pct:
                totalFindings > 0
                    ? Math.round(
                          ((stats.high_findings ?? 0) / totalFindings) * 100,
                      )
                    : 0,
            color: "#FB923C",
        },
        {
            label: "Medium (40-59.99)",
            count: stats.medium_findings ?? 0,
            pct:
                totalFindings > 0
                    ? Math.round(
                          ((stats.medium_findings ?? 0) / totalFindings) * 100,
                      )
                    : 0,
            color: "#FBBF24",
        },
        {
            label: "Low (0-39.99)",
            count: stats.low_findings ?? 0,
            pct:
                totalFindings > 0
                    ? Math.round(
                          ((stats.low_findings ?? 0) / totalFindings) * 100,
                      )
                    : 0,
            color: "#38BDF8",
        },
    ]);

    const incidentStages = $derived([
        {
            label: "Open",
            count: stats.incident_status_overview?.open ?? 0,
            tone: "text-[#FDA4AF]",
        },
        {
            label: "Investigating",
            count: stats.incident_status_overview?.investigating ?? 0,
            tone: "text-[#FDBA74]",
        },
        {
            label: "Contained",
            count: stats.incident_status_overview?.contained ?? 0,
            tone: "text-[#FDE68A]",
        },
        {
            label: "Remediating",
            count: stats.incident_status_overview?.remediating ?? 0,
            tone: "text-[#7DD3FC]",
        },
        {
            label: "Resolved",
            count: stats.incident_status_overview?.resolved ?? 0,
            tone: "text-[#6EE7B7]",
        },
        {
            label: "Closed",
            count: stats.incident_status_overview?.closed ?? 0,
            tone: "text-[#98A2B3]",
        },
    ]);

    function getVerdictVariant(
        v: string,
    ): "critical" | "high" | "medium" | "low" | "active" | "default" {
        const lower = String(v).toLowerCase();
        if (
            lower === "critical" ||
            lower === "high" ||
            lower === "medium" ||
            lower === "low"
        )
            return lower;
        if (lower === "safe") return "active";
        return "default";
    }

    function formatDate(iso: string | null): string {
        if (!iso) return "-";
        return new Date(iso).toLocaleDateString(undefined, {
            month: "short",
            day: "numeric",
            hour: "2-digit",
            minute: "2-digit",
        });
    }

    function formatStatus(s: string): string {
        return s.replaceAll("_", " ").replace(/\b\w/g, (c) => c.toUpperCase());
    }
</script>

<AppHead title="SOC Dashboard" />

<div class="tr-page">
    <PageHeader
        title="Security Operations Dashboard"
        description="Real-time posture across website scans, normalized threat findings, empirical risk distribution, and active incident response."
    >
        {#snippet actions()}
            <Link href={toUrl(home())}>
                <Button variant="secondary" size="sm">Public Portal</Button>
            </Link>
            <Link href={toUrl(scansIndex())}>
                <Button size="sm">
                    <Globe class="size-3.5" />
                    <span>Open Link Scanner</span>
                </Button>
            </Link>
        {/snippet}
    </PageHeader>

    <!-- Inline Quick URL Scan Strip -->
    {#if canSubmitScan}
        <form
            onsubmit={handleDashboardQuickScan}
            class="tr-panel p-4 flex flex-col sm:flex-row sm:items-center gap-3"
        >
            <div
                class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-[#98A2B3] shrink-0"
            >
                <Globe class="size-4 text-[#38BDF8]" />
                <span>Quick Scan</span>
            </div>
            <div class="relative flex-1">
                <Search
                    class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 size-4 text-[#6B7280]"
                />
                <label for="dashboard-scan-url" class="sr-only"
                    >Website URL to scan</label
                >
                <input
                    id="dashboard-scan-url"
                    type="text"
                    bind:value={quickScanUrl}
                    placeholder="Paste a website URL to run an immediate passive scan (e.g. https://example.com)..."
                    required
                    class="h-9 w-full rounded-lg border border-white/14 bg-[#07090F] pl-9 pr-3 font-mono text-sm text-[#F4F6FB] placeholder:text-[#6B7280] focus-visible:border-[#38BDF8] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#38BDF8]/25"
                />
            </div>
            <Button type="submit" disabled={isQuickScanning} class="shrink-0">
                <span>{isQuickScanning ? "Scanning..." : "Scan Website"}</span>
                <ArrowRight class="size-3.5" />
            </Button>
        </form>
    {/if}

    <!-- 6-Metric Operational Rail -->
    <section
        aria-label="Key operational metrics"
        class="tr-panel grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 divide-y md:divide-y-0 md:divide-x divide-white/[0.07] overflow-hidden"
    >
        <article class="p-4 sm:p-5 space-y-1">
            <div class="text-xs font-medium text-[#98A2B3]">Website Scans</div>
            <div class="font-mono text-2xl font-bold text-[#38BDF8] tr-tabular">
                {stats.total_scans ?? 0}
            </div>
            <div class="text-[11px] text-[#6B7280]">Automated URL audits</div>
        </article>
        <article class="p-4 sm:p-5 space-y-1">
            <div class="text-xs font-medium text-[#98A2B3]">
                Security Events
            </div>
            <div class="font-mono text-2xl font-bold text-[#F4F6FB] tr-tabular">
                {stats.total_events ?? 0}
            </div>
            <div class="text-[11px] text-[#6B7280]">Raw JSONB telemetry</div>
        </article>
        <article class="p-4 sm:p-5 space-y-1">
            <div class="text-xs font-medium text-[#98A2B3]">
                Threat Findings
            </div>
            <div class="font-mono text-2xl font-bold text-[#F4F6FB] tr-tabular">
                {stats.total_findings ?? 0}
            </div>
            <div class="text-[11px] text-[#6B7280]">Across 5 categories</div>
        </article>
        <article class="p-4 sm:p-5 space-y-1">
            <div class="text-xs font-medium text-[#98A2B3]">
                Critical &amp; High
            </div>
            <div class="font-mono text-2xl font-bold text-[#FDA4AF] tr-tabular">
                {criticalAndHigh}
            </div>
            <div class="text-[11px] text-[#6B7280]">Priority remediation</div>
        </article>
        <article class="p-4 sm:p-5 space-y-1">
            <div class="text-xs font-medium text-[#98A2B3]">
                Active Incidents
            </div>
            <div class="font-mono text-2xl font-bold text-[#FDBA74] tr-tabular">
                {stats.active_incidents ?? 0}
            </div>
            <div class="text-[11px] text-[#6B7280]">Open response queue</div>
        </article>
        <article class="p-4 sm:p-5 space-y-1">
            <div class="text-xs font-medium text-[#98A2B3]">
                Monitored Assets
            </div>
            <div class="font-mono text-2xl font-bold text-[#6EE7B7] tr-tabular">
                {stats.total_assets ?? 0}
            </div>
            <div class="text-[11px] text-[#6B7280]">Registered web targets</div>
        </article>
    </section>

    <!-- Primary Telemetry Grid -->
    <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
        <!-- 7-Day Telemetry Trend -->
        <section
            class="tr-panel p-5 lg:col-span-7 flex flex-col justify-between gap-5"
        >
            <div class="flex items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-semibold text-[#F4F6FB]">
                        7-Day Event Ingestion
                    </h2>
                    <p class="text-xs text-[#6B7280]">
                        Daily raw security events recorded by passive analyzers
                        and VirusTotal
                    </p>
                </div>
                <Link
                    href={toUrl(eventsIndex())}
                    class="text-xs font-medium text-[#38BDF8] hover:underline"
                >
                    View Events
                </Link>
            </div>

            <div class="grid grid-cols-7 items-end gap-2.5 h-44 pt-4">
                {#each trendPoints as pt, idx (pt.label)}
                    {@const heightPct = Math.max(
                        8,
                        Math.round((pt.count / maxTrendCount) * 100),
                    )}
                    <div
                        class="flex h-full flex-col items-center justify-end gap-2"
                    >
                        <span
                            class="font-mono text-[11px] text-[#98A2B3] tr-tabular"
                            >{pt.count}</span
                        >
                        <div
                            class="w-full flex-1 flex items-end rounded-md bg-white/[0.03] p-1"
                        >
                            <div
                                class="trend-bar w-full rounded-sm bg-gradient-to-t from-[#0066F5] to-[#38BDF8]"
                                style="height: {heightPct}%; animation-delay: {idx *
                                    65}ms;"
                            ></div>
                        </div>
                        <span class="text-[11px] text-[#6B7280]"
                            >{pt.label}</span
                        >
                    </div>
                {/each}
            </div>
        </section>

        <!-- Severity Breakdown -->
        <section
            class="tr-panel p-5 lg:col-span-5 flex flex-col justify-between gap-5"
        >
            <div class="flex items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-semibold text-[#F4F6FB]">
                        Findings by Severity
                    </h2>
                    <p class="text-xs text-[#6B7280]">
                        R = (0.40L + 0.40I + 0.20A) × 20
                    </p>
                </div>
                <Link
                    href={toUrl(findingsIndex())}
                    class="text-xs font-medium text-[#38BDF8] hover:underline"
                >
                    All Findings
                </Link>
            </div>

            <div class="space-y-4">
                {#each severityTiers as tier, idx (tier.label)}
                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-medium text-[#CBD5E1]"
                                >{tier.label}</span
                            >
                            <span class="font-mono text-[#98A2B3] tr-tabular">
                                <strong class="text-[#F4F6FB]"
                                    >{tier.count}</strong
                                >
                                ({tier.pct}%)
                            </span>
                        </div>
                        <div
                            class="h-2 w-full overflow-hidden rounded-full bg-white/[0.05]"
                        >
                            <div
                                class="severity-fill h-full rounded-full"
                                style="width: {tier.pct}%; background-color: {tier.color}; animation-delay: {120 +
                                    idx * 80}ms;"
                            ></div>
                        </div>
                    </div>
                {/each}
            </div>

            <!-- Incident Lifecycle Summary -->
            <div class="border-t border-white/[0.08] pt-4">
                <div class="mb-2.5 flex items-center justify-between text-xs">
                    <span class="font-medium text-[#98A2B3]"
                        >Incident Lifecycle</span
                    >
                    <Link
                        href={toUrl(incidentsIndex())}
                        class="text-[#38BDF8] hover:underline">Manage</Link
                    >
                </div>
                <div class="grid grid-cols-3 gap-2">
                    {#each incidentStages as st (st.label)}
                        <div
                            class="rounded-lg border border-white/[0.06] bg-[#090D16] px-2.5 py-2 flex items-center justify-between"
                        >
                            <span class="text-[11px] text-[#98A2B3] truncate"
                                >{st.label}</span
                            >
                            <span
                                class="font-mono text-xs font-bold tr-tabular {st.tone}"
                                >{st.count}</span
                            >
                        </div>
                    {/each}
                </div>
            </div>
        </section>
    </div>

    <!-- Recent Website Scans & Recent Threat Findings -->
    <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
        <!-- Recent Website Scans -->
        <section class="tr-panel overflow-hidden flex flex-col">
            <div
                class="flex items-center justify-between border-b border-white/[0.08] px-5 py-3.5"
            >
                <div class="flex items-center gap-2">
                    <Globe class="size-4 text-[#38BDF8]" />
                    <h2 class="text-sm font-semibold text-[#F4F6FB]">
                        Recent Website Scans
                    </h2>
                </div>
                <Link
                    href={toUrl(scansIndex())}
                    class="text-xs font-medium text-[#38BDF8] hover:underline"
                >
                    View all
                </Link>
            </div>

            {#if stats.recent_scans && stats.recent_scans.length > 0}
                <div class="divide-y divide-white/[0.06]">
                    {#each stats.recent_scans as s (s.id)}
                        <Link
                            href={showScan({ scan: s.id })}
                            class="flex items-center justify-between gap-3 px-5 py-3 transition-colors hover:bg-[#38BDF8]/[0.04]"
                        >
                            <div class="min-w-0 space-y-0.5">
                                <div class="flex items-center gap-2">
                                    <span
                                        class="font-mono text-xs font-semibold text-[#38BDF8]"
                                        >{s.scan_number}</span
                                    >
                                    <span
                                        class="truncate text-sm font-medium text-[#F4F6FB]"
                                        >{s.domain}</span
                                    >
                                </div>
                                <div class="text-xs text-[#6B7280] tr-tabular">
                                    {s.findings_count} finding(s) · {formatDate(
                                        s.completed_at,
                                    )}
                                </div>
                            </div>
                            <div class="flex shrink-0 items-center gap-2.5">
                                <span
                                    class="font-mono text-xs font-semibold text-[#CBD5E1] tr-tabular"
                                >
                                    {s.risk_score !== null
                                        ? Number(s.risk_score).toFixed(0)
                                        : "-"}
                                </span>
                                <ThreatBadge
                                    variant={getVerdictVariant(s.verdict)}
                                    size="sm"
                                >
                                    {s.verdict}
                                </ThreatBadge>
                            </div>
                        </Link>
                    {/each}
                </div>
            {:else}
                <div class="p-8 text-center text-sm text-[#6B7280]">
                    No website scans recorded yet. Submit a URL above to run
                    your first scan.
                </div>
            {/if}
        </section>

        <!-- Recent Threat Findings -->
        <section class="tr-panel overflow-hidden flex flex-col">
            <div
                class="flex items-center justify-between border-b border-white/[0.08] px-5 py-3.5"
            >
                <div class="flex items-center gap-2">
                    <Shield class="size-4 text-[#38BDF8]" />
                    <h2 class="text-sm font-semibold text-[#F4F6FB]">
                        Recent Threat Findings
                    </h2>
                </div>
                <Link
                    href={toUrl(findingsIndex())}
                    class="text-xs font-medium text-[#38BDF8] hover:underline"
                >
                    View all
                </Link>
            </div>

            {#if stats.recent_findings && stats.recent_findings.length > 0}
                <div class="divide-y divide-white/[0.06]">
                    {#each stats.recent_findings as f (f.id)}
                        <Link
                            href={showFinding(f.id)}
                            class="flex items-center justify-between gap-3 px-5 py-3 transition-colors hover:bg-[#38BDF8]/[0.04]"
                        >
                            <div class="min-w-0 space-y-0.5">
                                <div class="flex items-center gap-2">
                                    <span
                                        class="font-mono text-xs font-semibold text-[#98A2B3]"
                                        >{f.finding_number}</span
                                    >
                                    <span
                                        class="truncate text-sm font-medium text-[#F4F6FB]"
                                        >{f.title}</span
                                    >
                                </div>
                                <div class="text-xs text-[#6B7280]">
                                    {f.category_name ?? "General"} · {formatStatus(
                                        f.status,
                                    )} · {formatDate(f.detected_at)}
                                </div>
                            </div>
                            <ThreatBadge
                                variant={f.severity}
                                size="sm"
                                class="shrink-0"
                            >
                                {f.severity}
                            </ThreatBadge>
                        </Link>
                    {/each}
                </div>
            {:else}
                <div class="p-8 text-center text-sm text-[#6B7280]">
                    No threat findings detected yet.
                </div>
            {/if}
        </section>
    </div>

    <!-- Bottom Row: Threat Categories & Recent Incidents -->
    <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
        <section class="tr-panel overflow-hidden">
            <div class="border-b border-white/[0.08] px-5 py-3.5">
                <h2 class="text-sm font-semibold text-[#F4F6FB]">
                    Threat Category Coverage
                </h2>
            </div>
            <div class="divide-y divide-white/[0.06]">
                {#each stats.findings_by_category ?? [] as cat (cat.id)}
                    <div
                        class="flex items-center justify-between gap-4 px-5 py-3"
                    >
                        <div class="min-w-0">
                            <div class="text-sm font-medium text-[#F4F6FB]">
                                {cat.name}
                            </div>
                            {#if cat.description}
                                <div class="truncate text-xs text-[#6B7280]">
                                    {cat.description}
                                </div>
                            {/if}
                        </div>
                        <span
                            class="font-mono text-sm font-semibold text-[#38BDF8] tr-tabular"
                        >
                            {cat.findings_count}
                        </span>
                    </div>
                {/each}
            </div>
        </section>

        <section class="tr-panel overflow-hidden">
            <div
                class="flex items-center justify-between border-b border-white/[0.08] px-5 py-3.5"
            >
                <div class="flex items-center gap-2">
                    <Flame class="size-4 text-[#FB923C]" />
                    <h2 class="text-sm font-semibold text-[#F4F6FB]">
                        Recent Incidents
                    </h2>
                </div>
                <Link
                    href={toUrl(incidentsIndex())}
                    class="text-xs font-medium text-[#38BDF8] hover:underline"
                >
                    View all
                </Link>
            </div>

            {#if stats.recent_incidents && stats.recent_incidents.length > 0}
                <div class="divide-y divide-white/[0.06]">
                    {#each stats.recent_incidents as inc (inc.id)}
                        <Link
                            href={showIncident(inc.id)}
                            class="flex items-center justify-between gap-3 px-5 py-3 transition-colors hover:bg-[#38BDF8]/[0.04]"
                        >
                            <div class="min-w-0 space-y-0.5">
                                <div class="flex items-center gap-2">
                                    <span
                                        class="font-mono text-xs font-semibold text-[#FB923C]"
                                        >{inc.incident_number}</span
                                    >
                                    <span
                                        class="truncate text-sm font-medium text-[#F4F6FB]"
                                        >{inc.title}</span
                                    >
                                </div>
                                <div class="text-xs text-[#6B7280]">
                                    {formatStatus(inc.status)} · {formatDate(
                                        inc.detected_at,
                                    )}
                                </div>
                            </div>
                            <ThreatBadge
                                variant={inc.severity}
                                size="sm"
                                class="shrink-0"
                            >
                                {inc.severity}
                            </ThreatBadge>
                        </Link>
                    {/each}
                </div>
            {:else}
                <div class="p-8 text-center text-sm text-[#6B7280]">
                    No active incidents recorded. Escalate findings from a scan
                    report when coordinated response is required.
                </div>
            {/if}
        </section>
    </div>
</div>

<style>
    .trend-bar {
        transform-origin: bottom;
        animation: trBarGrow 0.75s cubic-bezier(0.22, 0.7, 0.2, 1) backwards;
    }

    .severity-fill {
        transform-origin: left;
        animation: trBarFill 0.85s cubic-bezier(0.22, 0.7, 0.2, 1) backwards;
    }

    @keyframes trBarGrow {
        from {
            transform: scaleY(0);
        }
        to {
            transform: scaleY(1);
        }
    }

    @keyframes trBarFill {
        from {
            transform: scaleX(0);
        }
        to {
            transform: scaleX(1);
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .trend-bar,
        .severity-fill {
            animation: none;
        }
    }
</style>
