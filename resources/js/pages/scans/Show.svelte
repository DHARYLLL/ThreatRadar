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
    import { Link, page, router } from '@inertiajs/svelte';
    import AlertTriangle from '@lucide/svelte/icons/alert-triangle';
    import ArrowLeft from '@lucide/svelte/icons/arrow-left';
    import CheckCircle2 from '@lucide/svelte/icons/check-circle-2';
    import Copy from '@lucide/svelte/icons/copy';
    import Flame from '@lucide/svelte/icons/flame';
    import ShieldCheck from '@lucide/svelte/icons/shield-check';
    import XCircle from '@lucide/svelte/icons/x-circle';
    import { toast } from 'svelte-sonner';
    import AppHead from '@/components/AppHead.svelte';
    import BentoTile from '@/components/threatradar/BentoTile.svelte';
    import ThreatBadge from '@/components/threatradar/ThreatBadge.svelte';
    import { Button } from '@/components/ui/button';
    import { can } from '@/lib/permissions';
    import { show as showAsset } from '@/routes/operations/assets';
    import { escalate } from '@/routes/scans';
    import { show as showFinding } from '@/routes/threats/findings';

    const userPermissions = $derived(page.props.auth?.permissions ?? []);
    const canEscalate = $derived(can(userPermissions, 'incidents.manage'));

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
            raw_payload: unknown;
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
    let expandedEventIds = $state<Record<number, boolean>>({});

    function toggleEventJson(eventId: number) {
        expandedEventIds = {
            ...expandedEventIds,
            [eventId]: !expandedEventIds[eventId],
        };
    }

    function formatRawPayload(raw: unknown): string {
        if (raw === null || raw === undefined) return '{}';
        if (typeof raw === 'string') {
            try {
                return JSON.stringify(JSON.parse(raw), null, 2);
            } catch {
                return raw;
            }
        }
        return JSON.stringify(raw, null, 2);
    }

    async function copyEventJson(raw: unknown) {
        try {
            await navigator.clipboard.writeText(formatRawPayload(raw));
            toast.success('Telemetry Copied', {
                description: 'Raw JSONB payload copied to clipboard.',
            });
        } catch {
            toast.error('Copy Failed', {
                description: 'Unable to access clipboard in this browser context.',
            });
        }
    }

    const summary = $derived(scan.scan_summary ?? {});
    const heuristics = $derived(summary.heuristics ?? {});
    const dns = $derived(summary.dns ?? {});
    const http = $derived(summary.http ?? {});
    const securityHeaders = $derived(summary.security_headers ?? {});
    const ssl = $derived(summary.ssl ?? {});
    const virustotal = $derived(summary.virustotal ?? {});
    const headerEntries = $derived(
        Object.entries(
            (securityHeaders.headers ?? {}) as Record<
                string,
                { label: string; present: boolean; value: string | null }
            >,
        ),
    );

    const numericScore = $derived(Math.min(100, Math.max(0, Number(scan.risk_score ?? 0))));
    const scoreColor = $derived(
        numericScore >= 80
            ? '#F43F5E'
            : numericScore >= 60
              ? '#FB923C'
              : numericScore >= 40
                ? '#FBBF24'
                : '#34D399',
    );

    function getVerdictVariant(v: string): 'critical' | 'high' | 'medium' | 'low' | 'active' | 'default' {
        if (v === 'critical' || v === 'high' || v === 'medium' || v === 'low') return v;
        if (v === 'safe') return 'active';
        return 'default';
    }

    function formatDate(iso: string | null): string {
        if (!iso) return '-';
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
            },
        );
    }
</script>

<AppHead title={`${scan.scan_number} | ${scan.domain}`} />

