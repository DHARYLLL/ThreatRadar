<script module lang="ts">
    import { dashboard } from '@/routes';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Security Operations',
                href: dashboard(),
            },
            {
                title: 'Command Center',
                href: dashboard(),
            },
        ],
    };
</script>

<script lang="ts">
    import { Link, router } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import PlanetCanvas from '@/components/threatradar/PlanetCanvas.svelte';
    import ThreatBadge from '@/components/threatradar/ThreatBadge.svelte';
    import { toUrl } from '@/lib/utils';
    import { home } from '@/routes';
    import { index as scansIndex, store as storeScan } from '@/routes/scans';

    let quickScanUrl = $state('');
    let isQuickScanning = $state(false);

    function handleDashboardQuickScan(e: SubmitEvent) {
        e.preventDefault();
        if (!quickScanUrl.trim() || isQuickScanning) return;
        isQuickScanning = true;
        router.post(
            storeScan.url(),
            { url: quickScanUrl, criticality: 'medium' },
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
        severity: 'critical' | 'high' | 'medium' | 'low';
        status: string;
        detected_at: string;
        category_name: string | null;
    }

    interface RecentIncident {
        id: number;
        incident_number: string;
        title: string;
        severity: 'critical' | 'high' | 'medium' | 'low';
        status: string;
        detected_at: string;
    }

    interface ThreatStats {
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
                  { date: '', label: 'D-6', count: 0 },
                  { date: '', label: 'D-5', count: 0 },
                  { date: '', label: 'D-4', count: 0 },
                  { date: '', label: 'D-3', count: 0 },
                  { date: '', label: 'D-2', count: 0 },
                  { date: '', label: 'D-1', count: 0 },
                  { date: '', label: 'Today', count: 0 },
              ],
    );

    const maxTrendCount = $derived(
        Math.max(1, ...trendPoints.map((pt) => pt.count)),
    );

    const severityTiers = $derived([
        {
            label: 'Critical (80–100)',
            count: stats.critical_findings ?? 0,
            pct:
                totalFindings > 0
                    ? `${Math.round(((stats.critical_findings ?? 0) / totalFindings) * 100)}%`
                    : '0%',
            color: '#ef4444',
        },
        {
            label: 'High (60–79.99)',
            count: stats.high_findings ?? 0,
            pct:
                totalFindings > 0
                    ? `${Math.round(((stats.high_findings ?? 0) / totalFindings) * 100)}%`
                    : '0%',
            color: '#f97316',
        },
        {
            label: 'Medium (40–59.99)',
            count: stats.medium_findings ?? 0,
            pct:
                totalFindings > 0
                    ? `${Math.round(((stats.medium_findings ?? 0) / totalFindings) * 100)}%`
                    : '0%',
            color: '#f59e0b',
        },
        {
            label: 'Low (20–39.99)',
            count: stats.low_findings ?? 0,
            pct:
                totalFindings > 0
                    ? `${Math.round(((stats.low_findings ?? 0) / totalFindings) * 100)}%`
                    : '0%',
            color: '#38bdf8',
        },
    ]);

    const categoryLabels: Record<string, string> = {
        phishing: 'Phishing',
        malware: 'Malware',
        brute_force: 'Brute Force',
        vulnerability: 'Vulnerabilities',
        data_exposure: 'Data Exposure',
    };

    const categories = $derived(
        stats.findings_by_category && stats.findings_by_category.length > 0
            ? stats.findings_by_category
            : [
                  { id: 1, name: 'phishing', description: 'Deceptive messaging & credential harvesting.', findings_count: 0 },
                  { id: 2, name: 'malware', description: 'Ransomware, trojans, and hostile binaries.', findings_count: 0 },
                  { id: 3, name: 'brute_force', description: 'Credential stuffing & authentication bursts.', findings_count: 0 },
                  { id: 4, name: 'vulnerability', description: 'Known CVEs & unpatched exposures.', findings_count: 0 },
                  { id: 5, name: 'data_exposure', description: 'Leaked secrets & exposed endpoints.', findings_count: 0 },
              ],
    );

    const riskDistribution = $derived([
        { label: 'Critical', count: stats.risk_distribution?.critical ?? 0, color: '#ef4444' },
        { label: 'High', count: stats.risk_distribution?.high ?? 0, color: '#f97316' },
        { label: 'Medium', count: stats.risk_distribution?.medium ?? 0, color: '#f59e0b' },
        { label: 'Low', count: stats.risk_distribution?.low ?? 0, color: '#38bdf8' },
    ]);

    const incidentStatuses = $derived([
        { label: 'Open', count: stats.incident_status_overview?.open ?? 0 },
        { label: 'Investigating', count: stats.incident_status_overview?.investigating ?? 0 },
        { label: 'Contained', count: stats.incident_status_overview?.contained ?? 0 },
        { label: 'Remediating', count: stats.incident_status_overview?.remediating ?? 0 },
        { label: 'Resolved', count: stats.incident_status_overview?.resolved ?? 0 },
        { label: 'Closed', count: stats.incident_status_overview?.closed ?? 0 },
    ]);

    function formatDate(iso: string): string {
        if (!iso) return '—';
        const d = new Date(iso);
        return Number.isNaN(d.getTime())
            ? iso
            : d.toLocaleString(undefined, {
                  month: 'short',
                  day: 'numeric',
                  hour: '2-digit',
                  minute: '2-digit',
              });
    }
