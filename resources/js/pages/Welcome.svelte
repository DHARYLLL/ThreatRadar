<script lang="ts">
    import { Link, page, router } from '@inertiajs/svelte';
    import { onMount } from 'svelte';
    import AlertTriangle from '@lucide/svelte/icons/alert-triangle';
    import ArrowRight from '@lucide/svelte/icons/arrow-right';
    import CheckCircle2 from '@lucide/svelte/icons/check-circle-2';
    import Globe from '@lucide/svelte/icons/globe';
    import Lock from '@lucide/svelte/icons/lock';
    import Menu from '@lucide/svelte/icons/menu';
    import Radar from '@lucide/svelte/icons/radar';
    import Search from '@lucide/svelte/icons/search';
    import Server from '@lucide/svelte/icons/server';
    import Shield from '@lucide/svelte/icons/shield';
    import ShieldAlert from '@lucide/svelte/icons/shield-alert';
    import ShieldCheck from '@lucide/svelte/icons/shield-check';
    import X from '@lucide/svelte/icons/x';
    import XCircle from '@lucide/svelte/icons/x-circle';
    import AppHead from '@/components/AppHead.svelte';
    import AppLogoIcon from '@/components/AppLogoIcon.svelte';
    import FormFieldError from '@/components/threatradar/FormFieldError.svelte';
    import PlanetCanvas from '@/components/threatradar/PlanetCanvas.svelte';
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