<div class="tr-page">
    <!-- Forensic Report Header -->
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between border-b border-border pb-5">
        <div class="min-w-0 space-y-2">
            <div class="flex flex-wrap items-center gap-2">
                <span class="font-mono text-xs font-semibold text-primary">{scan.scan_number}</span>
                <ThreatBadge variant={getVerdictVariant(scan.verdict)} size="sm">
                    {scan.verdict}
                </ThreatBadge>
                <span class="rounded-md border border-border bg-muted px-2 py-0.5 font-mono text-[11px] uppercase text-muted-foreground">
                    {scan.status}
                </span>
            </div>
            <h1 class="text-xl sm:text-2xl font-semibold tracking-tight text-foreground break-all">
                {scan.normalized_url}
            </h1>
            <p class="text-xs text-muted-foreground tr-tabular">
                Domain: <span class="font-mono text-foreground">{scan.domain}</span>
                <span class="mx-1.5 text-border">|</span>
                Resolved IP: <span class="font-mono text-foreground">{scan.resolved_ip ?? 'Unresolved'}</span>
                <span class="mx-1.5 text-border">|</span>
                Completed: {formatDate(scan.completed_at ?? scan.created_at)}
            </p>
        </div>

        <div class="flex shrink-0 flex-wrap items-center gap-2">
            <Link href={index()}>
                <Button variant="secondary" size="sm">
                    <ArrowLeft class="size-3.5" />
                    <span>All Scans</span>
                </Button>
            </Link>
            {#if canEscalate}
                <Button
                    variant="destructive"
                    size="sm"
                    onclick={handleEscalate}
                    disabled={isEscalating}
                >
                    <Flame class="size-3.5" />
                    <span>{isEscalating ? 'Escalating...' : 'Escalate to Incident'}</span>
                </Button>
            {/if}
        </div>
    </div>

    <!-- Bento Diagnostic Summary Row -->
    <div class="tr-bento">
        <BentoTile
            title="Composite Risk Score"
            class="col-span-12 lg:col-span-5"
            bodyClass="p-5 flex flex-col justify-center gap-3"
        >
            {#snippet headerAction()}
                <span class="tr-kpi-value text-xl" style="color: {scoreColor};">
                    {numericScore.toFixed(1)}
                    <span class="text-xs font-normal text-muted-foreground">/ 100</span>
                </span>
            {/snippet}

            <div
                class="h-2.5 w-full overflow-hidden rounded-full bg-muted"
                role="progressbar"
                aria-label="Website scan risk score"
                aria-valuemin={0}
                aria-valuemax={100}
                aria-valuenow={numericScore}
            >
                <div
                    class="h-full rounded-full transition-[width] duration-200"
                    style="width: {numericScore}%; background-color: {scoreColor};"
                ></div>
            </div>
            <div class="flex justify-between font-mono text-[11px] text-muted-foreground tr-tabular">
                <span>0 Safe</span>
                <span>40 Med</span>
                <span>60 High</span>
                <span>80+ Crit</span>
            </div>
        </BentoTile>

        <BentoTile
            title="Scan Telemetry Summary"
            class="col-span-12 lg:col-span-7"
            bodyClass="p-0 grid grid-cols-2 sm:grid-cols-4 divide-y sm:divide-y-0 divide-x divide-border"
        >
            <div class="p-5 space-y-1">
                <div class="text-xs font-medium text-muted-foreground">HTTP Status</div>
                <div class="tr-kpi-value text-xl text-foreground">
                    {scan.http_status_code ?? '-'}
                </div>
            </div>
            <div class="p-5 space-y-1">
                <div class="text-xs font-medium text-muted-foreground">Findings</div>
                <div class="tr-kpi-value text-xl text-foreground">
                    {scan.findings_count}
                </div>
            </div>
            <div class="p-5 space-y-1">
                <div class="text-xs font-medium text-muted-foreground">Redirect Hops</div>
                <div class="tr-kpi-value text-xl text-foreground">
                    {Array.isArray(http.redirect_chain) ? http.redirect_chain.length : 0}
                </div>
            </div>
            <div class="p-5 space-y-1 min-w-0">
                <div class="text-xs font-medium text-muted-foreground">Linked Asset</div>
                <div class="mt-1 truncate text-xs font-semibold">
                    {#if scan.asset}
                        <Link href={showAsset(scan.asset.id)} class="text-primary hover:underline">
                            {scan.asset.asset_tag || scan.asset.name}
                        </Link>
                    {:else}
                        <span class="text-muted-foreground">Unlinked</span>
                    {/if}
                </div>
            </div>
        </BentoTile>
    </div>

    <!-- Passive Inspection Bento Grid -->
    <div class="tr-bento">
        <!-- SSL/TLS Certificate Audit -->
        <BentoTile title="SSL / TLS Certificate" class="col-span-12 lg:col-span-6" bodyClass="p-0">
            {#snippet headerAction()}
                {#if ssl.valid}
                    <span class="inline-flex items-center gap-1.5 text-xs font-medium text-[var(--tr-signal-safe)]">
                        <CheckCircle2 class="size-4" /> Valid Certificate
                    </span>
                {:else if ssl.checked === false}
                    <span class="inline-flex items-center gap-1.5 text-xs font-medium text-[var(--tr-signal-medium)]">
                        <AlertTriangle class="size-4" /> Not Checked
                    </span>
                {:else}
                    <span class="inline-flex items-center gap-1.5 text-xs font-medium text-[var(--tr-signal-critical)]">
                        <XCircle class="size-4" /> Invalid / Missing HTTPS
                    </span>
                {/if}
            {/snippet}

            <dl class="divide-y divide-border text-sm">
                <div class="flex justify-between gap-4 px-5 py-3">
                    <dt class="text-muted-foreground">Issuer</dt>
                    <dd class="font-mono text-xs text-foreground text-right">{ssl.issuer ?? '-'}</dd>
                </div>
                <div class="flex justify-between gap-4 px-5 py-3">
                    <dt class="text-muted-foreground">Subject / CN</dt>
                    <dd class="font-mono text-xs text-foreground text-right">{ssl.subject ?? '-'}</dd>
                </div>
                <div class="flex justify-between gap-4 px-5 py-3">
                    <dt class="text-muted-foreground">Valid Until</dt>
                    <dd class="font-mono text-xs text-foreground text-right tr-tabular">{ssl.valid_to ?? '-'}</dd>
                </div>
                <div class="flex justify-between gap-4 px-5 py-3">
                    <dt class="text-muted-foreground">Days Remaining</dt>
                    <dd class="font-mono text-xs text-foreground tr-tabular">
                        {ssl.days_until_expiry ?? '-'}
                    </dd>
                </div>
            </dl>
        </BentoTile>

        <!-- HTTP Security Headers Checklist -->
        <BentoTile title="HTTP Security Headers" class="col-span-12 lg:col-span-6" bodyClass="p-0">
            {#snippet headerAction()}
                <span class="font-mono text-xs text-muted-foreground tr-tabular">
                    {headerEntries.filter(([, h]) => h.present).length} / {headerEntries.length} Present
                </span>
            {/snippet}

            {#if headerEntries.length > 0}
                <div class="divide-y divide-border">
                    {#each headerEntries as [key, h] (key)}
                        <div class="px-5 py-2.5 flex items-center justify-between gap-3 text-xs">
                            <div class="flex items-center gap-2 min-w-0">
                                {#if h.present}
                                    <CheckCircle2 class="size-4 shrink-0 text-[var(--tr-signal-safe)]" />
                                {:else}
                                    <XCircle class="size-4 shrink-0 text-[var(--tr-signal-critical)]" />
                                {/if}
                                <span class="font-mono font-medium text-foreground truncate">{h.label}</span>
                            </div>
                            <span class="shrink-0 font-mono text-[11px] {h.present ? 'text-[var(--tr-signal-safe)]' : 'text-[var(--tr-signal-critical)]'}">
                                {h.present ? 'Present' : 'Missing'}
                            </span>
                        </div>
                    {/each}
                </div>
            {:else}
                <p class="p-5 text-sm text-muted-foreground">No HTTP security header telemetry captured.</p>
            {/if}
        </BentoTile>

        <!-- DNS & Email Auth + Heuristics -->
        <BentoTile title="DNS, SPF & URL Heuristics" class="col-span-12 lg:col-span-6" bodyClass="p-0">
            <dl class="divide-y divide-border text-sm">
                <div class="flex justify-between gap-4 px-5 py-3">
                    <dt class="text-muted-foreground">SPF Record</dt>
                    <dd class="font-mono text-xs {dns.has_spf ? 'text-[var(--tr-signal-safe)]' : 'text-[var(--tr-signal-medium)]'}">
                        {dns.has_spf ? 'Configured' : 'Missing'}
                    </dd>
                </div>
                <div class="flex justify-between gap-4 px-5 py-3">
                    <dt class="text-muted-foreground">DMARC Policy</dt>
                    <dd class="font-mono text-xs {dns.has_dmarc ? 'text-[var(--tr-signal-safe)]' : 'text-[var(--tr-signal-medium)]'}">
                        {dns.has_dmarc ? 'Configured' : 'Missing'}
                    </dd>
                </div>
                <div class="flex justify-between gap-4 px-5 py-3">
                    <dt class="text-muted-foreground">Final Destination</dt>
                    <dd class="max-w-[260px] truncate font-mono text-xs text-foreground">
                        {scan.final_url ?? scan.normalized_url}
                    </dd>
                </div>
                <div class="flex justify-between gap-4 px-5 py-3">
                    <dt class="text-muted-foreground">Heuristic Flags</dt>
                    <dd class="font-mono text-xs text-foreground tr-tabular">
                        {Array.isArray(heuristics.flags) ? heuristics.flags.length : 0} flag(s)
                    </dd>
                </div>
            </dl>
        </BentoTile>

        <!-- VirusTotal Threat Intelligence -->
        <BentoTile title="VirusTotal Intelligence" class="col-span-12 lg:col-span-6" bodyClass="p-0 flex flex-col justify-center">
            {#snippet headerAction()}
                <span class="tr-micro-label">
                    {virustotal.status ?? 'Not Configured'}
                </span>
            {/snippet}

            {#if virustotal.status === 'completed' || virustotal.malicious !== undefined}
                <div class="grid grid-cols-3 divide-x divide-border">
                    <div class="p-5 text-center space-y-1">
                        <div class="tr-kpi-value text-2xl text-[var(--tr-signal-critical)]">{virustotal.malicious ?? 0}</div>
                        <div class="text-xs text-muted-foreground">Malicious</div>
                    </div>
                    <div class="p-5 text-center space-y-1">
                        <div class="tr-kpi-value text-2xl text-[var(--tr-signal-medium)]">{virustotal.suspicious ?? 0}</div>
                        <div class="text-xs text-muted-foreground">Suspicious</div>
                    </div>
                    <div class="p-5 text-center space-y-1">
                        <div class="tr-kpi-value text-2xl text-[var(--tr-signal-safe)]">{virustotal.harmless ?? 0}</div>
                        <div class="text-xs text-muted-foreground">Harmless</div>
                    </div>
                </div>
            {:else}
                <p class="p-5 text-sm leading-relaxed text-muted-foreground">
                    {virustotal.message ?? 'VirusTotal API key is not configured. Set VIRUSTOTAL_API_KEY in .env to enrich scans with multi-engine threat verdicts.'}
                </p>
            {/if}
        </BentoTile>
    </div>

    <!-- Auto-Generated Threat Findings -->
    <section class="tr-panel overflow-clip">
        <div class="flex items-center justify-between border-b border-border px-5 py-3.5">
            <h2 class="text-sm font-semibold text-foreground">
                Auto-Generated Threat Findings ({scan.findings?.length ?? 0})
            </h2>
        </div>

        {#if scan.findings && scan.findings.length > 0}
            <div class="divide-y divide-border">
                {#each scan.findings as f (f.id)}
                    <div class="p-5 flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4 hover:bg-[var(--tr-row-hover)] transition-colors">
                        <div class="space-y-1.5 min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono text-xs font-semibold text-primary">{f.finding_number}</span>
                                <ThreatBadge variant={f.severity} size="sm">{f.severity}</ThreatBadge>
                                {#if f.category}
                                    <span class="rounded-md border border-border bg-muted px-2 py-0.5 text-[11px] text-foreground">
                                        {f.category.name}
                                    </span>
                                {/if}
                            </div>
                            <h3 class="text-sm font-semibold text-foreground">{f.title}</h3>
                            <p class="text-xs leading-relaxed text-muted-foreground max-w-[72ch]">{f.description}</p>
                        </div>
                        <div class="shrink-0">
                            <Link href={showFinding(f.id)}>
                                <Button variant="secondary" size="sm">Inspect Finding</Button>
                            </Link>
                        </div>
                    </div>
                {/each}
            </div>
        {:else}
            <div class="p-8 text-center flex flex-col items-center gap-2 text-sm text-muted-foreground">
                <ShieldCheck class="size-6 text-[var(--tr-signal-safe)]" />
                <span>No security findings triggered during this passive scan.</span>
            </div>
        {/if}
    </section>

    <!-- Embedded Raw Telemetry (Read-Only JSONB) -->
    {#if scan.security_events && scan.security_events.length > 0}
        <section class="tr-panel overflow-clip">
            <div class="border-b border-border px-5 py-3.5">
                <h2 class="text-sm font-semibold text-foreground">
                    Raw Telemetry Payloads ({scan.security_events.length})
                </h2>
                <p class="text-xs text-muted-foreground">
                    Immutable JSONB analyzer and VirusTotal payloads preserved for forensic verification.
                </p>
            </div>
            <div class="divide-y divide-border">
                {#each scan.security_events as ev (ev.id)}
                    <div class="px-5 py-3.5 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="min-w-0">
                                <div class="font-mono text-xs font-semibold text-foreground">
                                    {ev.external_event_id ?? `EVT-${ev.id}`}
                                </div>
                                <div class="text-xs text-muted-foreground">
                                    {ev.event_source?.name ?? 'Scanner'} · {ev.event_type} · {formatDate(ev.received_at)}
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                <Button
                                    variant="outline"
                                    size="sm"
                                    onclick={() => copyEventJson(ev.raw_payload)}
                                >
                                    <Copy class="size-3.5" />
                                    <span>Copy JSON</span>
                                </Button>
                                <Button
                                    variant="ghost"
                                    size="sm"
                                    class="text-primary"
                                    onclick={() => toggleEventJson(ev.id)}
                                >
                                    {expandedEventIds[ev.id] ? 'Hide JSONB' : 'Inspect JSONB'}
                                </Button>
                            </div>
                        </div>
                        {#if expandedEventIds[ev.id]}
                            <pre class="max-h-96 overflow-auto rounded-lg border border-border bg-[var(--tr-input-bg)] p-4 font-mono text-xs leading-relaxed text-foreground"><code>{formatRawPayload(ev.raw_payload)}</code></pre>
                        {/if}
                    </div>
                {/each}
            </div>
        </section>
    {/if}
</div>
