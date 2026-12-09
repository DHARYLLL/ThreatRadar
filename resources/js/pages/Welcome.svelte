<script lang="ts">
    import { Link, page, router } from '@inertiajs/svelte';
    import { onMount } from 'svelte';
    import AlertTriangle from '@lucide/svelte/icons/alert-triangle';
    import ArrowRight from '@lucide/svelte/icons/arrow-right';
    import CheckCircle2 from '@lucide/svelte/icons/check-circle-2';
    import Globe from '@lucide/svelte/icons/globe';
    import Lock from '@lucide/svelte/icons/lock';
    import Menu from '@lucide/svelte/icons/menu';
    import Search from '@lucide/svelte/icons/search';
    import Server from '@lucide/svelte/icons/server';
    import Shield from '@lucide/svelte/icons/shield';
    import ShieldAlert from '@lucide/svelte/icons/shield-alert';
    import ShieldCheck from '@lucide/svelte/icons/shield-check';
    import X from '@lucide/svelte/icons/x';
    import XCircle from '@lucide/svelte/icons/x-circle';
    import AppHead from '@/components/AppHead.svelte';
    import AppLogoIcon from '@/components/AppLogoIcon.svelte';
    import BentoTile from '@/components/threatradar/BentoTile.svelte';
    import FormFieldError from '@/components/threatradar/FormFieldError.svelte';
    import PlanetCanvas from '@/components/threatradar/PlanetCanvas.svelte';
    import PostScanGuidance from '@/components/threatradar/PostScanGuidance.svelte';
    import ThreatBadge from '@/components/threatradar/ThreatBadge.svelte';
    import { toUrl } from '@/lib/utils';
    import { dashboard, login, register } from '@/routes';
    import { index as scansIndex, quick as quickScanRoute } from '@/routes/scans';

    const auth = $derived(page.props.auth);
    const quickScanResult = $derived(
        (page.props as Record<string, any>).flash?.quick_scan_result ?? null,
    );
    const pageErrors = $derived((page.props as Record<string, any>).errors ?? {});
    const currentYear = new Date().getFullYear();

    const guestSummary = $derived(quickScanResult?.summary ?? {});
    const guestSsl = $derived(guestSummary.ssl ?? {});
    const guestHeaders = $derived(guestSummary.security_headers ?? {});
    const guestDns = $derived(guestSummary.dns ?? {});
    const guestHttp = $derived(guestSummary.http ?? {});
    const guestHeuristics = $derived(guestSummary.heuristics ?? {});
    const guestVirusTotal = $derived(guestSummary.virustotal ?? {});
    const guestHeaderEntries = $derived(
        Object.entries(
            (guestHeaders.headers ?? {}) as Record<
                string,
                { label: string; present: boolean; value: string | null }
            >,
        ),
    );
    const guestScore = $derived(
        Math.min(100, Math.max(0, Number(quickScanResult?.risk_score ?? 0))),
    );
    const guestScoreColor = $derived(
        guestScore >= 80
            ? '#F43F5E'
            : guestScore >= 60
              ? '#FB923C'
              : guestScore >= 40
                ? '#FBBF24'
                : '#34D399',
    );
    const guestFindings = $derived(
        Array.isArray(quickScanResult?.findings) ? quickScanResult.findings : [],
    );

    function formatScanTimestamp(iso: string | null | undefined): string {
        if (!iso) return '-';
        return new Date(iso).toLocaleString();
    }

    let quickUrl = $state('');
    let isQuickScanning = $state(false);
    let mobileMenuOpen = $state(false);

    function handleQuickScan(e: SubmitEvent) {
        e.preventDefault();
        if (!quickUrl.trim() || isQuickScanning) return;
        isQuickScanning = true;
        router.post(
            quickScanRoute.url(),
            { url: quickUrl },
            {
                preserveScroll: true,
                onFinish: () => {
                    isQuickScanning = false;
                },
            },
        );
    }

    function getVerdictVariant(v: string): 'critical' | 'high' | 'medium' | 'low' | 'active' | 'default' {
        const lower = String(v).toLowerCase();
        if (lower === 'critical' || lower === 'high' || lower === 'medium' || lower === 'low') return lower;
        if (lower === 'safe') return 'active';
        return 'default';
    }

    const pipelineStages = [
        {
            step: '01',
            title: 'SSRF Guard & Normalization',
            description: 'Validates URL syntax, normalizes scheme and host, applies rate limits, and blocks loopback or private IP ranges before any request.',
        },
        {
            step: '02',
            title: 'Built-In Passive Analyzers',
            description: 'Inspects phishing heuristics, redirect chains, SSL/TLS certificates, six HTTP security headers, cookie flags, and DNS SPF/DMARC records.',
        },
        {
            step: '03',
            title: 'VirusTotal Intelligence',
            description: 'Queries VirusTotal API v3 when configured for multi-engine phishing and malware verdicts, degrading gracefully if no key is set.',
        },
        {
            step: '04',
            title: 'SOC Persistence & Scoring',
            description: 'Stores raw JSONB events, registers monitored assets, creates normalized threat findings, and computes empirical risk scores.',
        },
    ];

    const threatCategories = [
        {
            name: 'Phishing',
            method: 'VirusTotal phishing reputation paired with punycode, IP-literal host, deceptive login pattern, and SPF/DMARC checks.',
        },
        {
            name: 'Malware',
            method: 'VirusTotal compromised-site verdicts combined with suspicious redirect hop and payload-link inspection.',
        },
        {
            name: 'Brute-Force & Auth Risk',
            method: 'Passive login-surface evaluation covering unencrypted credential forms, weak session cookie flags, and missing rate-limit headers.',
        },
        {
            name: 'Vulnerabilities & Misconfigurations',
            method: 'Checks expired or invalid SSL/TLS certificates, missing CSP/HSTS/X-Frame-Options headers, permissive CORS, and server banners.',
        },
        {
            name: 'Data Exposure',
            method: 'Flags plaintext HTTP transport, cookies missing Secure/HttpOnly/SameSite attributes, and leaked technical response headers.',
        },
    ];

    const riskTiers = [
        { tier: 'Critical', range: '80.00 - 100.00', bar: '100%', color: '#F43F5E', desc: 'Immediate incident escalation and containment.' },
        { tier: 'High', range: '60.00 - 79.99', bar: '76%', color: '#FB923C', desc: 'Priority analyst triage and remediation tracking.' },
        { tier: 'Medium', range: '40.00 - 59.99', bar: '52%', color: '#FBBF24', desc: 'Scheduled hardening and configuration review.' },
        { tier: 'Low', range: '0.00 - 39.99', bar: '28%', color: '#38BDF8', desc: 'Informational baseline monitoring.' },
    ];

    onMount(() => {
        const els = document.querySelectorAll<HTMLElement>('[data-reveal]');
        const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (reduced || !('IntersectionObserver' in window)) {
            els.forEach((el) => el.classList.add('in'));
            return;
        }

        const io = new IntersectionObserver(
            (entries) => {
                for (const entry of entries) {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('in');
                        io.unobserve(entry.target);
                    }
                }
            },
            { threshold: 0.14, rootMargin: '0px 0px -6% 0px' },
        );

        els.forEach((el) => io.observe(el));
        return () => io.disconnect();
    });