</script>

<AppHead title="ThreatRadar — SOC Command Center" />

<div class="soc-shell">
    <PlanetCanvas />

    <div class="soc-page">
        <!-- Top Hero / Live Telemetry Showcase -->
        <section class="soc-showcase">
            <div class="showcase-copy">
                <span class="eyebrow">SOC Command Center · PostgreSQL 18.7</span>
                <h1>
                    Real-time threat altitude,<br /><em>deterministic</em> control
                </h1>
                <p>
                    Live situational overview derived strictly from stored PostgreSQL records.
                    Threat findings are prioritized via
                    <strong>R = (0.40L + 0.40I + 0.20A) × 20</strong> across five core categories.
                </p>
                <div class="hero-actions">
                    <Link href={toUrl(scansIndex())} class="btn btn-primary">
                        <span>Open Link Scanner</span>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M5 12h14" />
                            <path d="m12 5 7 7-7 7" />
                        </svg>
                    </Link>
                    <a href="#activity" class="btn btn-outline">Inspect Live Activity</a>
                    <Link href={toUrl(home())} class="btn btn-outline">Public Portal</Link>
                </div>

                <form
                    onsubmit={handleDashboardQuickScan}
                    style="margin-top: 1.25rem; display: flex; gap: 0.6rem; flex-wrap: wrap; max-width: 560px;"
                >
                    <input
                        type="text"
                        bind:value={quickScanUrl}
                        placeholder="Quick scan a website URL (e.g. https://example.com)..."
                        required
                        style="flex: 1; min-width: 220px; height: 2.65rem; padding: 0 1rem; border-radius: 999px; background: rgba(4, 6, 15, 0.72); border: 1px solid rgba(93, 240, 168, 0.35); color: #f3f6ff; font-size: 0.875rem; outline: none;"
                    />
                    <button
                        type="submit"
                        class="btn btn-primary"
                        disabled={isQuickScanning}
                        style="height: 2.65rem; cursor: pointer;"
                    >
                        <span>{isQuickScanning ? 'Scanning...' : 'Scan Now'}</span>
                    </button>
                </form>
            </div>

            <!-- Glassmorphic Telemetry Panel: 7-Day Event Trend + Findings by Severity -->
            <div class="dashboard">
                <div class="dash-top">
                    <span class="dash-title">7-Day Security-Event Trend &amp; Severity</span>
                    <span class="dash-live">
                        <span class="dash-dot"></span>
                        Live DB Query
                    </span>
                </div>

                <div class="dash-bars">
                    {#each trendPoints as pt, idx (pt.label + idx)}
                        <div class="dash-bar-col" title={`${pt.label}: ${pt.count} event(s)`}>
                            <span class="dash-bar-count">{pt.count}</span>
                            <div class="dash-bar-track">
                                <div
                                    class="dash-bar"
                                    style="height:{pt.count > 0 ? Math.max(12, Math.round((pt.count / maxTrendCount) * 100)) : 4}%; opacity:{pt.count > 0 ? 1 : 0.28}"
                                ></div>
                            </div>
                            <span class="dash-bar-day">{pt.label}</span>
                        </div>
                    {/each}
                </div>

                <div class="dash-rows">
                    {#each severityTiers as row (row.label)}
                        <div class="dash-row">
                            <span class="dash-label">{row.label} ({row.count})</span>
                            <div class="dash-track">
                                <div
                                    class="dash-fill"
                                    style="width:{row.pct}; background:linear-gradient(90deg, {row.color}, #5df0a8)"
                                ></div>
                            </div>
                        </div>
                    {/each}
                </div>
            </div>
        </section>

        <!-- 5 Core Metric Counters -->
        <section class="stats-5">
            <div class="stat">
                <div class="stat-value">{stats.total_events ?? 0}</div>
                <div class="stat-label">Total security events</div>
            </div>
            <div class="stat">
                <div class="stat-value">{stats.total_findings ?? 0}</div>
                <div class="stat-label">Total threat findings</div>
            </div>
            <div class="stat">
                <div class="stat-value stat-value-warn">{criticalAndHigh}</div>
                <div class="stat-label">Critical &amp; high-risk findings</div>
            </div>
            <div class="stat">
                <div class="stat-value">{stats.active_incidents ?? 0}</div>
                <div class="stat-label">Active incidents</div>
            </div>
            <div class="stat">
                <div class="stat-value">{stats.total_assets ?? 0}</div>
                <div class="stat-label">Managed assets</div>
            </div>
        </section>

        <!-- Findings by Category, Risk Distribution & Incident Status Overview -->
        <section class="matrix-grid">
            <!-- Findings by Category -->
            <div class="card">
                <div class="panel-head">
                    <h3>Findings by Category</h3>
                    <span class="pill-tag">{categories.length} Categories</span>
                </div>
                <div class="list-rows">
                    {#each categories as cat (cat.id)}
                        <div class="list-row">
                            <div>
                                <div class="row-title">{categoryLabels[cat.name] ?? cat.name}</div>
                                <div class="row-sub">{cat.description ?? ''}</div>
                            </div>
                            <span class="row-count">{cat.findings_count}</span>
                        </div>
                    {/each}
                </div>
            </div>

            <!-- Risk Distribution & Incident Status Overview -->
            <div class="stack-col">
                <div class="card">
                    <div class="panel-head">
                        <h3>Risk Distribution</h3>
                        <span class="pill-tag">R = (0.4L + 0.4I + 0.2A) × 20</span>
                    </div>
                    <div class="mini-grid-4">
                        {#each riskDistribution as r (r.label)}
                            <div class="mini-tile">
                                <span class="mini-dot" style="background:{r.color}"></span>
                                <span class="mini-num">{r.count}</span>
                                <span class="mini-lbl">{r.label}</span>
                            </div>
                        {/each}
                    </div>
                </div>

                <div class="card">
                    <div class="panel-head">
                        <h3>Incident Status Overview</h3>
                        <span class="pill-tag">
                            {stats.total_roles ?? 4} Roles · {stats.total_permissions ?? 19} Perms
                        </span>
                    </div>
                    <div class="mini-grid-3">
                        {#each incidentStatuses as st (st.label)}
                            <div class="status-pill">
                                <span class="status-name">{st.label}</span>
                                <span class="status-val">{st.count}</span>
                            </div>
                        {/each}
                    </div>
                </div>
            </div>
        </section>

        <!-- Recent Events, Recent Findings & Recent Incident Activity -->
        <section class="activity-grid" id="activity">
            <div class="card">
                <div class="panel-head">
                    <h3>Recent Security Events</h3>
                    <span class="pill-tag">{stats.recent_events?.length ?? 0}</span>
                </div>
                {#if stats.recent_events && stats.recent_events.length > 0}
                    <div class="feed-list">
                        {#each stats.recent_events as ev (ev.id)}
                            <div class="feed-item">
                                <div class="feed-title">{ev.event_type}</div>
                                <div class="feed-meta">
                                    <span>{ev.source_name ?? 'Manual / Internal'}</span>
                                    <span>{formatDate(ev.occurred_at)}</span>
                                </div>
                            </div>
                        {/each}
                    </div>
                {:else}
                    <p class="empty-note">No security events recorded yet.</p>
                {/if}
            </div>

            <div class="card">
                <div class="panel-head">
                    <h3>Recent Threat Findings</h3>
                    <span class="pill-tag">{stats.recent_findings?.length ?? 0}</span>
                </div>
                {#if stats.recent_findings && stats.recent_findings.length > 0}
                    <div class="feed-list">
                        {#each stats.recent_findings as f (f.id)}
                            <div class="feed-item">
                                <div class="feed-top">
                                    <span class="feed-title">{f.finding_number} · {f.title}</span>
                                    <ThreatBadge variant={f.severity} size="sm">{f.severity}</ThreatBadge>
                                </div>
                                <div class="feed-meta">
                                    <span>{categoryLabels[f.category_name ?? ''] ?? f.category_name ?? 'Uncategorized'} · {f.status}</span>
                                    <span>{formatDate(f.detected_at)}</span>
                                </div>
                            </div>
                        {/each}
                    </div>
                {:else}
                    <p class="empty-note">No threat findings recorded yet.</p>
                {/if}
            </div>

            <div class="card">
                <div class="panel-head">
                    <h3>Recent Incidents</h3>
                    <span class="pill-tag">{stats.recent_incidents?.length ?? 0}</span>
                </div>
                {#if stats.recent_incidents && stats.recent_incidents.length > 0}
                    <div class="feed-list">
                        {#each stats.recent_incidents as inc (inc.id)}
                            <div class="feed-item">
                                <div class="feed-top">
                                    <span class="feed-title">{inc.incident_number} · {inc.title}</span>
                                    <ThreatBadge variant={inc.severity} size="sm">{inc.severity}</ThreatBadge>
                                </div>
                                <div class="feed-meta">
                                    <span class="capitalize">{inc.status}</span>
                                    <span>{formatDate(inc.detected_at)}</span>
                                </div>
                            </div>
                        {/each}
                    </div>
                {:else}
                    <p class="empty-note">No incidents recorded yet.</p>
                {/if}
            </div>
        </section>
    </div>
</div>

<style>
    :global([data-slot='sidebar-inset']) {
        background: transparent !important;
    }

    .soc-shell {
        position: relative;
        min-height: calc(100vh - 4rem);
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, system-ui, sans-serif;
        color: #f3f6ff;
    }

    .soc-page {
        position: relative;
        z-index: 1;
        max-width: 1180px;
        margin: 0 auto;
        padding: clamp(28px, 4vw, 52px) 24px clamp(64px, 8vw, 100px);
        display: flex;
        flex-direction: column;
        gap: 28px;
    }

    .eyebrow {
        display: inline-block;
        font-size: 12px;
        font-weight: 600;
        letter-spacing: 0.18em;
        text-transform: uppercase;
        color: #5df0a8;
        margin-bottom: 14px;
    }

    .soc-showcase {
        display: grid;
        grid-template-columns: 1fr 1.08fr;
        gap: clamp(28px, 5vw, 56px);
        align-items: center;
    }

    .showcase-copy h1 {
        font-size: clamp(28px, 4vw, 46px);
        font-weight: 800;
        line-height: 1.06;
        letter-spacing: -0.03em;
        text-shadow: 0 2px 40px rgba(0, 0, 0, 0.6);
    }

    .showcase-copy h1 em {
        font-style: normal;
        background: linear-gradient(180deg, #5df0a8, #2fd38a);
        -webkit-background-clip: text;
        background-clip: text;
        color: transparent;
    }

    .showcase-copy p {
        margin: 16px 0 28px;
        color: #9aa6c4;
        font-size: 16px;
        line-height: 1.65;
        text-shadow: 0 1px 24px rgba(0, 0, 0, 0.55);
    }

    .showcase-copy p strong {
        color: #f3f6ff;
        font-weight: 600;
    }

    .hero-actions {
        display: flex;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
    }

    .soc-shell :global(.btn) {
        display: inline-flex;
        align-items: center;
        gap: 9px;
        font-size: 14px;
        font-weight: 600;
        padding: 12px 22px;
        border-radius: 999px;
        border: 1px solid transparent;
        cursor: pointer;
        transition:
            transform 0.18s ease,
            box-shadow 0.25s ease,
            background 0.2s ease;
        white-space: nowrap;
        text-decoration: none;
    }

    .soc-shell :global(.btn svg) {
        width: 17px;
        height: 17px;
    }

    .soc-shell :global(.btn-primary) {
        color: #032018;
        background: linear-gradient(180deg, #5df0a8, #2fd38a);
        box-shadow:
            0 10px 30px -8px rgba(93, 240, 168, 0.55),
            inset 0 1px 0 rgba(255, 255, 255, 0.4);
    }

    .soc-shell :global(.btn-primary:hover) {
        transform: translateY(-2px);
        box-shadow: 0 16px 38px -8px rgba(93, 240, 168, 0.7);
    }

    .soc-shell :global(.btn-outline) {
        color: #f3f6ff;
        background: rgba(255, 255, 255, 0.04);
        border-color: rgba(150, 175, 230, 0.22);
        backdrop-filter: blur(10px);
    }

    .soc-shell :global(.btn-outline:hover) {
        background: rgba(255, 255, 255, 0.09);
        transform: translateY(-2px);
    }

    .dashboard {
        position: relative;
        padding: 22px;
        border-radius: 26px;
        background: rgba(16, 24, 48, 0.65);
        border: 1px solid rgba(150, 175, 230, 0.22);
        box-shadow: 0 30px 80px -30px rgba(0, 0, 0, 0.75);
        backdrop-filter: blur(18px);
    }

    .dashboard::after {
        content: '';
        position: absolute;
        inset: 0;
        border-radius: inherit;
        padding: 1px;
        background: linear-gradient(160deg, rgba(93, 240, 168, 0.35), transparent 40%);
        -webkit-mask:
            linear-gradient(#fff 0 0) content-box,
            linear-gradient(#fff 0 0);
        mask:
            linear-gradient(#fff 0 0) content-box,
            linear-gradient(#fff 0 0);
        -webkit-mask-composite: xor;
        mask-composite: exclude;
        pointer-events: none;
    }

    .dash-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 16px;
        gap: 8px;
    }

    .dash-title {
        font-weight: 700;
        font-size: 14px;
        color: #f3f6ff;
    }

    .dash-live {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        font-size: 11.5px;
        font-weight: 600;
        color: #5df0a8;
        background: rgba(93, 240, 168, 0.1);
        border: 1px solid rgba(93, 240, 168, 0.24);
        padding: 4px 10px;
        border-radius: 999px;
    }

    .dash-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: #5df0a8;
        box-shadow: 0 0 10px #5df0a8;
    }

    .dash-bars {
        display: grid;
        grid-template-columns: repeat(7, 1fr);
        gap: 10px;
        height: 145px;
        padding: 12px 14px 10px;
        background: rgba(0, 0, 0, 0.25);
        border: 1px solid rgba(150, 175, 230, 0.12);
        border-radius: 14px;
        margin-bottom: 18px;
    }

    .dash-bar-col {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 4px;
        height: 100%;
    }

    .dash-bar-count {
        font-size: 10.5px;
        color: #9aa6c4;
        font-weight: 600;
    }

    .dash-bar-track {
        flex: 1;
        width: 100%;
        display: flex;
        align-items: flex-end;
    }

    .dash-bar {
        width: 100%;
        background: linear-gradient(180deg, #5df0a8, rgba(47, 211, 138, 0.25));
        border-radius: 6px 6px 3px 3px;
        transition: height 0.5s ease;
    }

    .dash-bar-day {
        font-size: 10px;
        color: #6b7796;
    }

    .dash-rows {
        display: flex;
        flex-direction: column;
        gap: 11px;
    }

    .dash-row {
        display: grid;
        grid-template-columns: 165px 1fr;
        align-items: center;
        gap: 12px;
        font-size: 12.5px;
        color: #9aa6c4;
    }

    .dash-track {
        height: 8px;
        border-radius: 999px;
        background: rgba(255, 255, 255, 0.06);
        overflow: hidden;
    }

    .dash-fill {
        height: 100%;
        border-radius: 999px;
        transition: width 0.5s ease;
    }

    .stats-5 {
        display: grid;
        grid-template-columns: repeat(5, 1fr);
        gap: 14px;
    }

    .stat {
        text-align: center;
        padding: 24px 14px;
        border-radius: 18px;
        background: rgba(12, 18, 38, 0.55);
        border: 1px solid rgba(150, 175, 230, 0.12);
        backdrop-filter: blur(12px);
    }

    .stat-value {
        font-size: clamp(26px, 3.2vw, 38px);
        font-weight: 800;
        line-height: 1.05;
        background: linear-gradient(180deg, #fff, #5df0a8);
        -webkit-background-clip: text;
        background-clip: text;
        color: transparent;
    }

    .stat-value-warn {
        background: linear-gradient(180deg, #fff, #f97316);
        -webkit-background-clip: text;
        background-clip: text;
        color: transparent;
    }

    .stat-label {
        font-size: 13px;
        color: #9aa6c4;
        margin-top: 8px;
    }

    .matrix-grid {
        display: grid;
        grid-template-columns: 1.15fr 1fr;
        gap: 18px;
        align-items: start;
    }

    .stack-col {
        display: flex;
        flex-direction: column;
        gap: 18px;
    }

    .activity-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 18px;
    }

    .card {
        position: relative;
        overflow: hidden;
        padding: 24px;
        border-radius: 18px;
        background: rgba(12, 18, 38, 0.55);
        border: 1px solid rgba(150, 175, 230, 0.12);
        backdrop-filter: blur(14px);
        transition:
            border-color 0.25s ease,
            background 0.25s ease;
    }

    .card:hover {
        border-color: rgba(150, 175, 230, 0.22);
        background: rgba(16, 24, 48, 0.65);
    }

    .panel-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding-bottom: 14px;
        margin-bottom: 14px;
        border-bottom: 1px solid rgba(150, 175, 230, 0.1);
    }

    .panel-head h3 {
        font-size: 15px;
        font-weight: 700;
        color: #f3f6ff;
    }

    .pill-tag {
        font-size: 11px;
        font-weight: 600;
        color: #9aa6c4;
        background: rgba(255, 255, 255, 0.04);
        border: 1px solid rgba(150, 175, 230, 0.14);
        padding: 3px 9px;
        border-radius: 999px;
    }

    .list-rows {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    .list-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        padding: 10px 12px;
        border-radius: 12px;
        background: rgba(6, 10, 24, 0.45);
        border: 1px solid rgba(150, 175, 230, 0.08);
    }

    .row-title {
        font-size: 13.5px;
        font-weight: 600;
        color: #f3f6ff;
    }

    .row-sub {
        font-size: 11.5px;
        color: #6b7796;
        margin-top: 2px;
    }

    .row-count {
        font-size: 15px;
        font-weight: 700;
        color: #5df0a8;
        min-width: 24px;
        text-align: right;
    }

    .mini-grid-4 {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 10px;
    }

    .mini-tile {
        display: flex;
        flex-direction: column;
        align-items: center;
        padding: 12px 8px;
        border-radius: 12px;
        background: rgba(6, 10, 24, 0.45);
        border: 1px solid rgba(150, 175, 230, 0.08);
        gap: 4px;
    }

    .mini-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
    }

    .mini-num {
        font-size: 20px;
        font-weight: 800;
        color: #f3f6ff;
    }

    .mini-lbl {
        font-size: 11px;
        color: #9aa6c4;
    }

    .mini-grid-3 {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 10px;
    }

    .status-pill {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 10px 12px;
        border-radius: 10px;
        background: rgba(6, 10, 24, 0.45);
        border: 1px solid rgba(150, 175, 230, 0.08);
        font-size: 12px;
    }

    .status-name {
        color: #9aa6c4;
    }

    .status-val {
        font-weight: 700;
        color: #f3f6ff;
    }

    .feed-list {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    .feed-item {
        padding: 10px 12px;
        border-radius: 12px;
        background: rgba(6, 10, 24, 0.45);
        border: 1px solid rgba(150, 175, 230, 0.08);
        display: flex;
        flex-direction: column;
        gap: 5px;
    }

    .feed-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
    }

    .feed-title {
        font-size: 13px;
        font-weight: 600;
        color: #f3f6ff;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .feed-meta {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        font-size: 11.5px;
        color: #6b7796;
    }

    .empty-note {
        font-size: 13px;
        color: #6b7796;
        padding: 18px 0;
        text-align: center;
    }

    @media (max-width: 1024px) {
        .soc-showcase,
        .matrix-grid {
            grid-template-columns: 1fr;
        }
        .stats-5 {
            grid-template-columns: repeat(3, 1fr);
        }
        .activity-grid {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 640px) {
        .stats-5 {
            grid-template-columns: repeat(2, 1fr);
        }
        .mini-grid-4,
        .mini-grid-3 {
            grid-template-columns: repeat(2, 1fr);
        }
        .dash-row {
            grid-template-columns: 120px 1fr;
        }
    }
</style>
