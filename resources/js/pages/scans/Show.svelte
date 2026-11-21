<script module lang="ts">
    import { index } from '@/routes/scans';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Platform',
                href: index(),
            },
            {
                title: 'Link Scanner',
                href: index(),
            },
            {
                title: 'Scan Report',
                href: index(),
            },
        ],
    };
</script>

<script lang="ts">
    import { Link, router } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import ThreatBadge from '@/components/threatradar/ThreatBadge.svelte';
    import { Button } from '@/components/ui/button';
    import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
    import { show as showAsset } from '@/routes/operations/assets';
    import { show as showIncident } from '@/routes/operations/incidents';
    import { escalate } from '@/routes/scans';
    import { show as showEvent } from '@/routes/threats/events';
    import { show as showFinding } from '@/routes/threats/findings';

    interface ScanDetail {
        id: number;
        scan_number: string;
        submitted_url: string;
        normalized_url: string;
        final_url: string | null;
        domain: string;
        resolved_ip: string | null;
        http_status_code: number | null;
        status: string;
        verdict: string;
        risk_score: number | null;
        findings_count: number;
        scan_summary: Record<string, any> | null;
        started_at: string | null;
        completed_at: string | null;
        created_at: string;
        submitter?: { id: number; name: string; email: string } | null;
        asset?: {
            id: number;
            asset_tag: string | null;
            name: string;
            url: string | null;
            hostname: string | null;
            ip_address: string | null;
            criticality: 'critical' | 'high' | 'medium' | 'low';
            status: string;
        } | null;
        security_events?: Array<{
            id: number;
            external_event_id: string | null;
            event_type: string;
            received_at: string | null;
            event_source?: { id: number; name: string; source_type: string } | null;
        }>;
        findings?: Array<{
            id: number;
            finding_number: string;
            title: string;
            description: string;
            severity: 'critical' | 'high' | 'medium' | 'low';
            status: string;
            category?: { id: number; name: string } | null;
            risk_assessments?: Array<{
                id: number;
                likelihood: number;
                impact: number;
                asset_criticality: number;
                risk_score: number;
                risk_level: string;
            }>;
            incidents?: Array<{
                id: number;
                incident_number: string;
                title: string;
                status: string;
                severity: 'critical' | 'high' | 'medium' | 'low';
            }>;
        }>;
    }

    let { scan }: { scan: ScanDetail } = $props();

    let isEscalating = $state(false);

    const summary = $derived(scan.scan_summary ?? {});
    const heuristics = $derived(summary.heuristics ?? {});
    const dns = $derived(summary.dns ?? {});
    const http = $derived(summary.http ?? {});
    const securityHeaders = $derived(summary.security_headers ?? {});
    const ssl = $derived(summary.ssl ?? {});
    const virustotal = $derived(summary.virustotal ?? {});
    const headerEntries = $derived(Object.entries((securityHeaders.headers ?? {}) as Record<string, { label: string; present: boolean; value: string | null }>));

    function getVerdictVariant(v: string): 'critical' | 'high' | 'medium' | 'low' | 'active' | 'default' {
        if (v === 'critical' || v === 'high' || v === 'medium' || v === 'low') return v;
        if (v === 'safe') return 'active';
        return 'default';
    }

    function formatDate(iso: string | null): string {
        if (!iso) return '—';
        return new Date(iso).toLocaleString();
    }

    function handleEscalate() {
        if (isEscalating) return;
        isEscalating = true;
        router.post(
            escalate.url({ scan: scan.id }),
            {},
            {
                onFinish: () => {
                    isEscalating = false;
                },
            }
        );
    }
</script>

<AppHead title={`${scan.scan_number} · ${scan.domain}`} />

