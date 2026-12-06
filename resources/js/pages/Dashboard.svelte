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
    import BentoTile from "@/components/threatradar/BentoTile.svelte";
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
    const totalTrendEvents = $derived(
        trendPoints.reduce((sum, pt) => sum + pt.count, 0),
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
            tone: "text-[var(--tr-signal-critical)]",
        },
        {
            label: "Investigating",
            count: stats.incident_status_overview?.investigating ?? 0,
            tone: "text-[var(--tr-signal-high)]",
        },
        {
            label: "Contained",
            count: stats.incident_status_overview?.contained ?? 0,
            tone: "text-[var(--tr-signal-medium)]",
        },
        {
            label: "Remediating",
            count: stats.incident_status_overview?.remediating ?? 0,
            tone: "text-[var(--tr-signal-low)]",
        },
        {
            label: "Resolved",
            count: stats.incident_status_overview?.resolved ?? 0,
            tone: "text-[var(--tr-signal-safe)]",
        },
        {
            label: "Closed",
            count: stats.incident_status_overview?.closed ?? 0,
            tone: "text-muted-foreground",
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

    <!-- Tactical Command Strip: Inline Quick URL Scan -->
    {#if canSubmitScan}
        <form
            onsubmit={handleDashboardQuickScan}
            class="tr-command-bar p-3.5 sm:p-4 flex flex-col sm:flex-row sm:items-center gap-3"
        >
            <div
                class="flex items-center gap-2 text-xs font-medium text-muted-foreground shrink-0"
            >
                <Globe class="size-4 text-primary" />
                <span>Quick Scan</span>
            </div>
            <div class="relative flex-1 min-w-0">
                <Search
                    class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 size-4 text-muted-foreground"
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
                    class="h-9 w-full rounded-lg border border-input bg-[var(--tr-input-bg)] pl-9 pr-3 font-mono text-sm text-foreground placeholder:text-muted-foreground focus-visible:border-ring focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25"
                />
            </div>
            <Button type="submit" disabled={isQuickScanning} class="shrink-0">
                <span>{isQuickScanning ? "Scanning..." : "Scan Website"}</span>
                <ArrowRight class="size-3.5" />
            </Button>
        </form>
    {/if}

    <!-- Row 1: Modular Bento Posture, Ingestion & Severity -->
    <div class="tr-bento">
        <!-- Core Operational Posture Cluster (5 cols) -->
        <BentoTile
            title="Operational Posture"
            subtitle="Live counts across automated SOC telemetry"
            class="col-span-12 lg:col-span-5"
            bodyClass="p-0 flex flex-col"
        >
            {#snippet headerAction()}
                <span class="tr-micro-label">Live</span>
            {/snippet}

            <div class="grid grid-cols-2 divide-x divide-y divide-border flex-1">
                <div class="p-5 space-y-1">
                    <div class="text-xs font-medium text-muted-foreground">
                        Website Scans
                    </div>
                    <div class="tr-kpi-value text-2xl text-foreground">
                        {stats.total_scans ?? 0}
                    </div>
                    <div class="text-[11px] text-muted-foreground">
                        Automated URL audits
                    </div>
                </div>
                <div class="p-5 space-y-1">
                    <div class="text-xs font-medium text-muted-foreground">
                        Critical &amp; High
                    </div>
                    <div
                        class="tr-kpi-value text-2xl {criticalAndHigh > 0
                            ? 'text-[var(--tr-signal-critical)]'
                            : 'text-foreground'}"
                    >
                        {criticalAndHigh}
                    </div>
                    <div class="text-[11px] text-muted-foreground">
                        Priority remediation
                    </div>
                </div>
                <div class="p-5 space-y-1">
                    <div class="text-xs font-medium text-muted-foreground">
                        Active Incidents
                    </div>
                    <div
                        class="tr-kpi-value text-2xl {(stats.active_incidents ?? 0) > 0
                            ? 'text-[var(--tr-signal-high)]'
                            : 'text-foreground'}"
                    >
                        {stats.active_incidents ?? 0}
                    </div>
                    <div class="text-[11px] text-muted-foreground">
                        Open response queue
                    </div>
                </div>
                <div class="p-5 space-y-1">
                    <div class="text-xs font-medium text-muted-foreground">
                        Monitored Assets
                    </div>
                    <div class="tr-kpi-value text-2xl text-foreground">
                        {stats.total_assets ?? 0}
                    </div>
                    <div class="text-[11px] text-muted-foreground">
                        Registered web targets
                    </div>
                </div>
            </div>

            {#snippet footer()}
                <div class="flex flex-wrap items-center justify-between gap-3 text-xs text-muted-foreground tr-tabular">
                    <span>
                        Security Events:
                        <strong class="font-mono font-semibold text-foreground">{stats.total_events ?? 0}</strong>
                    </span>
                    <span>
                        Threat Findings:
                        <strong class="font-mono font-semibold text-foreground">{stats.total_findings ?? 0}</strong>
                    </span>
                </div>
            {/snippet}
        </BentoTile>

        <!-- 7-Day Event Ingestion (4 cols) -->
        <BentoTile
            title="7-Day Event Ingestion"
            subtitle="Passive analyzers & VirusTotal"
            class="col-span-12 md:col-span-6 lg:col-span-4"
            bodyClass="p-5 flex flex-col justify-end"
        >
            {#snippet headerAction()}
                <Link
                    href={toUrl(eventsIndex())}
                    class="text-xs font-medium text-primary hover:underline"
                >
                    View Events
                </Link>
            {/snippet}

            <div class="grid grid-cols-7 items-end gap-2 h-44 pt-2">
                {#each trendPoints as pt, idx (pt.label)}
                    {@const heightPct = Math.max(
                        8,
                        Math.round((pt.count / maxTrendCount) * 100),
                    )}
                    <div
                        class="flex h-full flex-col items-center justify-end gap-1.5"
                    >
                        <span
                            class="font-mono text-[11px] text-muted-foreground tr-tabular"
                            >{pt.count}</span
                        >
                        <div
                            class="w-full flex-1 flex items-end rounded-md bg-[var(--tr-surface-subtle)] p-1"
                        >
                            <div
                                class="trend-bar w-full rounded-sm bg-primary/85 transition-[height] duration-200 hover:bg-primary"
                                style="height: {heightPct}%; animation-delay: {idx * 65}ms;"
                            ></div>
                        </div>
                        <span class="text-[11px] text-muted-foreground"
                            >{pt.label}</span
                        >
                    </div>
                {/each}
            </div>

            {#snippet footer()}
                <div class="flex items-center justify-between text-xs text-muted-foreground tr-tabular">
                    <span>7-Day Total</span>
                    <span class="font-mono font-semibold text-foreground">{totalTrendEvents} events</span>
                </div>
            {/snippet}
        </BentoTile>

        <!-- Findings by Severity (3 cols) -->
        <BentoTile
            title="Findings by Severity"
            subtitle="Distribution across tiers"
            class="col-span-12 md:col-span-6 lg:col-span-3"
            bodyClass="p-5 flex flex-col justify-center"
        >
            {#snippet headerAction()}
                <Link
                    href={toUrl(findingsIndex())}
                    class="text-xs font-medium text-primary hover:underline"
                >
                    All
                </Link>
            {/snippet}

            <div class="space-y-4">
                {#each severityTiers as tier, idx (tier.label)}
                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between gap-2 text-xs">
                            <span class="font-medium text-foreground truncate"
                                >{tier.label.split(' ')[0]}</span
                            >
                            <span class="font-mono text-muted-foreground tr-tabular shrink-0">
                                <strong class="text-foreground">{tier.count}</strong>
                                ({tier.pct}%)
                            </span>
                        </div>
                        <div
                            class="h-1.5 w-full overflow-hidden rounded-full bg-muted"
                        >
                            <div
                                class="severity-fill h-full rounded-full transition-[width] duration-200"
                                style="width: {tier.pct}%; background-color: {tier.color}; animation-delay: {120 + idx * 80}ms;"
                            ></div>
                        </div>
                    </div>
                {/each}
            </div>

            {#snippet footer()}
                <div class="font-mono text-[11px] text-muted-foreground">
                    R = (0.40L + 0.40I + 0.20A) × 20
                </div>
            {/snippet}
        </BentoTile>
    </div>

    <!-- Row 2: Recent Scans (7 cols) & Incident Lifecycle + Coverage (5 cols) -->
    <div class="tr-bento">
        <BentoTile
            title="Recent Website Scans"
            class="col-span-12 lg:col-span-7"
            bodyClass="p-0"
        >
            {#snippet headerAction()}
                <Link
                    href={toUrl(scansIndex())}
                    class="text-xs font-medium text-primary hover:underline"
                >
                    View all
                </Link>
            {/snippet}

            {#if stats.recent_scans && stats.recent_scans.length > 0}
                <div class="divide-y divide-border">
                    {#each stats.recent_scans as s (s.id)}
                        <Link
                            href={showScan({ scan: s.id })}
                            class="flex items-center justify-between gap-3 px-5 py-3.5 transition-colors hover:bg-[var(--tr-row-hover)]"
                        >
                            <div class="min-w-0 space-y-0.5">
                                <div class="flex items-center gap-2">
                                    <span
                                        class="font-mono text-xs font-semibold text-primary shrink-0"
                                        >{s.scan_number}</span
                                    >
                                    <span
                                        class="truncate text-sm font-medium text-foreground"
                                        >{s.domain}</span
                                    >
                                </div>
                                <div class="text-xs text-muted-foreground tr-tabular">
                                    {s.findings_count} finding(s) · {formatDate(
                                        s.completed_at,
                                    )}
                                </div>
                            </div>
                            <div class="flex shrink-0 items-center gap-2.5">
                                <span
                                    class="font-mono text-xs font-semibold text-foreground tr-tabular"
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
                <div class="p-8 text-center text-sm text-muted-foreground">
                    No website scans recorded yet. Submit a URL above to run
                    your first scan.
                </div>
            {/if}
        </BentoTile>

        <BentoTile
            title="Incident Lifecycle & Coverage"
            class="col-span-12 lg:col-span-5"
            bodyClass="p-0 flex flex-col"
        >
            {#snippet headerAction()}
                <Link
                    href={toUrl(incidentsIndex())}
                    class="text-xs font-medium text-primary hover:underline"
                >
                    Manage
                </Link>
            {/snippet}

            <div class="grid grid-cols-3 divide-x divide-y divide-border">
                {#each incidentStages as st (st.label)}
                    <div class="px-4 py-3 flex items-center justify-between gap-2">
                        <span class="text-xs text-muted-foreground truncate"
                            >{st.label}</span
                        >
                        <span
                            class="font-mono text-xs font-bold tr-tabular {st.tone}"
                            >{st.count}</span
                        >
                    </div>
                {/each}
            </div>

            <div class="border-t border-border bg-[var(--tr-surface-subtle)] px-5 py-2.5 text-xs font-medium text-muted-foreground">
                Threat Category Coverage
            </div>

            <div class="divide-y divide-border">
                {#each stats.findings_by_category ?? [] as cat (cat.id)}
                    <div
                        class="flex items-center justify-between gap-4 px-5 py-2.5"
                    >
                        <div class="min-w-0">
                            <div class="text-sm font-medium text-foreground truncate">
                                {cat.name}
                            </div>
                            {#if cat.description}
                                <div class="truncate text-xs text-muted-foreground">
                                    {cat.description}
                                </div>
                            {/if}
                        </div>
                        <span
                            class="font-mono text-sm font-semibold text-foreground tr-tabular shrink-0"
                        >
                            {cat.findings_count}
                        </span>
                    </div>
                {/each}
            </div>
        </BentoTile>
    </div>

    <!-- Row 3: Recent Threat Findings & Recent Incidents -->
    <div class="tr-bento">
        <BentoTile
            title="Recent Threat Findings"
            class="col-span-12 lg:col-span-6"
            bodyClass="p-0"
        >
            {#snippet headerAction()}
                <Link
                    href={toUrl(findingsIndex())}
                    class="text-xs font-medium text-primary hover:underline"
                >
                    View all
                </Link>
            {/snippet}

            {#if stats.recent_findings && stats.recent_findings.length > 0}
                <div class="divide-y divide-border">
                    {#each stats.recent_findings as f (f.id)}
                        <Link
                            href={showFinding(f.id)}
                            class="flex items-center justify-between gap-3 px-5 py-3.5 transition-colors hover:bg-[var(--tr-row-hover)]"
                        >
                            <div class="min-w-0 space-y-0.5">
                                <div class="flex items-center gap-2">
                                    <span
                                        class="font-mono text-xs font-semibold text-muted-foreground shrink-0"
                                        >{f.finding_number}</span
                                    >
                                    <span
                                        class="truncate text-sm font-medium text-foreground"
                                        >{f.title}</span
                                    >
                                </div>
                                <div class="text-xs text-muted-foreground">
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
                <div class="p-8 text-center text-sm text-muted-foreground">
                    No threat findings detected yet.
                </div>
            {/if}
        </BentoTile>

        <BentoTile
            title="Recent Incidents"
            class="col-span-12 lg:col-span-6"
            bodyClass="p-0"
        >
            {#snippet headerAction()}
                <Link
                    href={toUrl(incidentsIndex())}
                    class="text-xs font-medium text-primary hover:underline"
                >
                    View all
                </Link>
            {/snippet}

            {#if stats.recent_incidents && stats.recent_incidents.length > 0}
                <div class="divide-y divide-border">
                    {#each stats.recent_incidents as inc (inc.id)}
                        <Link
                            href={showIncident(inc.id)}
                            class="flex items-center justify-between gap-3 px-5 py-3.5 transition-colors hover:bg-[var(--tr-row-hover)]"
                        >
                            <div class="min-w-0 space-y-0.5">
                                <div class="flex items-center gap-2">
                                    <span
                                        class="font-mono text-xs font-semibold text-[var(--tr-signal-high)] shrink-0"
                                        >{inc.incident_number}</span
                                    >
                                    <span
                                        class="truncate text-sm font-medium text-foreground"
                                        >{inc.title}</span
                                    >
                                </div>
                                <div class="text-xs text-muted-foreground">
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
                <div class="p-8 text-center text-sm text-muted-foreground">
                    No active incidents recorded. Escalate findings from a scan
                    report when coordinated response is required.
                </div>
            {/if}
        </BentoTile>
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