</script>

<AppHead title="ThreatRadar | Website Threat Detection and Management System" />

<PlanetCanvas />

<div class="relative z-10 min-h-[100dvh] text-foreground" id="top">
    <!-- Sticky Portal Navigation -->
    <header class="sticky top-0 z-40 border-b border-border bg-background/88 backdrop-blur-md">
        <nav class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-4 sm:px-6" aria-label="Primary navigation">
            <a href="#top" class="flex shrink-0 items-center gap-2.5">
                <div class="flex size-9 items-center justify-center rounded-lg border border-border bg-muted">
                    <AppLogoIcon class="size-6" />
                </div>
                <div class="leading-tight">
                    <span class="block text-base font-bold tracking-tight text-foreground">
                        Threat<span class="text-primary">Radar</span>
                    </span>
                    <span class="hidden sm:block text-[10.5px] font-medium text-muted-foreground">
                        Website Threat Detection System
                    </span>
                </div>
            </a>

            <ul class="hidden md:flex items-center gap-6 text-sm font-medium text-muted-foreground">
                <li><a href="#scanner" class="transition-colors hover:text-foreground">Quick Scan</a></li>
                <li><a href="#pipeline" class="transition-colors hover:text-foreground">Pipeline</a></li>
                <li><a href="#scope" class="transition-colors hover:text-foreground">Detection Scope</a></li>
                <li><a href="#risk-model" class="transition-colors hover:text-foreground">Risk Model</a></li>
                <li>
                    <Link href={toUrl(scansIndex())} class="transition-colors hover:text-foreground">
                        Link Scanner
                    </Link>
                </li>
            </ul>

            <div class="flex shrink-0 items-center gap-2">
                <Link
                    href={toUrl(dashboard())}
                    class="inline-flex h-9 items-center rounded-lg border border-border bg-secondary px-3.5 text-xs sm:text-sm font-medium text-secondary-foreground transition-colors hover:bg-accent"
                >
                    SOC Dashboard
                </Link>
                {#if !auth?.user}
                    <Link
                        href={toUrl(login())}
                        class="inline-flex h-9 items-center rounded-lg bg-primary px-3.5 text-xs sm:text-sm font-semibold text-primary-foreground transition-all hover:brightness-110"
                    >
                        Sign In
                    </Link>
                {/if}
                <button
                    type="button"
                    class="inline-flex md:hidden size-9 items-center justify-center rounded-lg border border-border bg-secondary text-secondary-foreground cursor-pointer"
                    aria-expanded={mobileMenuOpen}
                    aria-controls="portal-mobile-nav"
                    aria-label={mobileMenuOpen ? 'Close navigation menu' : 'Open navigation menu'}
                    onclick={() => (mobileMenuOpen = !mobileMenuOpen)}
                >
                    {#if mobileMenuOpen}
                        <X class="size-4" />
                    {:else}
                        <Menu class="size-4" />
                    {/if}
                </button>
            </div>
        </nav>

        {#if mobileMenuOpen}
            <div id="portal-mobile-nav" class="md:hidden border-t border-border bg-sidebar px-4 py-3 flex flex-col gap-1 text-sm font-medium text-muted-foreground">
                <a href="#scanner" class="rounded-lg px-3 py-2 hover:bg-accent/60 hover:text-foreground" onclick={() => (mobileMenuOpen = false)}>Quick Scan</a>
                <a href="#pipeline" class="rounded-lg px-3 py-2 hover:bg-accent/60 hover:text-foreground" onclick={() => (mobileMenuOpen = false)}>Pipeline</a>
                <a href="#scope" class="rounded-lg px-3 py-2 hover:bg-accent/60 hover:text-foreground" onclick={() => (mobileMenuOpen = false)}>Detection Scope</a>
                <a href="#risk-model" class="rounded-lg px-3 py-2 hover:bg-accent/60 hover:text-foreground" onclick={() => (mobileMenuOpen = false)}>Risk Model</a>
                <Link href={toUrl(scansIndex())} class="rounded-lg px-3 py-2 hover:bg-accent/60 hover:text-foreground" onclick={() => (mobileMenuOpen = false)}>Link Scanner</Link>
            </div>
        {/if}
    </header>

    <main class="mx-auto max-w-6xl px-4 sm:px-6">
        <!-- Tool-First Website Threat Scanner Workspace -->
        <section id="scanner" class="scroll-mt-20 pt-14 pb-16 sm:pt-20 sm:pb-20">
            <div class="mx-auto max-w-3xl text-center space-y-4">
                <h1 data-reveal style="--rd: 0ms;" class="text-3xl sm:text-5xl font-bold tracking-tight text-foreground leading-[1.1] text-balance">
                    Website Threat Scanner
                </h1>

                <p data-reveal style="--rd: 90ms;" class="mx-auto max-w-[58ch] text-sm sm:text-base leading-relaxed text-muted-foreground">
                    Submit a website URL to inspect phishing indicators, SSL/TLS posture, HTTP security headers, DNS records, and VirusTotal reputation without active exploitation.
                </p>
            </div>

            <!-- Tactical Quick Scan Workbench -->
            <div data-reveal style="--rd: 160ms;" class="tr-command-bar mx-auto mt-8 max-w-3xl p-5 sm:p-6">
                <form onsubmit={handleQuickScan} class="space-y-3">
                    <label for="welcome-scan-url" class="block text-xs font-medium text-muted-foreground">
                        Target Website URL
                    </label>
                    <div class="flex flex-col sm:flex-row gap-2.5">
                        <div class="relative flex-1 min-w-0">
                            <Search class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 size-4 text-muted-foreground" />
                            <input
                                id="welcome-scan-url"
                                type="text"
                                bind:value={quickUrl}
                                placeholder="https://example.com"
                                required
                                class="h-11 w-full rounded-lg border border-input bg-[var(--tr-input-bg)] pl-10 pr-4 font-mono text-sm text-foreground placeholder:text-muted-foreground transition-colors hover:border-ring/60 focus-visible:border-ring focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25"
                                aria-invalid={pageErrors?.url ? 'true' : undefined}
                                aria-describedby={pageErrors?.url ? 'welcome-scan-error' : undefined}
                            />
                        </div>
                        <button
                            type="submit"
                            disabled={isQuickScanning}
                            class="inline-flex h-11 shrink-0 items-center justify-center gap-2 rounded-lg bg-primary px-6 text-sm font-semibold text-primary-foreground transition-all hover:brightness-110 active:translate-y-px disabled:opacity-60 cursor-pointer"
                        >
                            <span>{isQuickScanning ? 'Scanning URL...' : 'Scan Website'}</span>
                            <ArrowRight class="size-4" />
                        </button>
                    </div>

                    {#if pageErrors?.url}
                        <FormFieldError id="welcome-scan-error" message={pageErrors.url} />
                    {/if}
                </form>

                <!-- Passive Analyzers Included -->
                <div class="mt-5 border-t border-border pt-4 flex flex-wrap items-center justify-between gap-3 text-xs text-muted-foreground">
                    <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
                        <span class="inline-flex items-center gap-1.5"><ShieldAlert class="size-3.5 text-primary" /> Phishing Heuristics</span>
                        <span class="inline-flex items-center gap-1.5"><Lock class="size-3.5 text-primary" /> SSL/TLS Audit</span>
                        <span class="inline-flex items-center gap-1.5"><Shield class="size-3.5 text-primary" /> Security Headers</span>
                        <span class="inline-flex items-center gap-1.5"><Globe class="size-3.5 text-primary" /> DNS / SPF / DMARC</span>
                        <span class="inline-flex items-center gap-1.5"><Server class="size-3.5 text-primary" /> VirusTotal Lookup</span>
                    </div>
                    <span class="font-mono text-[11px] text-muted-foreground">SSRF Protected · Passive Only</span>
                </div>
            </div>

            {#if quickScanResult}
                <article
                    aria-label="Full website threat scan report"
                    class="mx-auto mt-8 max-w-5xl space-y-4"
                >
                    <!-- Report Header -->
                    <div class="tr-command-bar p-5 sm:p-6 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                        <div class="min-w-0 space-y-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono text-xs font-semibold text-primary">
                                    {quickScanResult.scan_number}
                                </span>
                                <ThreatBadge variant={getVerdictVariant(quickScanResult.verdict)} size="sm">
                                    {quickScanResult.verdict}
                                </ThreatBadge>
                                <span class="rounded-md border border-border bg-muted px-2 py-0.5 font-mono text-[11px] uppercase text-muted-foreground">
                                    Read-Only Guest Report
                                </span>
                            </div>
                            <h2 class="font-mono text-base sm:text-lg font-semibold text-foreground break-all">
                                {quickScanResult.normalized_url}
                            </h2>
                            <p class="text-xs text-muted-foreground tr-tabular">
                                Domain: <span class="font-mono text-foreground">{quickScanResult.domain}</span>
                                <span class="mx-1.5 text-border">|</span>
                                Resolved IP: <span class="font-mono text-foreground">{quickScanResult.resolved_ip ?? 'Unresolved'}</span>
                                <span class="mx-1.5 text-border">|</span>
                                HTTP: <span class="font-mono text-foreground">{quickScanResult.http_status_code ?? '-'}</span>
                                <span class="mx-1.5 text-border">|</span>
                                Completed: {formatScanTimestamp(quickScanResult.completed_at)}
                            </p>
                        </div>

                        <Link
                            href={toUrl(auth?.user ? scansIndex() : login())}
                            class="inline-flex h-9 shrink-0 items-center justify-center gap-1.5 rounded-lg bg-primary px-4 text-xs font-semibold text-primary-foreground transition-all hover:brightness-110"
                        >
                            <span>{auth?.user ? 'Open SOC Console' : 'Sign In for History & Escalation'}</span>
                            <ArrowRight class="size-3.5" />
                        </Link>
                    </div>

                    <!-- Bento Diagnostic Summary Row -->
                    <div class="tr-bento">
                        <BentoTile
                            title="Composite Risk Score"
                            class="col-span-12 lg:col-span-5"
                            bodyClass="p-5 flex flex-col justify-center gap-3"
                        >
                            {#snippet headerAction()}
                                <span class="tr-kpi-value text-xl" style="color: {guestScoreColor};">
                                    {guestScore.toFixed(1)}
                                    <span class="text-xs font-normal text-muted-foreground">/ 100</span>
                                </span>
                            {/snippet}

                            <div
                                class="h-2.5 w-full overflow-hidden rounded-full bg-muted"
                                role="progressbar"
                                aria-label="Composite website risk score"
                                aria-valuemin={0}
                                aria-valuemax={100}
                                aria-valuenow={guestScore}
                            >
                                <div
                                    class="h-full rounded-full transition-[width] duration-300"
                                    style="width: {guestScore}%; background-color: {guestScoreColor};"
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
                                    {quickScanResult.http_status_code ?? '-'}
                                </div>
                            </div>
                            <div class="p-5 space-y-1">
                                <div class="text-xs font-medium text-muted-foreground">Findings</div>
                                <div class="tr-kpi-value text-xl text-foreground">
                                    {quickScanResult.findings_count}
                                </div>
                            </div>
                            <div class="p-5 space-y-1">
                                <div class="text-xs font-medium text-muted-foreground">Redirect Hops</div>
                                <div class="tr-kpi-value text-xl text-foreground">
                                    {Array.isArray(guestHttp.redirect_chain) ? guestHttp.redirect_chain.length : 0}
                                </div>
                            </div>
                            <div class="p-5 space-y-1">
                                <div class="text-xs font-medium text-muted-foreground">Heuristic Flags</div>
                                <div class="tr-kpi-value text-xl text-foreground">
                                    {Array.isArray(guestHeuristics.flags) ? guestHeuristics.flags.length : 0}
                                </div>
                            </div>
                        </BentoTile>
                    </div>

                    <PostScanGuidance
                        verdict={quickScanResult.verdict}
                        sslValid={guestSsl.valid}
                        sslChecked={guestSsl.checked}
                        virusTotalMalicious={guestVirusTotal.malicious ?? 0}
                        virusTotalSuspicious={guestVirusTotal.suspicious ?? 0}
                    />

                    <!-- 4-Panel Bento Technical Diagnostic Breakdown -->
                    <div class="tr-bento">
                        <BentoTile title="SSL / TLS Certificate" class="col-span-12 lg:col-span-6" bodyClass="p-0">
                            {#snippet headerAction()}
                                {#if guestSsl.valid}
                                    <span class="inline-flex items-center gap-1.5 text-xs font-medium text-[var(--tr-signal-safe)]">
                                        <CheckCircle2 class="size-4" /> Valid Certificate
                                    </span>
                                {:else if guestSsl.checked === false}
                                    <span class="inline-flex items-center gap-1.5 text-xs font-medium text-[var(--tr-signal-medium)]">
                                        <AlertTriangle class="size-4" /> Not Checked
                                    </span>
                                {:else}
                                    <span class="inline-flex items-center gap-1.5 text-xs font-medium text-[var(--tr-signal-critical)]">
                                        <XCircle class="size-4" /> Invalid / Missing HTTPS
                                    </span>
                                {/if}
                            {/snippet}

                            <dl class="divide-y divide-border text-xs">
                                <div class="flex justify-between gap-4 px-5 py-2.5">
                                    <dt class="text-muted-foreground">Issuer</dt>
                                    <dd class="font-mono text-foreground text-right">{guestSsl.issuer ?? '-'}</dd>
                                </div>
                                <div class="flex justify-between gap-4 px-5 py-2.5">
                                    <dt class="text-muted-foreground">Subject / CN</dt>
                                    <dd class="font-mono text-foreground text-right">{guestSsl.subject ?? '-'}</dd>
                                </div>
                                <div class="flex justify-between gap-4 px-5 py-2.5">
                                    <dt class="text-muted-foreground">Valid Until</dt>
                                    <dd class="font-mono text-foreground text-right tr-tabular">{guestSsl.valid_to ?? '-'}</dd>
                                </div>
                                <div class="flex justify-between gap-4 px-5 py-2.5">
                                    <dt class="text-muted-foreground">Days Remaining</dt>
                                    <dd class="font-mono text-foreground tr-tabular">{guestSsl.days_until_expiry ?? '-'}</dd>
                                </div>
                            </dl>
                        </BentoTile>

                        <BentoTile title="HTTP Security Headers" class="col-span-12 lg:col-span-6" bodyClass="p-0">
                            {#snippet headerAction()}
                                <span class="font-mono text-xs text-muted-foreground tr-tabular">
                                    {guestHeaderEntries.filter(([, h]) => h.present).length} / {guestHeaderEntries.length} Present
                                </span>
                            {/snippet}

                            {#if guestHeaderEntries.length > 0}
                                <div class="divide-y divide-border">
                                    {#each guestHeaderEntries as [key, h] (key)}
                                        <div class="px-5 py-2 flex items-center justify-between gap-3 text-xs">
                                            <div class="flex items-center gap-2 min-w-0">
                                                {#if h.present}
                                                    <CheckCircle2 class="size-3.5 shrink-0 text-[var(--tr-signal-safe)]" />
                                                {:else}
                                                    <XCircle class="size-3.5 shrink-0 text-[var(--tr-signal-critical)]" />
                                                {/if}
                                                <span class="font-mono text-foreground truncate">{h.label}</span>
                                            </div>
                                            <span class="shrink-0 font-mono text-[11px] {h.present ? 'text-[var(--tr-signal-safe)]' : 'text-[var(--tr-signal-critical)]'}">
                                                {h.present ? 'Present' : 'Missing'}
                                            </span>
                                        </div>
                                    {/each}
                                </div>
                            {:else}
                                <p class="p-5 text-xs text-muted-foreground">No HTTP security header telemetry captured.</p>
                            {/if}
                        </BentoTile>

                        <BentoTile title="DNS, Email Auth & Redirects" class="col-span-12 lg:col-span-6" bodyClass="p-0">
                            <dl class="divide-y divide-border text-xs">
                                <div class="flex justify-between gap-4 px-5 py-2.5">
                                    <dt class="text-muted-foreground">SPF Record</dt>
                                    <dd class="font-mono {guestDns.has_spf ? 'text-[var(--tr-signal-safe)]' : 'text-[var(--tr-signal-medium)]'}">
                                        {guestDns.has_spf ? 'Configured' : 'Missing'}
                                    </dd>
                                </div>
                                <div class="flex justify-between gap-4 px-5 py-2.5">
                                    <dt class="text-muted-foreground">DMARC Policy</dt>
                                    <dd class="font-mono {guestDns.has_dmarc ? 'text-[var(--tr-signal-safe)]' : 'text-[var(--tr-signal-medium)]'}">
                                        {guestDns.has_dmarc ? 'Configured' : 'Missing'}
                                    </dd>
                                </div>
                                <div class="flex justify-between gap-4 px-5 py-2.5">
                                    <dt class="text-muted-foreground">Final Destination</dt>
                                    <dd class="max-w-[260px] truncate font-mono text-foreground">
                                        {quickScanResult.final_url ?? quickScanResult.normalized_url}
                                    </dd>
                                </div>
                            </dl>
                        </BentoTile>

                        <BentoTile title="VirusTotal Intelligence" class="col-span-12 lg:col-span-6" bodyClass="p-0 flex flex-col justify-center">
                            {#snippet headerAction()}
                                <span class="tr-micro-label">
                                    {guestVirusTotal.status ?? 'Not Configured'}
                                </span>
                            {/snippet}

                            {#if guestVirusTotal.status === 'completed' || guestVirusTotal.malicious !== undefined}
                                <div class="grid grid-cols-3 divide-x divide-border">
                                    <div class="p-5 text-center space-y-1">
                                        <div class="tr-kpi-value text-xl text-[var(--tr-signal-critical)]">{guestVirusTotal.malicious ?? 0}</div>
                                        <div class="text-xs text-muted-foreground">Malicious</div>
                                    </div>
                                    <div class="p-5 text-center space-y-1">
                                        <div class="tr-kpi-value text-xl text-[var(--tr-signal-medium)]">{guestVirusTotal.suspicious ?? 0}</div>
                                        <div class="text-xs text-muted-foreground">Suspicious</div>
                                    </div>
                                    <div class="p-5 text-center space-y-1">
                                        <div class="tr-kpi-value text-xl text-[var(--tr-signal-safe)]">{guestVirusTotal.harmless ?? 0}</div>
                                        <div class="text-xs text-muted-foreground">Harmless</div>
                                    </div>
                                </div>
                            {:else}
                                <p class="p-5 text-xs leading-relaxed text-muted-foreground">
                                    {guestVirusTotal.message ?? 'VirusTotal API key is not configured. Built-in passive analyzers ran locally.'}
                                </p>
                            {/if}
                        </BentoTile>
                    </div>

                    <!-- Detected Findings -->
                    <section class="tr-panel overflow-clip">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-border px-5 py-3.5">
                            <h3 class="text-sm font-semibold text-foreground">
                                Detected Threat Findings ({guestFindings.length})
                            </h3>
                            <span class="text-xs text-muted-foreground">
                                Sign in to save scan history, inspect raw JSONB telemetry, or escalate to an incident.
                            </span>
                        </div>

                        {#if guestFindings.length > 0}
                            <div class="divide-y divide-border">
                                {#each guestFindings as gf, fidx (`${gf.title}-${fidx}`)}
                                    <div class="p-4 sm:px-5 space-y-1.5">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <ThreatBadge variant={getVerdictVariant(gf.severity)} size="sm">
                                                {gf.severity}
                                            </ThreatBadge>
                                            {#if gf.category}
                                                <span class="rounded-md border border-border bg-muted px-2 py-0.5 text-[11px] text-secondary-foreground">
                                                    {gf.category}
                                                </span>
                                            {/if}
                                            <span class="text-sm font-semibold text-foreground">{gf.title}</span>
                                        </div>
                                        <p class="text-xs leading-relaxed text-muted-foreground">{gf.description}</p>
                                    </div>
                                {/each}
                            </div>
                        {:else}
                            <div class="p-5 flex items-center gap-2.5 text-xs text-muted-foreground">
                                <ShieldCheck class="size-5 shrink-0 text-[var(--tr-signal-safe)]" />
                                <span>No security findings triggered during this passive website scan.</span>
                            </div>
                        {/if}
                    </section>
                </article>
            {/if}
        </section>

        <!-- 4-Step Automated Pipeline -->
        <section id="pipeline" class="scroll-mt-20 border-t border-border py-14">
            <div data-reveal style="--rd: 0ms;" class="mb-8 flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h2 class="text-xl sm:text-2xl font-semibold tracking-tight text-foreground">
                        Automated detection pipeline
                    </h2>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Every submitted URL passes through four sequential inspection and persistence stages.
                    </p>
                </div>
                <Link
                    href={toUrl(scansIndex())}
                    class="inline-flex items-center gap-1.5 text-sm font-medium text-primary hover:underline"
                >
                    <span>Open Link Scanner Console</span>
                    <ArrowRight class="size-4" />
                </Link>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                {#each pipelineStages as stage, idx (stage.step)}
                    <div
                        data-reveal
                        style="--rd: {idx * 80}ms;"
                        class="tr-panel p-5 transition-[border-color,transform] duration-200 hover:-translate-y-0.5 hover:border-ring/50 flex flex-col gap-2.5"
                    >
                        <span class="font-mono text-xs font-semibold text-primary">
                            STAGE {stage.step}
                        </span>
                        <h3 class="text-base font-semibold text-foreground">
                            {stage.title}
                        </h3>
                        <p class="text-sm leading-relaxed text-muted-foreground">
                            {stage.description}
                        </p>
                    </div>
                {/each}
            </div>
        </section>

        <!-- Detection Scope & Risk Scoring Reference -->
        <section id="scope" class="scroll-mt-20 border-t border-border py-14 grid grid-cols-1 gap-8 lg:grid-cols-12">
            <!-- Left: 5 Core Web Threat Categories -->
            <div data-reveal style="--rd: 0ms;" class="lg:col-span-7 space-y-5">
                <div>
                    <h2 class="text-xl sm:text-2xl font-semibold tracking-tight text-foreground">
                        Supported threat categories
                    </h2>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Normalized findings are classified into five web-focused threat domains with passive, non-intrusive inspection.
                    </p>
                </div>

                <div class="tr-panel divide-y divide-border overflow-clip">
                    {#each threatCategories as cat (cat.name)}
                        <div class="p-4 sm:px-5 flex flex-col sm:flex-row sm:items-start gap-2 sm:gap-5">
                            <div class="sm:w-44 shrink-0 flex items-center gap-2 text-sm font-semibold text-foreground">
                                <CheckCircle2 class="size-4 shrink-0 text-primary" />
                                <span>{cat.name}</span>
                            </div>
                            <p class="text-sm leading-relaxed text-muted-foreground">
                                {cat.method}
                            </p>
                        </div>
                    {/each}
                </div>
            </div>

            <!-- Right: Empirical Risk Formula -->
            <div id="risk-model" data-reveal style="--rd: 120ms;" class="scroll-mt-20 lg:col-span-5 space-y-5">
                <div>
                    <h2 class="text-xl sm:text-2xl font-semibold tracking-tight text-foreground">
                        Empirical risk scoring
                    </h2>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Findings are prioritized deterministically using Likelihood (L), Impact (I), and Asset Criticality (A) on a 1 to 5 scale.
                    </p>
                </div>

                <div class="tr-panel overflow-clip">
                    <div class="p-5 space-y-5">
                        <div class="rounded-lg border border-[var(--tr-command-border)] bg-[var(--tr-surface-subtle)] px-4 py-3 text-center font-mono text-sm sm:text-base font-semibold text-primary">
                            R = (0.40L + 0.40I + 0.20A) × 20
                        </div>

                        <div class="space-y-3.5">
                            {#each riskTiers as rt, idx (rt.tier)}
                                <div class="space-y-1.5">
                                    <div class="flex items-center justify-between text-xs">
                                        <span class="font-semibold text-foreground">{rt.tier}</span>
                                        <span class="font-mono text-muted-foreground tr-tabular">{rt.range}</span>
                                    </div>
                                    <div class="h-1.5 w-full overflow-hidden rounded-full bg-muted">
                                        <div
                                            class="risk-tier-bar h-full rounded-full"
                                            style="--bar-w: {rt.bar}; --bar-delay: {180 + idx * 90}ms; background-color: {rt.color};"
                                        ></div>
                                    </div>
                                    <p class="text-xs text-muted-foreground">{rt.desc}</p>
                                </div>
                            {/each}
                        </div>
                    </div>

                    <div class="border-t border-border bg-[var(--tr-surface-subtle)] grid grid-cols-2 divide-x divide-border text-center">
                        <div class="p-4">
                            <div class="tr-kpi-value text-lg text-foreground">3</div>
                            <div class="text-[11px] text-muted-foreground">RBAC Security Roles</div>
                        </div>
                        <div class="p-4">
                            <div class="tr-kpi-value text-lg text-foreground">10</div>
                            <div class="text-[11px] text-muted-foreground">Enforced Permissions</div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Authorized Operator Entry Bar -->
        <section class="border-t border-border py-12">
            <div data-reveal style="--rd: 0ms;" class="tr-panel p-6 sm:p-7 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-5">
                <div class="space-y-1">
                    <h2 class="text-lg font-semibold text-foreground">
                        Authorized Security Operations Workspace
                    </h2>
                    <p class="text-sm text-muted-foreground">
                        Sign in to view full scan history, inspect raw JSONB telemetry, triage threat findings, and manage escalated incidents.
                    </p>
                </div>
                <div class="flex shrink-0 flex-wrap items-center gap-2.5">
                    <Link
                        href={toUrl(dashboard())}
                        class="inline-flex h-10 items-center gap-2 rounded-lg bg-primary px-4 text-sm font-semibold text-primary-foreground transition-all hover:brightness-110"
                    >
                        <span>Open SOC Dashboard</span>
                        <ArrowRight class="size-4" />
                    </Link>
                    {#if !auth?.user}
                        <Link
                            href={toUrl(register())}
                            class="inline-flex h-10 items-center rounded-lg border border-border bg-secondary px-4 text-sm font-medium text-secondary-foreground transition-colors hover:bg-accent"
                        >
                            Register Account
                        </Link>
                    {/if}
                </div>
            </div>
        </section>
    </main>

    <footer class="border-t border-border bg-[var(--tr-surface-subtle)]/70">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 py-6 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-muted-foreground">
            <div class="flex items-center gap-2">
                <AppLogoIcon class="size-4" />
                <span class="font-medium text-foreground">ThreatRadar</span>
                <span>·</span>
                <span>Website Threat Detection and Management System</span>
            </div>
            <div>© {currentYear} ThreatRadar. All operator actions audited.</div>
        </div>
    </footer>
</div>

<style>
    :global(html) {
        scroll-behavior: smooth;
    }

    :global([data-reveal]) {
        opacity: 0;
        transform: translateY(18px);
        transition:
            opacity 0.6s cubic-bezier(0.22, 0.7, 0.2, 1),
            transform 0.6s cubic-bezier(0.22, 0.7, 0.2, 1);
        transition-delay: var(--rd, 0ms);
        will-change: opacity, transform;
    }

    :global([data-reveal].in) {
        opacity: 1;
        transform: none;
    }

    .risk-tier-bar {
        width: 0;
        transition: width 0.8s cubic-bezier(0.22, 0.7, 0.2, 1);
        transition-delay: var(--bar-delay, 0ms);
    }

    :global(#risk-model.in) .risk-tier-bar {
        width: var(--bar-w);
    }

    @media (prefers-reduced-motion: reduce) {
        :global(html) {
            scroll-behavior: auto;
        }

        :global([data-reveal]) {
            opacity: 1 !important;
            transform: none !important;
            transition: none !important;
        }

        .risk-tier-bar {
            width: var(--bar-w) !important;
            transition: none !important;
        }
    }
</style>