<div class="report-shell">
    <!-- Top Header -->
    <div class="report-header">
        <div>
            <div class="badge-row">
                <span class="scan-num">{scan.scan_number}</span>
                <ThreatBadge variant={getVerdictVariant(scan.verdict)}>
                    VERDICT: {scan.verdict.toUpperCase()}
                </ThreatBadge>
                <span class="score-pill">
                    Risk Score: {scan.risk_score !== null ? Number(scan.risk_score).toFixed(2) : '0.00'} / 100
                </span>
            </div>
            <h1 class="report-title">{scan.normalized_url}</h1>
            <p class="report-sub">
                Domain: <span class="mono">{scan.domain}</span>
                · Resolved IP: <span class="mono">{scan.resolved_ip ?? 'Unresolved'}</span>
                · HTTP Status: <span class="mono">{scan.http_status_code ?? 'Offline'}</span>
                · Completed: {formatDate(scan.completed_at ?? scan.created_at)}
            </p>
        </div>

        <div class="header-actions">
            <Button class="btn-primary" onclick={handleEscalate} disabled={isEscalating}>
                {isEscalating ? 'Escalating...' : 'Escalate to Incident'}
            </Button>
            <Link href={index()}>
                <Button variant="outline" class="btn-outline">Back to Scanner</Button>
            </Link>
        </div>
    </div>

    <!-- Auto-Generated Threat Findings -->
    <Card class="glass-card">
        <CardHeader>
            <CardTitle>Automated Threat Findings ({scan.findings?.length ?? 0})</CardTitle>
        </CardHeader>
        <CardContent>
            {#if !scan.findings || scan.findings.length === 0}
                <div class="safe-banner">
                    No threat findings were triggered for this URL. All passive security checks and configured reputation lookups passed.
                </div>
            {:else}
                <div class="findings-list">
                    {#each scan.findings as f (f.id)}
                        <div class="finding-item">
                            <div class="finding-main">
                                <div class="finding-top">
                                    <span class="mono-tag">{f.finding_number}</span>
                                    <ThreatBadge variant={f.severity} size="sm">{f.severity}</ThreatBadge>
                                    {#if f.category}
                                        <span class="cat-pill">{f.category.name}</span>
                                    {/if}
                                    {#if f.risk_assessments && f.risk_assessments.length > 0}
                                        <span class="risk-pill">
                                            R = {Number(f.risk_assessments[0].risk_score).toFixed(1)} ({f.risk_assessments[0].risk_level.toUpperCase()})
                                        </span>
                                    {/if}
                                </div>
                                <Link href={showFinding({ finding: f.id })} class="finding-title">
                                    {f.title}
                                </Link>
                                <p class="finding-desc">{f.description}</p>
                            </div>
                            <div class="finding-actions">
                                <Link href={showFinding({ finding: f.id })}>
                                    <Button variant="outline" size="sm" class="btn-outline">Inspect Finding</Button>
                                </Link>
                            </div>
                        </div>
                    {/each}
                </div>
            {/if}
        </CardContent>
    </Card>

    <!-- 2-Column Technical Analyzer Grid -->
    <div class="grid-layout">
        <!-- SSL / TLS Certificate Audit -->
        <Card class="glass-card">
            <CardHeader>
                <CardTitle>SSL / TLS Certificate Audit</CardTitle>
            </CardHeader>
            <CardContent>
                <dl class="meta-list">
                    <div class="meta-row">
                        <dt>HTTPS Transport</dt>
                        <dd>{ssl.uses_https ? 'Enabled (HTTPS)' : 'Disabled (Plaintext HTTP)'}</dd>
                    </div>
                    <div class="meta-row">
                        <dt>Certificate Valid</dt>
                        <dd>{ssl.valid ? 'Yes' : 'No'}</dd>
                    </div>
                    <div class="meta-row">
                        <dt>Issuer</dt>
                        <dd>{ssl.issuer ?? '—'}</dd>
                    </div>
                    <div class="meta-row">
                        <dt>Subject</dt>
                        <dd class="mono">{ssl.subject ?? '—'}</dd>
                    </div>
                    <div class="meta-row">
                        <dt>Days Until Expiry</dt>
                        <dd>{ssl.days_remaining !== null && ssl.days_remaining !== undefined ? `${ssl.days_remaining} days` : '—'}</dd>
                    </div>
                    <div class="meta-row">
                        <dt>Audit Note</dt>
                        <dd>{ssl.note ?? '—'}</dd>
                    </div>
                </dl>
            </CardContent>
        </Card>

        <!-- VirusTotal Threat Intelligence -->
        <Card class="glass-card">
            <CardHeader>
                <CardTitle>VirusTotal Threat Intelligence</CardTitle>
            </CardHeader>
            <CardContent>
                <dl class="meta-list">
                    <div class="meta-row">
                        <dt>Lookup Status</dt>
                        <dd class="mono">{virustotal.status ?? 'not_configured'}</dd>
                    </div>
                    <div class="meta-row">
                        <dt>Malicious Engines</dt>
                        <dd class:text-red={(virustotal.malicious ?? 0) > 0}>{virustotal.malicious ?? 0}</dd>
                    </div>
                    <div class="meta-row">
                        <dt>Suspicious Engines</dt>
                        <dd>{virustotal.suspicious ?? 0}</dd>
                    </div>
                    <div class="meta-row">
                        <dt>Harmless / Clean Engines</dt>
                        <dd>{virustotal.harmless ?? 0}</dd>
                    </div>
                    <div class="meta-row">
                        <dt>Status Note</dt>
                        <dd>{virustotal.note ?? '—'}</dd>
                    </div>
                </dl>
            </CardContent>
        </Card>

        <!-- HTTP Security Headers Checklist -->
        <Card class="glass-card">
            <CardHeader>
                <CardTitle>
                    HTTP Security Headers ({securityHeaders.present_count ?? 0}/{securityHeaders.total_checked ?? 6} Present)
                </CardTitle>
            </CardHeader>
            <CardContent>
                <div class="header-list">
                    {#each headerEntries as [key, h] (key)}
                        <div class="header-item">
                            <div>
                                <div class="header-name">{h.label}</div>
                                {#if h.value}
                                    <div class="header-val mono">{h.value}</div>
                                {/if}
                            </div>
                            <ThreatBadge variant={h.present ? 'active' : 'medium'} size="sm">
                                {h.present ? 'Present' : 'Missing'}
                            </ThreatBadge>
                        </div>
                    {/each}
                </div>
            </CardContent>
        </Card>

        <!-- Phishing Heuristics, Redirects & DNS -->
        <Card class="glass-card">
            <CardHeader>
                <CardTitle>URL Heuristics, Redirects &amp; DNS</CardTitle>
            </CardHeader>
            <CardContent>
                <dl class="meta-list">
                    <div class="meta-row">
                        <dt>Final Destination URL</dt>
                        <dd class="mono">{scan.final_url ?? scan.normalized_url}</dd>
                    </div>
                    <div class="meta-row">
                        <dt>Redirect Hops</dt>
                        <dd>{http.redirect_count ?? 0}</dd>
                    </div>
                    <div class="meta-row">
                        <dt>Server / Powered-By</dt>
                        <dd class="mono">{http.server_banner ?? 'Hidden'} {http.powered_by ? `· ${http.powered_by}` : ''}</dd>
                    </div>
                    <div class="meta-row">
                        <dt>SPF / DMARC Published</dt>
                        <dd>SPF: {dns.has_spf ? 'Yes' : 'No'} · DMARC: {dns.has_dmarc ? 'Yes' : 'No'}</dd>
                    </div>
                    <div class="meta-row">
                        <dt>Heuristic Flags</dt>
                        <dd>{(heuristics.flags?.length ?? 0) > 0 ? `${heuristics.flags.length} flag(s)` : 'None (Clean URL structure)'}</dd>
                    </div>
                </dl>

                {#if heuristics.flags && heuristics.flags.length > 0}
                    <ul class="flag-list">
                        {#each heuristics.flags as flag, idx (idx)}
                            <li>{flag}</li>
                        {/each}
                    </ul>
                {/if}
            </CardContent>
        </Card>

        <!-- Linked Website Asset -->
        <Card class="glass-card">
            <CardHeader>
                <CardTitle>Auto-Linked Website Asset</CardTitle>
            </CardHeader>
            <CardContent>
                {#if scan.asset}
                    <div class="relation-box">
                        <div>
                            <Link href={showAsset({ asset: scan.asset.id })} class="link-accent">
                                {scan.asset.name} ({scan.asset.asset_tag ?? `AST-${scan.asset.id}`})
                            </Link>
                            <div class="relation-sub mono">
                                {scan.asset.hostname ?? ''} {scan.asset.ip_address ? `· ${scan.asset.ip_address}` : ''}
                            </div>
                        </div>
                        <ThreatBadge variant={scan.asset.criticality} size="sm">
                            {scan.asset.criticality}
                        </ThreatBadge>
                    </div>
                {:else}
                    <p class="muted">No linked asset record.</p>
                {/if}
            </CardContent>
        </Card>

        <!-- Raw Security Events -->
        <Card class="glass-card">
            <CardHeader>
                <CardTitle>Raw Telemetry Events ({scan.security_events?.length ?? 0})</CardTitle>
            </CardHeader>
            <CardContent>
                {#if !scan.security_events || scan.security_events.length === 0}
                    <p class="muted">No telemetry events recorded.</p>
                {:else}
                    <div class="event-stack">
                        {#each scan.security_events as ev (ev.id)}
                            <div class="relation-box">
                                <div>
                                    <Link href={showEvent({ event: ev.id })} class="link-accent">
                                        {ev.event_type}
                                    </Link>
                                    <div class="relation-sub">
                                        {ev.event_source?.name ?? 'Scanner Source'} · {ev.external_event_id ?? `EVT-${ev.id}`}
                                    </div>
                                </div>
                                <Link href={showEvent({ event: ev.id })}>
                                    <Button variant="outline" size="sm" class="btn-outline">View JSONB</Button>
                                </Link>
                            </div>
                        {/each}
                    </div>
                {/if}
            </CardContent>
        </Card>
    </div>
</div>

<style>
    .report-shell {
        display: flex;
        flex-direction: column;
        gap: 1.25rem;
        padding: 1.5rem;
        max-width: 1360px;
        margin: 0 auto;
    }

    .report-header {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: flex-start;
        gap: 1rem;
    }

    .badge-row {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.65rem;
        margin-bottom: 0.45rem;
    }

    .scan-num {
        font-family: monospace;
        font-size: 0.8125rem;
        padding: 0.2rem 0.6rem;
        border-radius: 0.4rem;
        background: rgba(93, 240, 168, 0.12);
        color: #5df0a8;
        border: 1px solid rgba(93, 240, 168, 0.25);
    }

    .score-pill {
        font-family: monospace;
        font-size: 0.8125rem;
        padding: 0.2rem 0.65rem;
        border-radius: 999px;
        background: rgba(154, 166, 196, 0.14);
        color: #f3f6ff;
    }

    .report-title {
        font-size: 1.35rem;
        font-weight: 700;
        color: #f3f6ff;
        word-break: break-all;
    }

    .report-sub {
        font-size: 0.85rem;
        color: #9aa6c4;
        margin-top: 0.25rem;
    }

    .mono {
        font-family: monospace;
        color: #f3f6ff;
    }

    .header-actions {
        display: flex;
        gap: 0.65rem;
    }

    :global(.btn-primary) {
        background: #5df0a8 !important;
        color: #04060f !important;
        font-weight: 600 !important;
        border: none !important;
    }

    :global(.btn-outline) {
        background: transparent !important;
        border-color: rgba(154, 166, 196, 0.25) !important;
        color: #f3f6ff !important;
    }

    :global(.glass-card) {
        background: rgba(12, 18, 38, 0.55) !important;
        backdrop-filter: blur(16px);
        -webkit-backdrop-filter: blur(16px);
        border: 1px solid rgba(154, 166, 196, 0.14) !important;
        color: #f3f6ff !important;
    }

    .safe-banner {
        padding: 1rem;
        border-radius: 0.6rem;
        background: rgba(93, 240, 168, 0.08);
        border: 1px solid rgba(93, 240, 168, 0.25);
        color: #d6fbe9;
        font-size: 0.875rem;
    }

    .findings-list {
        display: flex;
        flex-direction: column;
        gap: 0.85rem;
    }

    .finding-item {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 1rem;
        padding: 1rem;
        border-radius: 0.65rem;
        background: rgba(4, 6, 15, 0.5);
        border: 1px solid rgba(154, 166, 196, 0.14);
    }

    .finding-top {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.5rem;
        margin-bottom: 0.35rem;
    }

    .mono-tag {
        font-family: monospace;
        font-size: 0.75rem;
        color: #9aa6c4;
    }

    .cat-pill,
    .risk-pill {
        font-size: 0.75rem;
        padding: 0.15rem 0.55rem;
        border-radius: 999px;
        background: rgba(154, 166, 196, 0.12);
        color: #f3f6ff;
    }

    :global(.finding-title) {
        font-size: 1rem;
        font-weight: 600;
        color: #f3f6ff;
        text-decoration: none;
    }

    :global(.finding-title:hover) {
        color: #5df0a8;
    }

    .finding-desc {
        font-size: 0.85rem;
        color: #9aa6c4;
        margin-top: 0.35rem;
        white-space: pre-line;
    }

    .grid-layout {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 1.25rem;
    }

    @media (max-width: 900px) {
        .grid-layout {
            grid-template-columns: 1fr;
        }
    }

    .meta-list {
        display: flex;
        flex-direction: column;
        gap: 0.7rem;
    }

    .meta-row {
        display: flex;
        justify-content: space-between;
        gap: 1rem;
        padding-bottom: 0.55rem;
        border-bottom: 1px solid rgba(154, 166, 196, 0.08);
        font-size: 0.85rem;
    }

    .meta-row dt {
        color: #9aa6c4;
    }

    .meta-row dd {
        color: #f3f6ff;
        font-weight: 500;
        text-align: right;
        word-break: break-all;
    }

    .text-red {
        color: #ef4444 !important;
        font-weight: 700 !important;
    }

    .header-list,
    .event-stack {
        display: flex;
        flex-direction: column;
        gap: 0.55rem;
    }

    .header-item,
    .relation-box {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 1rem;
        padding: 0.65rem 0.8rem;
        border-radius: 0.5rem;
        background: rgba(4, 6, 15, 0.45);
        border: 1px solid rgba(154, 166, 196, 0.1);
    }

    .header-name {
        font-size: 0.85rem;
        font-weight: 500;
        color: #f3f6ff;
    }

    .header-val {
        font-size: 0.75rem;
        color: #9aa6c4;
        max-width: 340px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .flag-list {
        margin-top: 0.85rem;
        padding-left: 1.2rem;
        font-size: 0.8125rem;
        color: #fcd34d;
        display: flex;
        flex-direction: column;
        gap: 0.3rem;
    }

    :global(.link-accent) {
        color: #5df0a8;
        font-weight: 600;
        text-decoration: none;
    }

    :global(.link-accent:hover) {
        text-decoration: underline;
    }

    .relation-sub,
    .muted {
        font-size: 0.75rem;
        color: #9aa6c4;
        margin-top: 0.15rem;
    }
</style>