<div class="relative z-10 min-h-[100dvh] text-[#F4F6FB]" id="top">
    <!-- Sticky Portal Navigation -->
    <header class="sticky top-0 z-40 border-b border-white/[0.08] bg-[#07090F]/88 backdrop-blur-md">
        <nav class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-4 sm:px-6" aria-label="Primary navigation">
            <a href="#top" class="flex shrink-0 items-center gap-2.5">
                <div class="flex size-9 items-center justify-center rounded-lg border border-white/12 bg-[#0E1629]">
                    <AppLogoIcon class="size-7" />
                </div>
                <div class="leading-tight">
                    <span class="block text-base font-bold tracking-tight text-[#F4F6FB]">
                        Threat<span class="text-[#38BDF8]">Radar</span>
                    </span>
                    <span class="hidden sm:block text-[10.5px] font-medium text-[#6B7280]">
                        Website Threat Detection System
                    </span>
                </div>
            </a>

            <ul class="hidden md:flex items-center gap-6 text-sm font-medium text-[#98A2B3]">
                <li><a href="#scanner" class="transition-colors hover:text-[#F4F6FB]">Quick Scan</a></li>
                <li><a href="#pipeline" class="transition-colors hover:text-[#F4F6FB]">Pipeline</a></li>
                <li><a href="#scope" class="transition-colors hover:text-[#F4F6FB]">Detection Scope</a></li>
                <li><a href="#risk-model" class="transition-colors hover:text-[#F4F6FB]">Risk Model</a></li>
                <li>
                    <Link href={toUrl(scansIndex())} class="transition-colors hover:text-[#F4F6FB]">
                        Link Scanner
                    </Link>
                </li>
            </ul>

            <div class="flex shrink-0 items-center gap-2">
                <Link
                    href={toUrl(dashboard())}
                    class="inline-flex h-9 items-center rounded-lg border border-white/14 bg-[#141B2B] px-3.5 text-xs sm:text-sm font-medium text-[#F4F6FB] transition-colors hover:bg-[#1B2438] hover:border-white/24"
                >
                    SOC Dashboard
                </Link>
                {#if !auth?.user}
                    <Link
                        href={toUrl(login())}
                        class="inline-flex h-9 items-center rounded-lg bg-[#38BDF8] px-3.5 text-xs sm:text-sm font-semibold text-[#031525] transition-colors hover:bg-[#5CC9FA]"
                    >
                        Sign In
                    </Link>
                {/if}
                <button
                    type="button"
                    class="inline-flex md:hidden size-9 items-center justify-center rounded-lg border border-white/14 bg-[#141B2B] text-[#F4F6FB] cursor-pointer"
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
            <div id="portal-mobile-nav" class="md:hidden border-t border-white/[0.08] bg-[#0A0D16] px-4 py-3 flex flex-col gap-1 text-sm font-medium text-[#98A2B3]">
                <a href="#scanner" class="rounded-lg px-3 py-2 hover:bg-white/[0.05] hover:text-[#F4F6FB]" onclick={() => (mobileMenuOpen = false)}>Quick Scan</a>
                <a href="#pipeline" class="rounded-lg px-3 py-2 hover:bg-white/[0.05] hover:text-[#F4F6FB]" onclick={() => (mobileMenuOpen = false)}>Pipeline</a>
                <a href="#scope" class="rounded-lg px-3 py-2 hover:bg-white/[0.05] hover:text-[#F4F6FB]" onclick={() => (mobileMenuOpen = false)}>Detection Scope</a>
                <a href="#risk-model" class="rounded-lg px-3 py-2 hover:bg-white/[0.05] hover:text-[#F4F6FB]" onclick={() => (mobileMenuOpen = false)}>Risk Model</a>
                <Link href={toUrl(scansIndex())} class="rounded-lg px-3 py-2 hover:bg-white/[0.05] hover:text-[#F4F6FB]" onclick={() => (mobileMenuOpen = false)}>Link Scanner</Link>
            </div>
        {/if}
    </header>

    <main class="mx-auto max-w-6xl px-4 sm:px-6">
        <!-- Tool-First Website Threat Scanner Workspace -->
        <section id="scanner" class="scroll-mt-20 pt-12 pb-14 sm:pt-16 sm:pb-20">
            <div class="mx-auto max-w-3xl text-center space-y-4">
                <div data-reveal style="--rd: 0ms;" class="inline-flex items-center gap-2 rounded-md border border-[#38BDF8]/25 bg-[#38BDF8]/10 px-3 py-1 text-xs font-medium text-[#7DD3FC]">
                    <Radar class="size-3.5 text-[#38BDF8]" />
                    <span>Passive URL Analysis &amp; SOC Triage Portal</span>
                </div>

                <h1 data-reveal style="--rd: 70ms;" class="text-3xl sm:text-5xl font-extrabold tracking-tight text-[#F4F6FB] leading-[1.1]">
                    Website Threat Scanner
                </h1>

                <p data-reveal style="--rd: 140ms;" class="mx-auto max-w-[58ch] text-sm sm:text-base leading-relaxed text-[#98A2B3]">
                    Submit a website URL to inspect phishing indicators, SSL/TLS posture, HTTP security headers, DNS records, and VirusTotal reputation without active exploitation.
                </p>
            </div>

            <!-- Elevated Quick Scan Workbench -->
            <div data-reveal style="--rd: 200ms;" class="mx-auto mt-8 max-w-3xl rounded-xl border border-white/12 bg-[#0E131F] p-5 sm:p-6 shadow-[inset_0_1px_0_rgba(255,255,255,0.05),0_24px_60px_-20px_rgba(0,0,0,0.8)]">
                <form onsubmit={handleQuickScan} class="space-y-3">
                    <label for="welcome-scan-url" class="block text-xs font-semibold uppercase tracking-wider text-[#98A2B3]">
                        Target Website URL
                    </label>
                    <div class="flex flex-col sm:flex-row gap-2.5">
                        <div class="relative flex-1">
                            <Search class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 size-4 text-[#6B7280]" />
                            <input
                                id="welcome-scan-url"
                                type="text"
                                bind:value={quickUrl}
                                placeholder="https://example.com"
                                required
                                class="h-11 w-full rounded-lg border border-white/14 bg-[#07090F] pl-10 pr-4 font-mono text-sm text-[#F4F6FB] placeholder:text-[#6B7280] transition-colors hover:border-white/24 focus-visible:border-[#38BDF8] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#38BDF8]/25"
                                aria-invalid={pageErrors?.url ? 'true' : undefined}
                                aria-describedby={pageErrors?.url ? 'welcome-scan-error' : undefined}
                            />
                        </div>
                        <button
                            type="submit"
                            disabled={isQuickScanning}
                            class="inline-flex h-11 shrink-0 items-center justify-center gap-2 rounded-lg bg-[#38BDF8] px-6 text-sm font-semibold text-[#031525] transition-colors hover:bg-[#5CC9FA] active:translate-y-px disabled:opacity-60 cursor-pointer"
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
                <div class="mt-5 border-t border-white/[0.08] pt-4 flex flex-wrap items-center justify-between gap-3 text-xs text-[#98A2B3]">
                    <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
                        <span class="inline-flex items-center gap-1.5"><ShieldAlert class="size-3.5 text-[#38BDF8]" /> Phishing Heuristics</span>
                        <span class="inline-flex items-center gap-1.5"><Lock class="size-3.5 text-[#38BDF8]" /> SSL/TLS Audit</span>
                        <span class="inline-flex items-center gap-1.5"><Shield class="size-3.5 text-[#38BDF8]" /> Security Headers</span>
                        <span class="inline-flex items-center gap-1.5"><Globe class="size-3.5 text-[#38BDF8]" /> DNS / SPF / DMARC</span>
                        <span class="inline-flex items-center gap-1.5"><Server class="size-3.5 text-[#38BDF8]" /> VirusTotal Lookup</span>
                    </div>
                    <span class="font-mono text-[11px] text-[#6B7280]">SSRF Protected · Passive Only</span>
                </div>
            </div>

            {#if quickScanResult}
                <article
                    aria-label="Full website threat scan report"
                    class="mx-auto mt-6 max-w-5xl rounded-xl border border-[#38BDF8]/30 bg-[#0E131F] overflow-hidden shadow-[inset_0_1px_0_rgba(255,255,255,0.05),0_24px_60px_-20px_rgba(0,0,0,0.85)]"
                >
                    <!-- Report Header -->
                    <div class="border-b border-white/[0.08] bg-[#0A0F1B] p-5 sm:p-6 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                        <div class="min-w-0 space-y-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono text-xs font-semibold text-[#38BDF8]">
                                    {quickScanResult.scan_number}
                                </span>
                                <ThreatBadge variant={getVerdictVariant(quickScanResult.verdict)} size="sm">
                                    {quickScanResult.verdict}
                                </ThreatBadge>
                                <span class="rounded-md border border-white/10 bg-white/[0.04] px-2 py-0.5 font-mono text-[11px] uppercase text-[#98A2B3]">
                                    Read-Only Guest Report
                                </span>
                            </div>
                            <h2 class="font-mono text-base sm:text-lg font-bold text-[#F4F6FB] break-all">
                                {quickScanResult.normalized_url}
                            </h2>
                            <p class="text-xs text-[#98A2B3] tr-tabular">
                                Domain: <span class="font-mono text-[#CBD5E1]">{quickScanResult.domain}</span>
                                <span class="mx-1.5 text-white/20">|</span>
                                Resolved IP: <span class="font-mono text-[#CBD5E1]">{quickScanResult.resolved_ip ?? 'Unresolved'}</span>
                                <span class="mx-1.5 text-white/20">|</span>
                                HTTP: <span class="font-mono text-[#CBD5E1]">{quickScanResult.http_status_code ?? '-'}</span>
                                <span class="mx-1.5 text-white/20">|</span>
                                Completed: {formatScanTimestamp(quickScanResult.completed_at)}
                            </p>
                        </div>

                        <Link
                            href={toUrl(auth?.user ? scansIndex() : login())}
                            class="inline-flex h-9 shrink-0 items-center justify-center gap-1.5 rounded-lg bg-[#38BDF8] px-4 text-xs font-semibold text-[#031525] transition-colors hover:bg-[#5CC9FA]"
                        >
                            <span>{auth?.user ? 'Open SOC Console' : 'Sign In for History & Escalation'}</span>
                            <ArrowRight class="size-3.5" />
                        </Link>
                    </div>

                    <!-- Composite Risk Score Bar & Summary Counters -->
                    <div class="border-b border-white/[0.08] p-5 sm:px-6 grid grid-cols-1 gap-5 lg:grid-cols-12 items-center">
                        <div class="lg:col-span-5 space-y-2">
                            <div class="flex items-baseline justify-between">
                                <span class="text-xs font-semibold uppercase tracking-wider text-[#98A2B3]">
                                    Composite Risk Score
                                </span>
                                <span class="font-mono text-2xl font-bold tr-tabular" style="color: {guestScoreColor};">
                                    {guestScore.toFixed(1)} <span class="text-xs font-normal text-[#6B7280]">/ 100</span>
                                </span>
                            </div>
                            <div
                                class="h-2.5 w-full overflow-hidden rounded-full bg-white/[0.06]"
                                role="progressbar"
                                aria-label="Composite website risk score"
                                aria-valuemin={0}
                                aria-valuemax={100}
                                aria-valuenow={guestScore}
                            >
                                <div
                                    class="h-full rounded-full transition-all duration-300"
                                    style="width: {guestScore}%; background-color: {guestScoreColor};"
                                ></div>
                            </div>
                        </div>

                        <div class="lg:col-span-7 grid grid-cols-2 sm:grid-cols-4 gap-3">
                            <div class="rounded-lg border border-white/[0.07] bg-[#090D16] p-3">
                                <div class="text-[11px] text-[#98A2B3]">HTTP Status</div>
                                <div class="mt-0.5 font-mono text-base font-semibold text-[#F4F6FB] tr-tabular">
                                    {quickScanResult.http_status_code ?? '-'}
                                </div>
                            </div>
                            <div class="rounded-lg border border-white/[0.07] bg-[#090D16] p-3">
                                <div class="text-[11px] text-[#98A2B3]">Findings</div>
                                <div class="mt-0.5 font-mono text-base font-semibold text-[#F4F6FB] tr-tabular">
                                    {quickScanResult.findings_count}
                                </div>
                            </div>
                            <div class="rounded-lg border border-white/[0.07] bg-[#090D16] p-3">
                                <div class="text-[11px] text-[#98A2B3]">Redirect Hops</div>
                                <div class="mt-0.5 font-mono text-base font-semibold text-[#F4F6FB] tr-tabular">
                                    {Array.isArray(guestHttp.redirect_chain) ? guestHttp.redirect_chain.length : 0}
                                </div>
                            </div>
                            <div class="rounded-lg border border-white/[0.07] bg-[#090D16] p-3">
                                <div class="text-[11px] text-[#98A2B3]">Heuristic Flags</div>
                                <div class="mt-0.5 font-mono text-base font-semibold text-[#F4F6FB] tr-tabular">
                                    {Array.isArray(guestHeuristics.flags) ? guestHeuristics.flags.length : 0}
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 4-Panel Technical Diagnostic Breakdown -->
                    <div class="grid grid-cols-1 gap-5 p-5 sm:p-6 lg:grid-cols-2 border-b border-white/[0.08]">
                        <!-- SSL/TLS Certificate -->
                        <section class="rounded-lg border border-white/[0.08] bg-[#090D16] p-4 space-y-3">
                            <div class="flex items-center justify-between border-b border-white/[0.08] pb-2.5">
                                <h3 class="text-sm font-semibold text-[#F4F6FB]">SSL / TLS Certificate</h3>
                                {#if guestSsl.valid}
                                    <span class="inline-flex items-center gap-1.5 text-xs font-medium text-[#34D399]">
                                        <CheckCircle2 class="size-4" /> Valid Certificate
                                    </span>
                                {:else if guestSsl.checked === false}
                                    <span class="inline-flex items-center gap-1.5 text-xs font-medium text-[#FBBF24]">
                                        <AlertTriangle class="size-4" /> Not Checked
                                    </span>
                                {:else}
                                    <span class="inline-flex items-center gap-1.5 text-xs font-medium text-[#FDA4AF]">
                                        <XCircle class="size-4" /> Invalid / Missing HTTPS
                                    </span>
                                {/if}
                            </div>
                            <dl class="space-y-2 text-xs">
                                <div class="flex justify-between gap-4 border-b border-white/[0.05] pb-1.5">
                                    <dt class="text-[#98A2B3]">Issuer</dt>
                                    <dd class="font-mono text-[#F4F6FB] text-right">{guestSsl.issuer ?? '-'}</dd>
                                </div>
                                <div class="flex justify-between gap-4 border-b border-white/[0.05] pb-1.5">
                                    <dt class="text-[#98A2B3]">Subject / CN</dt>
                                    <dd class="font-mono text-[#F4F6FB] text-right">{guestSsl.subject ?? '-'}</dd>
                                </div>
                                <div class="flex justify-between gap-4 border-b border-white/[0.05] pb-1.5">
                                    <dt class="text-[#98A2B3]">Valid Until</dt>
                                    <dd class="font-mono text-[#F4F6FB] text-right tr-tabular">{guestSsl.valid_to ?? '-'}</dd>
                                </div>
                                <div class="flex justify-between gap-4">
                                    <dt class="text-[#98A2B3]">Days Remaining</dt>
                                    <dd class="font-mono text-[#F4F6FB] tr-tabular">{guestSsl.days_until_expiry ?? '-'}</dd>
                                </div>
                            </dl>
                        </section>

                        <!-- HTTP Security Headers Checklist -->
                        <section class="rounded-lg border border-white/[0.08] bg-[#090D16] p-4 space-y-3">
                            <div class="flex items-center justify-between border-b border-white/[0.08] pb-2.5">
                                <h3 class="text-sm font-semibold text-[#F4F6FB]">HTTP Security Headers</h3>
                                <span class="font-mono text-xs text-[#98A2B3] tr-tabular">
                                    {guestHeaderEntries.filter(([, h]) => h.present).length} / {guestHeaderEntries.length} Present
                                </span>
                            </div>
                            {#if guestHeaderEntries.length > 0}
                                <div class="divide-y divide-white/[0.05]">
                                    {#each guestHeaderEntries as [key, h] (key)}
                                        <div class="py-1.5 flex items-center justify-between gap-3 text-xs">
                                            <div class="flex items-center gap-2 min-w-0">
                                                {#if h.present}
                                                    <CheckCircle2 class="size-3.5 shrink-0 text-[#34D399]" />
                                                {:else}
                                                    <XCircle class="size-3.5 shrink-0 text-[#F43F5E]" />
                                                {/if}
                                                <span class="font-mono text-[#F4F6FB] truncate">{h.label}</span>
                                            </div>
                                            <span class="shrink-0 font-mono text-[11px] {h.present ? 'text-[#6EE7B7]' : 'text-[#FDA4AF]'}">
                                                {h.present ? 'Present' : 'Missing'}
                                            </span>
                                        </div>
                                    {/each}
                                </div>
                            {:else}
                                <p class="text-xs text-[#6B7280]">No HTTP security header telemetry captured.</p>
                            {/if}
                        </section>

                        <!-- DNS, Email Auth & Redirects -->
                        <section class="rounded-lg border border-white/[0.08] bg-[#090D16] p-4 space-y-3">
                            <div class="border-b border-white/[0.08] pb-2.5">
                                <h3 class="text-sm font-semibold text-[#F4F6FB]">DNS, Email Auth &amp; Redirects</h3>
                            </div>
                            <dl class="space-y-2 text-xs">
                                <div class="flex justify-between gap-4 border-b border-white/[0.05] pb-1.5">
                                    <dt class="text-[#98A2B3]">SPF Record</dt>
                                    <dd class="font-mono {guestDns.has_spf ? 'text-[#6EE7B7]' : 'text-[#FDE68A]'}">
                                        {guestDns.has_spf ? 'Configured' : 'Missing'}
                                    </dd>
                                </div>
                                <div class="flex justify-between gap-4 border-b border-white/[0.05] pb-1.5">
                                    <dt class="text-[#98A2B3]">DMARC Policy</dt>
                                    <dd class="font-mono {guestDns.has_dmarc ? 'text-[#6EE7B7]' : 'text-[#FDE68A]'}">
                                        {guestDns.has_dmarc ? 'Configured' : 'Missing'}
                                    </dd>
                                </div>
                                <div class="flex justify-between gap-4">
                                    <dt class="text-[#98A2B3]">Final Destination</dt>
                                    <dd class="max-w-[260px] truncate font-mono text-[#CBD5E1]">
                                        {quickScanResult.final_url ?? quickScanResult.normalized_url}
                                    </dd>
                                </div>
                            </dl>
                        </section>

                        <!-- VirusTotal Threat Intelligence -->
                        <section class="rounded-lg border border-white/[0.08] bg-[#090D16] p-4 space-y-3">
                            <div class="flex items-center justify-between border-b border-white/[0.08] pb-2.5">
                                <h3 class="text-sm font-semibold text-[#F4F6FB]">VirusTotal Intelligence</h3>
                                <span class="font-mono text-[11px] uppercase text-[#98A2B3]">
                                    {guestVirusTotal.status ?? 'Not Configured'}
                                </span>
                            </div>
                            {#if guestVirusTotal.status === 'completed' || guestVirusTotal.malicious !== undefined}
                                <div class="grid grid-cols-3 gap-2.5">
                                    <div class="rounded-md border border-white/[0.07] bg-[#0E131F] p-2.5 text-center">
                                        <div class="font-mono text-lg font-bold text-[#FDA4AF] tr-tabular">{guestVirusTotal.malicious ?? 0}</div>
                                        <div class="text-[11px] text-[#98A2B3]">Malicious</div>
                                    </div>
                                    <div class="rounded-md border border-white/[0.07] bg-[#0E131F] p-2.5 text-center">
                                        <div class="font-mono text-lg font-bold text-[#FDE68A] tr-tabular">{guestVirusTotal.suspicious ?? 0}</div>
                                        <div class="text-[11px] text-[#98A2B3]">Suspicious</div>
                                    </div>
                                    <div class="rounded-md border border-white/[0.07] bg-[#0E131F] p-2.5 text-center">
                                        <div class="font-mono text-lg font-bold text-[#6EE7B7] tr-tabular">{guestVirusTotal.harmless ?? 0}</div>
                                        <div class="text-[11px] text-[#98A2B3]">Harmless</div>
                                    </div>
                                </div>
                            {:else}
                                <p class="text-xs leading-relaxed text-[#98A2B3]">
                                    {guestVirusTotal.message ?? 'VirusTotal API key is not configured. Built-in passive analyzers ran locally.'}
                                </p>
                            {/if}
                        </section>
                    </div>

                    <!-- Detected Findings -->
                    <div class="p-5 sm:p-6 space-y-3">
                        <div class="flex items-center justify-between">
                            <h3 class="text-sm font-semibold text-[#F4F6FB]">
                                Detected Threat Findings ({guestFindings.length})
                            </h3>
                            <span class="text-xs text-[#6B7280]">
                                Sign in to save scan history, inspect raw JSONB telemetry, or escalate to an incident.
                            </span>
                        </div>

                        {#if guestFindings.length > 0}
                            <div class="rounded-lg border border-white/[0.08] bg-[#090D16] divide-y divide-white/[0.06]">
                                {#each guestFindings as gf, fidx (`${gf.title}-${fidx}`)}
                                    <div class="p-4 space-y-1.5">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <ThreatBadge variant={getVerdictVariant(gf.severity)} size="sm">
                                                {gf.severity}
                                            </ThreatBadge>
                                            {#if gf.category}
                                                <span class="rounded-md border border-white/10 bg-white/[0.04] px-2 py-0.5 text-[11px] text-[#CBD5E1]">
                                                    {gf.category}
                                                </span>
                                            {/if}
                                            <span class="text-sm font-semibold text-[#F4F6FB]">{gf.title}</span>
                                        </div>
                                        <p class="text-xs leading-relaxed text-[#98A2B3]">{gf.description}</p>
                                    </div>
                                {/each}
                            </div>
                        {:else}
                            <div class="rounded-lg border border-white/[0.08] bg-[#090D16] p-5 flex items-center gap-2.5 text-xs text-[#98A2B3]">
                                <ShieldCheck class="size-5 shrink-0 text-[#34D399]" />
                                <span>No security findings triggered during this passive website scan.</span>
                            </div>
                        {/if}
                    </div>
                </article>
            {/if}
        </section>

        <!-- 4-Step Automated Pipeline -->
        <section id="pipeline" class="scroll-mt-20 border-t border-white/[0.08] py-14">
            <div data-reveal style="--rd: 0ms;" class="mb-8 flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h2 class="text-xl sm:text-2xl font-bold tracking-tight text-[#F4F6FB]">
                        Automated detection pipeline
                    </h2>
                    <p class="mt-1 text-sm text-[#98A2B3]">
                        Every submitted URL passes through four sequential inspection and persistence stages.
                    </p>
                </div>
                <Link
                    href={toUrl(scansIndex())}
                    class="inline-flex items-center gap-1.5 text-sm font-medium text-[#38BDF8] hover:underline"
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
                        class="rounded-xl border border-white/[0.08] bg-[#0E131F] p-5 shadow-[inset_0_1px_0_rgba(255,255,255,0.04)] transition-[border-color,transform] duration-200 hover:-translate-y-0.5 hover:border-white/16 flex flex-col gap-2.5"
                    >
                        <span class="font-mono text-xs font-semibold text-[#38BDF8]">
                            STAGE {stage.step}
                        </span>
                        <h3 class="text-base font-semibold text-[#F4F6FB]">
                            {stage.title}
                        </h3>
                        <p class="text-sm leading-relaxed text-[#98A2B3]">
                            {stage.description}
                        </p>
                    </div>
                {/each}
            </div>
        </section>

        <!-- Detection Scope & Risk Scoring Reference -->
        <section id="scope" class="scroll-mt-20 border-t border-white/[0.08] py-14 grid grid-cols-1 gap-8 lg:grid-cols-12">
            <!-- Left: 5 Core Web Threat Categories -->
            <div data-reveal style="--rd: 0ms;" class="lg:col-span-7 space-y-5">
                <div>
                    <h2 class="text-xl sm:text-2xl font-bold tracking-tight text-[#F4F6FB]">
                        Supported threat categories
                    </h2>
                    <p class="mt-1 text-sm text-[#98A2B3]">
                        Normalized findings are classified into five web-focused threat domains with passive, non-intrusive inspection.
                    </p>
                </div>

                <div class="rounded-xl border border-white/[0.08] bg-[#0E131F] divide-y divide-white/[0.06] overflow-hidden">
                    {#each threatCategories as cat (cat.name)}
                        <div class="p-4 sm:px-5 flex flex-col sm:flex-row sm:items-start gap-2 sm:gap-5">
                            <div class="sm:w-44 shrink-0 flex items-center gap-2 text-sm font-semibold text-[#F4F6FB]">
                                <CheckCircle2 class="size-4 shrink-0 text-[#38BDF8]" />
                                <span>{cat.name}</span>
                            </div>
                            <p class="text-sm leading-relaxed text-[#98A2B3]">
                                {cat.method}
                            </p>
                        </div>
                    {/each}
                </div>
            </div>

            <!-- Right: Empirical Risk Formula -->
            <div id="risk-model" data-reveal style="--rd: 120ms;" class="scroll-mt-20 lg:col-span-5 space-y-5">
                <div>
                    <h2 class="text-xl sm:text-2xl font-bold tracking-tight text-[#F4F6FB]">
                        Empirical risk scoring
                    </h2>
                    <p class="mt-1 text-sm text-[#98A2B3]">
                        Findings are prioritized deterministically using Likelihood (L), Impact (I), and Asset Criticality (A) on a 1 to 5 scale.
                    </p>
                </div>

                <div class="rounded-xl border border-white/[0.08] bg-[#0E131F] p-5 space-y-5 shadow-[inset_0_1px_0_rgba(255,255,255,0.04)]">
                    <div class="rounded-lg border border-[#38BDF8]/25 bg-[#090D16] px-4 py-3 text-center font-mono text-sm sm:text-base font-semibold text-[#7DD3FC]">
                        R = (0.40L + 0.40I + 0.20A) × 20
                    </div>

                    <div class="space-y-3.5">
                        {#each riskTiers as rt, idx (rt.tier)}
                            <div class="space-y-1.5">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="font-semibold text-[#F4F6FB]">{rt.tier}</span>
                                    <span class="font-mono text-[#98A2B3] tr-tabular">{rt.range}</span>
                                </div>
                                <div class="h-1.5 w-full overflow-hidden rounded-full bg-white/[0.06]">
                                    <div
                                        class="risk-tier-bar h-full rounded-full"
                                        style="--bar-w: {rt.bar}; --bar-delay: {180 + idx * 90}ms; background-color: {rt.color};"
                                    ></div>
                                </div>
                                <p class="text-xs text-[#6B7280]">{rt.desc}</p>
                            </div>
                        {/each}
                    </div>

                    <div class="border-t border-white/[0.08] pt-4 grid grid-cols-2 gap-3 text-center">
                        <div class="rounded-lg border border-white/[0.06] bg-[#090D16] p-3">
                            <div class="font-mono text-lg font-bold text-[#F4F6FB] tr-tabular">4</div>
                            <div class="text-[11px] text-[#98A2B3]">RBAC Security Roles</div>
                        </div>
                        <div class="rounded-lg border border-white/[0.06] bg-[#090D16] p-3">
                            <div class="font-mono text-lg font-bold text-[#F4F6FB] tr-tabular">19</div>
                            <div class="text-[11px] text-[#98A2B3]">Enforced Permissions</div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Authorized Operator Entry Bar -->
        <section class="border-t border-white/[0.08] py-12">
            <div data-reveal style="--rd: 0ms;" class="rounded-xl border border-white/10 bg-[#0E131F] p-6 sm:p-7 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-5">
                <div class="space-y-1">
                    <h2 class="text-lg font-bold text-[#F4F6FB]">
                        Authorized Security Operations Workspace
                    </h2>
                    <p class="text-sm text-[#98A2B3]">
                        Sign in to view full scan history, inspect raw JSONB telemetry, review event correlations, and manage escalated incidents.
                    </p>
                </div>
                <div class="flex shrink-0 flex-wrap items-center gap-2.5">
                    <Link
                        href={toUrl(dashboard())}
                        class="inline-flex h-10 items-center gap-2 rounded-lg bg-[#38BDF8] px-4 text-sm font-semibold text-[#031525] transition-colors hover:bg-[#5CC9FA]"
                    >
                        <span>Open SOC Dashboard</span>
                        <ArrowRight class="size-4" />
                    </Link>
                    {#if !auth?.user}
                        <Link
                            href={toUrl(register())}
                            class="inline-flex h-10 items-center rounded-lg border border-white/14 bg-[#141B2B] px-4 text-sm font-medium text-[#F4F6FB] transition-colors hover:bg-[#1B2438]"
                        >
                            Register Account
                        </Link>
                    {/if}
                </div>
            </div>
        </section>
    </main>

    <footer class="border-t border-white/[0.08] bg-[#0A0D16]/70">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 py-6 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-[#6B7280]">
            <div class="flex items-center gap-2">
                <AppLogoIcon class="size-4" />
                <span class="font-medium text-[#98A2B3]">ThreatRadar</span>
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
