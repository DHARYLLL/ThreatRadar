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
    import AlertTriangle from '@lucide/svelte/icons/alert-triangle';
    import ArrowLeft from '@lucide/svelte/icons/arrow-left';
    import CheckCircle2 from '@lucide/svelte/icons/check-circle-2';
    import Flame from '@lucide/svelte/icons/flame';
    import ShieldCheck from '@lucide/svelte/icons/shield-check';
    import XCircle from '@lucide/svelte/icons/x-circle';
    import AppHead from '@/components/AppHead.svelte';
    import ThreatBadge from '@/components/threatradar/ThreatBadge.svelte';
    import { Button } from '@/components/ui/button';
    import { show as showAsset } from '@/routes/operations/assets';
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
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between border-b border-white/[0.08] pb-5">
        <div class="min-w-0 space-y-2">
            <div class="flex flex-wrap items-center gap-2">
                <span class="font-mono text-xs font-semibold text-[#38BDF8]">{scan.scan_number}</span>
                <ThreatBadge variant={getVerdictVariant(scan.verdict)} size="sm">
                    {scan.verdict}
                </ThreatBadge>
                <span class="rounded-md border border-white/10 bg-white/[0.04] px-2 py-0.5 font-mono text-[11px] uppercase text-[#98A2B3]">
                    {scan.status}
                </span>
            </div>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-[#F4F6FB] break-all">
                {scan.normalized_url}
            </h1>
            <p class="text-xs text-[#98A2B3] tr-tabular">
                Domain: <span class="font-mono text-[#CBD5E1]">{scan.domain}</span>
                <span class="mx-1.5 text-white/20">|</span>
                Resolved IP: <span class="font-mono text-[#CBD5E1]">{scan.resolved_ip ?? 'Unresolved'}</span>
                <span class="mx-1.5 text-white/20">|</span>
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
            <Button
                variant="destructive"
                size="sm"
                onclick={handleEscalate}
                disabled={isEscalating}
            >
                <Flame class="size-3.5" />
                <span>{isEscalating ? 'Escalating...' : 'Escalate to Incident'}</span>
            </Button>
        </div>
    </div>

    <!-- Risk Score Meter & Diagnostic Summary Rail -->
    <div class="tr-panel p-5 grid grid-cols-1 gap-5 lg:grid-cols-12 items-center">
        <div class="lg:col-span-5 space-y-2">
            <div class="flex items-baseline justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-[#98A2B3]">
                    Composite Risk Score
                </span>
                <span class="font-mono text-2xl font-bold tr-tabular" style="color: {scoreColor};">
                    {numericScore.toFixed(1)} <span class="text-xs font-normal text-[#6B7280]">/ 100</span>
                </span>
            </div>
            <div
                class="h-2.5 w-full overflow-hidden rounded-full bg-white/[0.06]"
                role="progressbar"
                aria-label="Website scan risk score"
                aria-valuemin={0}
                aria-valuemax={100}
                aria-valuenow={numericScore}
            >
                <div
                    class="h-full rounded-full transition-all duration-300"
                    style="width: {numericScore}%; background-color: {scoreColor};"
                ></div>
            </div>
        </div>

        <div class="lg:col-span-7 grid grid-cols-2 sm:grid-cols-4 gap-3">
            <div class="rounded-lg border border-white/[0.07] bg-[#090D16] p-3">
                <div class="text-[11px] text-[#98A2B3]">HTTP Status</div>
                <div class="mt-0.5 font-mono text-base font-semibold text-[#F4F6FB] tr-tabular">
                    {scan.http_status_code ?? '-'}
                </div>
            </div>
            <div class="rounded-lg border border-white/[0.07] bg-[#090D16] p-3">
                <div class="text-[11px] text-[#98A2B3]">Findings</div>
                <div class="mt-0.5 font-mono text-base font-semibold text-[#F4F6FB] tr-tabular">
                    {scan.findings_count}
                </div>
            </div>
            <div class="rounded-lg border border-white/[0.07] bg-[#090D16] p-3">
                <div class="text-[11px] text-[#98A2B3]">Redirect Hops</div>
                <div class="mt-0.5 font-mono text-base font-semibold text-[#F4F6FB] tr-tabular">
                    {Array.isArray(http.redirect_chain) ? http.redirect_chain.length : 0}
                </div>
            </div>
            <div class="rounded-lg border border-white/[0.07] bg-[#090D16] p-3">
                <div class="text-[11px] text-[#98A2B3]">Linked Asset</div>
                <div class="mt-0.5 truncate text-xs font-semibold">
                    {#if scan.asset}
                        <Link href={showAsset(scan.asset.id)} class="text-[#38BDF8] hover:underline">
                            {scan.asset.asset_tag || scan.asset.name}
                        </Link>
                    {:else}
                        <span class="text-[#6B7280]">Unlinked</span>
                    {/if}
                </div>
            </div>
        </div>
    </div>

    <!-- Passive Inspection Grids -->
    <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
        <!-- SSL/TLS Certificate Audit -->
        <section class="tr-panel p-5 space-y-4">
            <div class="flex items-center justify-between border-b border-white/[0.08] pb-3">
                <h2 class="text-sm font-semibold text-[#F4F6FB]">SSL / TLS Certificate</h2>
                {#if ssl.valid}
                    <span class="inline-flex items-center gap-1.5 text-xs font-medium text-[#34D399]">
                        <CheckCircle2 class="size-4" /> Valid Certificate
                    </span>
                {:else if ssl.checked === false}
                    <span class="inline-flex items-center gap-1.5 text-xs font-medium text-[#FBBF24]">
                        <AlertTriangle class="size-4" /> Not Checked
                    </span>
                {:else}
                    <span class="inline-flex items-center gap-1.5 text-xs font-medium text-[#FDA4AF]">
                        <XCircle class="size-4" /> Invalid / Missing HTTPS
                    </span>
                {/if}
            </div>

            <dl class="space-y-2.5 text-sm">
                <div class="flex justify-between gap-4 border-b border-white/[0.05] pb-2">
                    <dt class="text-[#98A2B3]">Issuer</dt>
                    <dd class="font-mono text-xs text-[#F4F6FB] text-right">{ssl.issuer ?? '-'}</dd>
                </div>
                <div class="flex justify-between gap-4 border-b border-white/[0.05] pb-2">
                    <dt class="text-[#98A2B3]">Subject / CN</dt>
                    <dd class="font-mono text-xs text-[#F4F6FB] text-right">{ssl.subject ?? '-'}</dd>
                </div>
                <div class="flex justify-between gap-4 border-b border-white/[0.05] pb-2">
                    <dt class="text-[#98A2B3]">Valid Until</dt>
                    <dd class="font-mono text-xs text-[#F4F6FB] text-right tr-tabular">{ssl.valid_to ?? '-'}</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-[#98A2B3]">Days Remaining</dt>
                    <dd class="font-mono text-xs text-[#F4F6FB] tr-tabular">
                        {ssl.days_until_expiry ?? '-'}
                    </dd>
                </div>
            </dl>
        </section>

        <!-- HTTP Security Headers Checklist -->
        <section class="tr-panel p-5 space-y-4">
            <div class="flex items-center justify-between border-b border-white/[0.08] pb-3">
                <h2 class="text-sm font-semibold text-[#F4F6FB]">HTTP Security Headers</h2>
                <span class="font-mono text-xs text-[#98A2B3] tr-tabular">
                    {headerEntries.filter(([, h]) => h.present).length} / {headerEntries.length} Present
                </span>
            </div>

            {#if headerEntries.length > 0}
                <div class="divide-y divide-white/[0.05]">
                    {#each headerEntries as [key, h] (key)}
                        <div class="py-2 flex items-center justify-between gap-3 text-xs">
                            <div class="flex items-center gap-2 min-w-0">
                                {#if h.present}
                                    <CheckCircle2 class="size-4 shrink-0 text-[#34D399]" />
                                {:else}
                                    <XCircle class="size-4 shrink-0 text-[#F43F5E]" />
                                {/if}
                                <span class="font-mono font-medium text-[#F4F6FB] truncate">{h.label}</span>
                            </div>
                            <span class="shrink-0 font-mono text-[11px] {h.present ? 'text-[#6EE7B7]' : 'text-[#FDA4AF]'}">
                                {h.present ? 'Present' : 'Missing'}
                            </span>
                        </div>
                    {/each}
                </div>
            {:else}
                <p class="text-sm text-[#6B7280]">No HTTP security header telemetry captured.</p>
            {/if}
        </section>

        <!-- DNS & Email Auth + Heuristics -->
        <section class="tr-panel p-5 space-y-4">
            <div class="border-b border-white/[0.08] pb-3">
                <h2 class="text-sm font-semibold text-[#F4F6FB]">DNS, SPF &amp; URL Heuristics</h2>
            </div>
            <dl class="space-y-2.5 text-sm">
                <div class="flex justify-between gap-4 border-b border-white/[0.05] pb-2">
                    <dt class="text-[#98A2B3]">SPF Record</dt>
                    <dd class="font-mono text-xs {dns.has_spf ? 'text-[#6EE7B7]' : 'text-[#FDE68A]'}">
                        {dns.has_spf ? 'Configured' : 'Missing'}
                    </dd>
                </div>
                <div class="flex justify-between gap-4 border-b border-white/[0.05] pb-2">
                    <dt class="text-[#98A2B3]">DMARC Policy</dt>
                    <dd class="font-mono text-xs {dns.has_dmarc ? 'text-[#6EE7B7]' : 'text-[#FDE68A]'}">
                        {dns.has_dmarc ? 'Configured' : 'Missing'}
                    </dd>
                </div>
                <div class="flex justify-between gap-4 border-b border-white/[0.05] pb-2">
                    <dt class="text-[#98A2B3]">Final Destination</dt>
                    <dd class="max-w-[260px] truncate font-mono text-xs text-[#CBD5E1]">
                        {scan.final_url ?? scan.normalized_url}
                    </dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-[#98A2B3]">Heuristic Flags</dt>
                    <dd class="font-mono text-xs text-[#F4F6FB] tr-tabular">
                        {Array.isArray(heuristics.flags) ? heuristics.flags.length : 0} flag(s)
                    </dd>
                </div>
            </dl>
        </section>

        <!-- VirusTotal Threat Intelligence -->
        <section class="tr-panel p-5 space-y-4">
            <div class="flex items-center justify-between border-b border-white/[0.08] pb-3">
                <h2 class="text-sm font-semibold text-[#F4F6FB]">VirusTotal Intelligence</h2>
                <span class="font-mono text-xs text-[#98A2B3] uppercase">
                    {virustotal.status ?? 'Not Configured'}
                </span>
            </div>
            {#if virustotal.status === 'completed' || virustotal.malicious !== undefined}
                <div class="grid grid-cols-3 gap-3">
                    <div class="rounded-lg border border-white/[0.07] bg-[#090D16] p-3 text-center">
                        <div class="font-mono text-xl font-bold text-[#FDA4AF] tr-tabular">{virustotal.malicious ?? 0}</div>
                        <div class="text-[11px] text-[#98A2B3]">Malicious</div>
                    </div>
                    <div class="rounded-lg border border-white/[0.07] bg-[#090D16] p-3 text-center">
                        <div class="font-mono text-xl font-bold text-[#FDE68A] tr-tabular">{virustotal.suspicious ?? 0}</div>
                        <div class="text-[11px] text-[#98A2B3]">Suspicious</div>
                    </div>
                    <div class="rounded-lg border border-white/[0.07] bg-[#090D16] p-3 text-center">
                        <div class="font-mono text-xl font-bold text-[#6EE7B7] tr-tabular">{virustotal.harmless ?? 0}</div>
                        <div class="text-[11px] text-[#98A2B3]">Harmless</div>
                    </div>
                </div>
            {:else}
                <p class="text-sm leading-relaxed text-[#98A2B3]">
                    {virustotal.message ?? 'VirusTotal API key is not configured. Configure a VirusTotal connector in Integrations to enrich scans with multi-engine threat verdicts.'}
                </p>
            {/if}
        </section>
    </div>

    <!-- Auto-Generated Threat Findings -->
    <section class="tr-panel overflow-hidden">
        <div class="flex items-center justify-between border-b border-white/[0.08] px-5 py-3.5">
            <h2 class="text-sm font-semibold text-[#F4F6FB]">
                Auto-Generated Threat Findings ({scan.findings?.length ?? 0})
            </h2>
        </div>

        {#if scan.findings && scan.findings.length > 0}
            <div class="divide-y divide-white/[0.06]">
                {#each scan.findings as f (f.id)}
                    <div class="p-5 flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4 hover:bg-[#38BDF8]/[0.03] transition-colors">
                        <div class="space-y-1.5 min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono text-xs font-semibold text-[#38BDF8]">{f.finding_number}</span>
                                <ThreatBadge variant={f.severity} size="sm">{f.severity}</ThreatBadge>
                                {#if f.category}
                                    <span class="rounded-md border border-white/10 bg-white/[0.04] px-2 py-0.5 text-[11px] text-[#CBD5E1]">
                                        {f.category.name}
                                    </span>
                                {/if}
                            </div>
                            <h3 class="text-sm font-semibold text-[#F4F6FB]">{f.title}</h3>
                            <p class="text-xs leading-relaxed text-[#98A2B3] max-w-[72ch]">{f.description}</p>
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
            <div class="p-8 text-center flex flex-col items-center gap-2 text-sm text-[#98A2B3]">
                <ShieldCheck class="size-6 text-[#34D399]" />
                <span>No security findings triggered during this passive scan.</span>
            </div>
        {/if}
    </section>

    <!-- Linked Raw Security Events -->
    {#if scan.security_events && scan.security_events.length > 0}
        <section class="tr-panel overflow-hidden">
            <div class="border-b border-white/[0.08] px-5 py-3.5">
                <h2 class="text-sm font-semibold text-[#F4F6FB]">
                    Raw Telemetry Events ({scan.security_events.length})
                </h2>
            </div>
            <div class="divide-y divide-white/[0.06]">
                {#each scan.security_events as ev (ev.id)}
                    <div class="px-5 py-3 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <div class="font-mono text-xs font-semibold text-[#CBD5E1]">
                                {ev.external_event_id ?? `EVT-${ev.id}`}
                            </div>
                            <div class="text-xs text-[#6B7280]">
                                {ev.event_source?.name ?? 'Scanner'} · {ev.event_type} · {formatDate(ev.received_at)}
                            </div>
                        </div>
                        <Link href={showEvent(ev.id)}>
                            <Button variant="ghost" size="sm" class="text-[#38BDF8]">View JSONB</Button>
                        </Link>
                    </div>
                {/each}
            </div>
        </section>
    {/if}
</div>
