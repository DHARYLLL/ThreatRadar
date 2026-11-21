<script lang="ts">
    import { Link, page, router } from "@inertiajs/svelte";
    import { onMount } from "svelte";
    import AppHead from "@/components/AppHead.svelte";
    import PlanetCanvas from "@/components/threatradar/PlanetCanvas.svelte";
    import { toUrl } from "@/lib/utils";
    import { dashboard, login, register } from "@/routes";
    import { index as scansIndex, quick as quickScanRoute } from "@/routes/scans";

    const auth = $derived(page.props.auth);
    const quickScanResult = $derived((page.props as Record<string, any>).flash?.quick_scan_result ?? null);
    const pageErrors = $derived((page.props as Record<string, any>).errors ?? {});
    const currentYear = new Date().getFullYear();

    let quickUrl = $state("");
    let isQuickScanning = $state(false);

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

    const barHeights = [62, 88, 47, 95, 71, 80, 58];
    const dashRows = [
        { label: "Critical (80–100)", pct: "90%" },
        { label: "High (60–79.99)", pct: "72%" },
        { label: "Medium (40–59.99)", pct: "48%" },
        { label: "Low (20–39.99)", pct: "34%" },
    ];

    const statsList = [
        { value: "5", label: "Core threat categories" },
        { value: "22", label: "PostgreSQL 18 schema tables" },
        { value: "4", label: "System RBAC security roles" },
        { value: "19", label: "Enforced module permissions" },
    ];

    onMount(() => {
        const reduced = window.matchMedia(
            "(prefers-reduced-motion: reduce)",
        ).matches;
        const els = document.querySelectorAll<HTMLElement>("[data-reveal]");
        if (reduced) {
            els.forEach((el) => el.classList.add("in"));
            return;
        }
        const io = new IntersectionObserver(
            (entries) => {
                for (const entry of entries) {
                    if (entry.isIntersecting) {
                        entry.target.classList.add("in");
                        io.unobserve(entry.target);
                    }
                }
            },
            { threshold: 0.18, rootMargin: "0px 0px -8% 0px" },
        );
        els.forEach((el) => io.observe(el));
        return () => io.disconnect();
    });
</script>

<AppHead title="ThreatRadar — Detect Earlier, Respond Faster" />

<PlanetCanvas />

<div class="ascend-root page" id="top">
    <!-- SECTION 1 · HERO -->
    <header class="hero">
        <nav class="nav">
            <a href="#top" class="brand">
                <span class="brand-mark">▲</span>
                <span>ThreatRadar</span>
            </a>
            <div class="nav-links">
                <a href="#features">Capabilities</a>
                <a href="#solutions">Risk Engine</a>
                <a href="#cta">Operations</a>
                <Link href={toUrl(dashboard())}>Command Center</Link>
            </div>
            <div class="nav-actions">
                <Link href={toUrl(dashboard())} class="btn btn-ghost"
                    >SOC Console</Link
                >
                {#if !auth?.user}
                    <Link href={toUrl(login())} class="btn btn-ghost"
                        >Sign In</Link
                    >
                {/if}
            </div>
        </nav>

        <div class="hero-inner">
            <h1 class="hero-title" data-reveal style="--rd:60ms">
                Detect Earlier,<br />Not <em>Harder</em>
            </h1>
            <p class="hero-sub" data-reveal style="--rd:180ms">
                Paste any website URL to automatically inspect phishing heuristics,
                SSL/TLS certificates, HTTP security headers, DNS posture, and
                VirusTotal threat intelligence — with deterministic risk scoring
                and SOC incident escalation.
            </p>

            <!-- Public / Authenticated Quick Website Scan Bar -->
            <form
                onsubmit={handleQuickScan}
                class="quick-scan-form"
                data-reveal
                style="--rd:240ms; max-width: 720px; width: 100%; margin: 1.5rem auto 0.75rem; display: flex; flex-direction: column; gap: 0.65rem;"
            >
                <div style="display: flex; gap: 0.65rem; flex-wrap: wrap;">
                    <input
                        type="text"
                        bind:value={quickUrl}
                        placeholder="Paste a website URL to scan (e.g. https://example.com)..."
                        required
                        style="flex: 1; min-width: 240px; height: 3rem; padding: 0 1.1rem; border-radius: 999px; background: rgba(12, 18, 38, 0.75); border: 1px solid rgba(93, 240, 168, 0.35); color: #f3f6ff; font-size: 0.95rem; outline: none;"
                    />
                    <button
                        type="submit"
                        class="btn btn-primary"
                        disabled={isQuickScanning}
                        style="height: 3rem; cursor: pointer;"
                    >
                        <span>{isQuickScanning ? "Scanning URL..." : "Scan Website"}</span>
                    </button>
                </div>

                {#if pageErrors?.url}
                    <div
                        style="padding: 0.65rem 1rem; border-radius: 0.75rem; background: rgba(239, 68, 68, 0.16); border: 1px solid rgba(239, 68, 68, 0.4); color: #fca5a5; font-size: 0.85rem; text-align: left;"
                    >
                        {pageErrors.url}
                    </div>
                {/if}

                {#if quickScanResult}
                    <div
                        style="padding: 1rem 1.25rem; border-radius: 0.875rem; background: rgba(12, 18, 38, 0.82); border: 1px solid rgba(93, 240, 168, 0.35); text-align: left; display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 1rem;"
                    >
                        <div>
                            <div style="font-size: 0.75rem; font-family: monospace; color: #5df0a8;">
                                {quickScanResult.scan_number} · VERDICT: {String(quickScanResult.verdict).toUpperCase()}
                            </div>
                            <div style="font-size: 1rem; font-weight: 700; color: #f3f6ff; margin-top: 0.2rem;">
                                {quickScanResult.normalized_url}
                            </div>
                            <div style="font-size: 0.82rem; color: #9aa6c4; margin-top: 0.2rem;">
                                Risk Score: {quickScanResult.risk_score ?? 0} / 100 · Auto-Detected Findings: {quickScanResult.findings_count} · Domain: {quickScanResult.domain}
                            </div>
                        </div>
                        <Link href={toUrl(login())} class="btn btn-outline">
                            Sign In for Full SOC Report
                        </Link>
                    </div>
                {/if}
            </form>

            <div class="hero-actions" data-reveal style="--rd:300ms">
                <Link href={toUrl(scansIndex())} class="btn btn-primary">
                    <span>Open Link Scanner Console</span>
                    <svg
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    >
                        <path d="M5 12h14" />
                        <path d="m12 5 7 7-7 7" />
                    </svg>
                </Link>
                {#if auth?.user}
                    <a href="#features" class="btn btn-outline"
                        >Explore Architecture</a
                    >
                {:else}
                    <Link href={toUrl(login())} class="btn btn-outline"
                        >Operator Sign In</Link
                    >
                {/if}
            </div>
        </div>

        <div class="logos" data-reveal style="--rd:420ms">
            <div class="logos-label">
                Monitored across five core threat domains
            </div>
            <div class="logos-row">
                <span class="logo">Phishing</span>
                <span class="logo">Malware</span>
                <span class="logo">Brute Force</span>
                <span class="logo">Vulnerabilities</span>
                <span class="logo">Data Exposure</span>
                <span class="logo">VirusTotal Intel</span>
            </div>
        </div>
    </header>

    <!-- SECTION 2 · FEATURES -->
    <section class="section features" id="features">
        <div class="section-head">
            <span class="eyebrow" data-reveal style="--rd:0ms"
                >Everything in orbit</span
            >
            <h2 data-reveal style="--rd:80ms">
                One platform to run the entire threat defense engine
            </h2>
            <p data-reveal style="--rd:160ms">
                Stop stitching isolated alerts together. ThreatRadar unifies
                telemetry capture, event correlation, and deterministic risk
                scoring into a single surface your SOC team actually commands.
            </p>
        </div>

        <div class="feature-grid">
            <!-- 1. workflow -->
            <div class="card" data-reveal style="--rd:0ms">
                <div class="card-icon">
                    <svg
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.6"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    >
                        <rect x="3" y="3" width="6" height="6" rx="1.5" />
                        <rect x="15" y="15" width="6" height="6" rx="1.5" />
                        <path d="M6 9v3a3 3 0 0 0 3 3h3" />
                    </svg>
                </div>
                <h3>Event correlation</h3>
                <p>
                    Group related findings across IPs, domains, file hashes, and
                    timestamps into analytical leads with full review trails.
                </p>
            </div>

            <!-- 2. analytics -->
            <div class="card" data-reveal style="--rd:90ms">
                <div class="card-icon">
                    <svg
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.6"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    >
                        <path d="M4 19V5" />
                        <path d="M4 19h16" />
                        <path d="M8 16v-4" />
                        <path d="M13 16V8" />
                        <path d="M18 16v-7" />
                    </svg>
                </div>
                <h3>Mathematical risk</h3>
                <p>
                    Real-time risk calculation via R = (0.40L + 0.40I + 0.20A) ×
                    20 turns raw findings into objective remediation priority.
                </p>
            </div>

            <!-- 3. leads -->
            <div class="card" data-reveal style="--rd:180ms">
                <div class="card-icon">
                    <svg
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.6"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    >
                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                        <circle cx="9" cy="7" r="4" />
                        <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
                        <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                    </svg>
                </div>
                <h3>Incident response</h3>
                <p>
                    Assign responders, log containment actions, and track every
                    incident from initial detection through verified closure.
                </p>
            </div>

            <!-- 4. bolt -->
            <div class="card" data-reveal style="--rd:270ms">
                <div class="card-icon">
                    <svg
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.6"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    >
                        <path d="M13 2 3 14h9l-1 8 10-12h-9l1-8Z" />
                    </svg>
                </div>
                <h3>Multi-source ingestion</h3>
                <p>
                    Ingest security events from manual submissions and external
                    Wazuh connectors with immutable JSONB raw payloads.
                </p>
            </div>

            <!-- 5. shield -->
            <div class="card" data-reveal style="--rd:360ms">
                <div class="card-icon">
                    <svg
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.6"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    >
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z" />
                        <path d="m9 12 2 2 4-4" />
                    </svg>
                </div>
                <h3>Enterprise RBAC</h3>
                <p>
                    Granular module permissions across Administrator, Security
                    Analyst, Incident Responder, and Manager roles with
                    append-only audit logs.
                </p>
            </div>

            <!-- 6. globe -->
            <div class="card" data-reveal style="--rd:450ms">
                <div class="card-icon">
                    <svg
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.6"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    >
                        <circle cx="12" cy="12" r="10" />
                        <path d="M2 12h20" />
                        <path d="M12 2a15 15 0 0 1 0 20 15 15 0 0 1 0-20Z" />
                    </svg>
                </div>
                <h3>Asset intelligence</h3>
                <p>
                    Track organizational servers, endpoints, and INET addresses
                    with criticality ratings linked directly to threat findings.
                </p>
            </div>
        </div>
    </section>

    <!-- SECTION 3 · SHOWCASE + STATS -->
    <section class="section showcase" id="solutions">
        <div class="showcase-grid">
            <div class="showcase-copy">
                <span class="eyebrow" data-reveal style="--rd:0ms"
                    >Built for situational awareness</span
                >
                <h2 data-reveal style="--rd:90ms">
                    See the whole threat landscape in real time
                </h2>
                <p data-reveal style="--rd:180ms">
                    Every category, every indicator, every risk score — rendered
                    live. ThreatRadar gives operators the altitude to spot
                    critical exposures and the controls to contain them
                    immediately.
                </p>
                <div data-reveal style="--rd:270ms">
                    <Link href={toUrl(dashboard())} class="btn btn-primary">
                        <span>Explore the platform</span>
                        <svg
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        >
                            <path d="M5 12h14" />
                            <path d="m12 5 7 7-7 7" />
                        </svg>
                    </Link>
                </div>
            </div>

            <div class="dashboard" data-reveal style="--rd:160ms">
                <div class="dash-top">
                    <span class="dash-title"
                        >Threat Telemetry · R = (0.4L + 0.4I + 0.2A) × 20</span
                    >
                    <span class="dash-live">
                        <span class="dash-dot"></span>
                        Live
                    </span>
                </div>

                <div class="dash-bars">
                    {#each barHeights as h, idx (idx)}
                        <div
                            class="dash-bar"
                            style="height:{h}%; animation-delay:{idx * 90}ms"
                        ></div>
                    {/each}
                </div>

                <div class="dash-rows">
                    {#each dashRows as row (row.label)}
                        <div class="dash-row">
                            <span class="dash-label">{row.label}</span>
                            <div class="dash-track">
                                <div
                                    class="dash-fill"
                                    style="--w:{row.pct}"
                                ></div>
                            </div>
                        </div>
                    {/each}
                </div>
            </div>
        </div>

        <div class="stats">
            {#each statsList as st, i (st.label)}
                <div class="stat" data-reveal style="--rd:{i * 80}ms">
                    <div class="stat-value">{st.value}</div>
                    <div class="stat-label">{st.label}</div>
                </div>
            {/each}
        </div>
    </section>

    <!-- SECTION 4 · CTA + FOOTER -->
    <section class="section cta" id="cta">
        <div class="cta-card">
            <span class="eyebrow" data-reveal style="--rd:60ms"
                >Ready when you are</span
            >
            <h2 data-reveal style="--rd:140ms">
                Put your threat defense on a new trajectory
            </h2>
            <p data-reveal style="--rd:220ms">
                PostgreSQL 18.7 schema deployed. Five core threat categories and
                19 RBAC permissions seeded. Enter the ThreatRadar command center
                now.
            </p>
            <div
                class="hero-actions cta-actions"
                data-reveal
                style="--rd:300ms"
            >
                <Link href={toUrl(dashboard())} class="btn btn-primary">
                    <span>Access SOC Dashboard</span>
                    <svg
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    >
                        <path d="M5 12h14" />
                        <path d="m12 5 7 7-7 7" />
                    </svg>
                </Link>
                {#if !auth?.user}
                    <Link href={toUrl(register())} class="btn btn-outline"
                        >Request Operator Account</Link
                    >
                {/if}
            </div>
        </div>

        <footer class="footer">
            <div class="footer-brand">
                <a href="#top" class="brand">
                    <span class="brand-mark">▲</span>
                    <span>ThreatRadar</span>
                </a>
                <p>
                    The cross-category cyber threat detection and tracking
                    command center.
                </p>
            </div>

            <div class="footer-cols">
                <div class="footer-col">
                    <h4>Platform</h4>
                    <Link href={toUrl(dashboard())}>SOC Dashboard</Link>
                    <a href="#features">Threat Categories</a>
                    <a href="#solutions">Risk Scoring</a>
                </div>
                <div class="footer-col">
                    <h4>Operations</h4>
                    <Link href={toUrl(dashboard())}>Incident Triage</Link>
                    <Link href={toUrl(dashboard())}>Asset Inventory</Link>
                    <Link href={toUrl(dashboard())}>Event Correlation</Link>
                </div>
                <div class="footer-col">
                    <h4>Security</h4>
                    <Link href={toUrl(login())}>Operator Sign In</Link>
                    <Link href={toUrl(register())}>Registration</Link>
                    <Link href={toUrl(dashboard())}>RBAC & Audit</Link>
                </div>
            </div>
        </footer>

        <div class="copyright">
            © {currentYear} ThreatRadar — Built among the stars on PostgreSQL 18.7.
        </div>
    </section>
</div>

<style>
    :global(:root) {
        --bg: #04060f;
        --bg-2: #060a18;
        --ink: #f3f6ff;
        --muted: #9aa6c4;
        --muted-2: #6b7796;
        --line: rgba(150, 175, 230, 0.12);
        --line-strong: rgba(150, 175, 230, 0.22);
        --accent: #5df0a8;
        --accent-2: #2fd38a;
        --accent-ink: #032018;
        --glass: rgba(12, 18, 38, 0.55);
        --glass-2: rgba(16, 24, 48, 0.65);
        --radius: 18px;
        --radius-lg: 26px;
        --maxw: 1180px;
        --shadow: 0 30px 80px -30px rgba(0, 0, 0, 0.75);
        --font: "Inter", -apple-system, BlinkMacSystemFont, system-ui,
            sans-serif;
    }

    .ascend-root {
        position: relative;
        z-index: 1;
        font-family: var(--font);
        color: var(--ink);
        -webkit-font-smoothing: antialiased;
        text-rendering: optimizeLegibility;
        overflow-x: hidden;
    }

    .ascend-root :global(a) {
        color: inherit;
        text-decoration: none;
    }

    :global([data-reveal]) {
        opacity: 0;
        transform: translateY(26px);
        transition:
            opacity 0.7s cubic-bezier(0.22, 0.7, 0.2, 1),
            transform 0.7s cubic-bezier(0.22, 0.7, 0.2, 1);
        transition-delay: var(--rd, 0ms);
        will-change: opacity, transform;
    }

    :global([data-reveal].in) {
        opacity: 1;
        transform: none;
    }

    .section {
        position: relative;
        z-index: 1;
        max-width: var(--maxw);
        margin: 0 auto;
        padding: clamp(80px, 12vw, 160px) 24px;
    }

    .eyebrow {
        display: inline-block;
        font-size: 12px;
        font-weight: 600;
        letter-spacing: 0.18em;
        text-transform: uppercase;
        color: var(--accent);
        margin-bottom: 18px;
    }

    .section-head {
        max-width: 680px;
        margin: 0 auto clamp(48px, 6vw, 80px);
        text-align: center;
    }

    .section-head h2,
    .showcase-copy h2,
    .cta-card h2 {
        font-size: clamp(30px, 4.4vw, 50px);
        font-weight: 800;
        line-height: 1.05;
        letter-spacing: -0.02em;
        text-shadow: 0 2px 40px rgba(0, 0, 0, 0.6);
        color: var(--ink);
    }

    .section-head p {
        margin-top: 18px;
        color: var(--muted);
        font-size: 18px;
        line-height: 1.65;
        text-shadow: 0 1px 24px rgba(0, 0, 0, 0.55);
    }

    /* Buttons */
    .ascend-root :global(.btn) {
        display: inline-flex;
        align-items: center;
        gap: 9px;
        font-size: 15px;
        font-weight: 600;
        padding: 13px 22px;
        border-radius: 999px;
        border: 1px solid transparent;
        cursor: pointer;
        transition:
            transform 0.18s ease,
            box-shadow 0.25s ease,
            background 0.2s ease,
            border-color 0.2s ease;
        white-space: nowrap;
    }

    .ascend-root :global(.btn svg) {
        width: 17px;
        height: 17px;
    }

    .ascend-root :global(.btn-primary) {
        color: var(--accent-ink);
        background: linear-gradient(180deg, var(--accent), var(--accent-2));
        box-shadow:
            0 10px 30px -8px rgba(93, 240, 168, 0.55),
            inset 0 1px 0 rgba(255, 255, 255, 0.4);
    }

    .ascend-root :global(.btn-primary:hover) {
        transform: translateY(-2px);
        box-shadow: 0 16px 38px -8px rgba(93, 240, 168, 0.7);
    }

    .ascend-root :global(.btn-outline) {
        color: var(--ink);
        background: rgba(255, 255, 255, 0.04);
        border-color: var(--line-strong);
        backdrop-filter: blur(10px);
    }

    .ascend-root :global(.btn-outline:hover) {
        background: rgba(255, 255, 255, 0.09);
        transform: translateY(-2px);
    }

    .ascend-root :global(.btn-ghost) {
        color: var(--ink);
        background: rgba(255, 255, 255, 0.05);
        border-color: var(--line-strong);
        padding: 9px 18px;
    }

    .ascend-root :global(.btn-ghost:hover) {
        background: rgba(255, 255, 255, 0.1);
    }

    /* Hero */
    .hero {
        min-height: 100vh;
        display: flex;
        flex-direction: column;
        background: radial-gradient(
            125% 62% at 50% -10%,
            rgba(4, 6, 15, 0.82) 0%,
            rgba(4, 6, 15, 0.28) 44%,
            transparent 68%
        );
    }

    .nav {
        position: relative;
        z-index: 20;
        width: 100%;
        max-width: var(--maxw);
        margin: 0 auto;
        padding: 22px 24px;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .brand {
        display: inline-flex;
        align-items: center;
        gap: 9px;
        font-weight: 800;
        font-size: 19px;
        letter-spacing: 0.16em;
        text-transform: uppercase;
    }

    .brand-mark {
        color: var(--accent);
        font-size: 14px;
        transform: translateY(-1px);
    }

    .nav-links {
        display: flex;
        align-items: center;
        gap: 30px;
        font-size: 14.5px;
        color: var(--muted);
    }

    .nav-links :global(a) {
        transition: color 0.2s ease;
    }

    .nav-links :global(a:hover) {
        color: var(--ink);
    }

    .nav-actions {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .hero-inner {
        position: relative;
        z-index: 10;
        flex: 1;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
        padding: 0 24px;
        transform: translateY(-10vh);
    }

    .hero-title {
        font-size: clamp(34px, 5.2vw, 62px);
        font-weight: 800;
        line-height: 1.04;
        letter-spacing: -0.03em;
        max-width: 15ch;
        text-shadow: 0 2px 50px rgba(0, 0, 0, 0.55);
    }

    .hero-title em {
        font-style: normal;
        background: linear-gradient(180deg, var(--accent), var(--accent-2));
        -webkit-background-clip: text;
        background-clip: text;
        color: transparent;
    }

    .hero-sub {
        margin-top: 24px;
        max-width: 560px;
        font-size: clamp(16px, 2vw, 19px);
        line-height: 1.6;
        color: var(--muted);
        text-shadow: 0 1px 24px rgba(0, 0, 0, 0.55);
    }

    .hero-actions {
        margin-top: 38px;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 14px;
        flex-wrap: wrap;
    }

    .logos {
        text-align: center;
        padding: 0 24px clamp(36px, 6vw, 64px);
    }

    .logos-label {
        font-size: 12px;
        letter-spacing: 0.16em;
        text-transform: uppercase;
        color: var(--muted-2);
        margin-bottom: 18px;
    }

    .logos-row {
        display: flex;
        align-items: center;
        justify-content: center;
        flex-wrap: wrap;
        gap: clamp(24px, 5vw, 56px);
    }

    .logo {
        font-size: 17px;
        font-weight: 700;
        color: var(--muted-2);
        opacity: 0.8;
        transition:
            color 0.2s ease,
            opacity 0.2s ease;
    }

    .logo:hover {
        color: var(--ink);
        opacity: 1;
    }

    /* Features */
    .feature-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 18px;
    }

    .card {
        position: relative;
        overflow: hidden;
        padding: 30px;
        border-radius: var(--radius);
        background: var(--glass);
        border: 1px solid var(--line);
        backdrop-filter: blur(14px);
        transition:
            transform 0.25s ease,
            border-color 0.25s ease,
            background 0.25s ease;
    }

    .card::before {
        content: "";
        position: absolute;
        inset: 0;
        background: radial-gradient(
            120% 120% at 0% 0%,
            rgba(93, 240, 168, 0.08),
            transparent 45%
        );
        opacity: 0;
        transition: opacity 0.3s ease;
        pointer-events: none;
    }

    .card:hover {
        transform: translateY(-4px);
        border-color: var(--line-strong);
        background: var(--glass-2);
    }

    .card:hover::before {
        opacity: 1;
    }

    .card-icon {
        width: 46px;
        height: 46px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--accent);
        background: rgba(93, 240, 168, 0.1);
        border: 1px solid rgba(93, 240, 168, 0.18);
        margin-bottom: 20px;
    }

    .card-icon svg {
        width: 24px;
        height: 24px;
    }

    .card h3 {
        font-size: 19px;
        font-weight: 700;
        margin-bottom: 10px;
        color: var(--ink);
    }

    .card p {
        font-size: 15px;
        line-height: 1.6;
        color: var(--muted);
    }

    /* Showcase */
    .showcase-grid {
        display: grid;
        grid-template-columns: 1fr 1.05fr;
        gap: clamp(36px, 6vw, 72px);
        align-items: center;
    }

    .showcase-copy p {
        margin: 18px 0 32px;
        color: var(--muted);
        font-size: 17px;
        line-height: 1.65;
        text-shadow: 0 1px 24px rgba(0, 0, 0, 0.55);
    }

    .dashboard {
        position: relative;
        padding: 24px;
        border-radius: var(--radius-lg);
        background: var(--glass-2);
        border: 1px solid var(--line-strong);
        box-shadow: var(--shadow);
        backdrop-filter: blur(18px);
    }

    .dashboard::after {
        content: "";
        position: absolute;
        inset: 0;
        border-radius: inherit;
        padding: 1px;
        background: linear-gradient(
            160deg,
            rgba(93, 240, 168, 0.35),
            transparent 40%
        );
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
        margin-bottom: 18px;
    }

    .dash-title {
        font-weight: 700;
        font-size: 15px;
        color: var(--ink);
    }

    .dash-live {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        font-size: 12.5px;
        font-weight: 600;
        color: var(--accent);
        background: rgba(93, 240, 168, 0.1);
        border: 1px solid rgba(93, 240, 168, 0.24);
        padding: 4px 11px;
        border-radius: 999px;
    }

    .dash-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: var(--accent);
        box-shadow: 0 0 10px var(--accent);
    }

    .dash-bars {
        display: flex;
        align-items: flex-end;
        gap: 10px;
        height: 150px;
        padding: 16px;
        background: rgba(0, 0, 0, 0.25);
        border: 1px solid var(--line);
        border-radius: 14px;
        margin-bottom: 20px;
    }

    .dash-bar {
        flex: 1;
        background: linear-gradient(
            180deg,
            var(--accent),
            rgba(47, 211, 138, 0.25)
        );
        border-radius: 6px 6px 3px 3px;
        transform-origin: bottom;
        animation: grow 0.9s cubic-bezier(0.22, 0.7, 0.2, 1) backwards;
    }

    @keyframes grow {
        from {
            transform: scaleY(0);
        }
        to {
            transform: scaleY(1);
        }
    }

    .dash-rows {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .dash-row {
        display: grid;
        grid-template-columns: 140px 1fr;
        align-items: center;
        gap: 14px;
        font-size: 13.5px;
        color: var(--muted);
    }

    .dash-track {
        height: 8px;
        border-radius: 999px;
        background: rgba(255, 255, 255, 0.06);
        overflow: hidden;
    }

    .dash-fill {
        height: 100%;
        width: var(--w, 50%);
        border-radius: 999px;
        background: linear-gradient(90deg, var(--accent-2), var(--accent));
        animation: fill 1.1s cubic-bezier(0.22, 0.7, 0.2, 1) 0.3s backwards;
    }

    @keyframes fill {
        from {
            width: 0;
        }
    }

    .stats {
        margin-top: clamp(56px, 8vw, 96px);
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 18px;
    }

    .stat {
        text-align: center;
        padding: 30px 18px;
        border-radius: var(--radius);
        background: var(--glass);
        border: 1px solid var(--line);
        backdrop-filter: blur(12px);
    }

    .stat-value {
        font-size: clamp(30px, 4vw, 44px);
        font-weight: 800;
        line-height: 1.05;
        background: linear-gradient(180deg, #fff, var(--accent));
        -webkit-background-clip: text;
        background-clip: text;
        color: transparent;
    }

    .stat-label {
        font-size: 14px;
        color: var(--muted);
        margin-top: 8px;
    }

    /* CTA + Footer */
    .cta-card {
        text-align: center;
        max-width: 760px;
        margin: 0 auto;
        padding: clamp(48px, 7vw, 80px) clamp(28px, 5vw, 64px);
        border-radius: var(--radius-lg);
        background: radial-gradient(
                120% 140% at 50% 0%,
                rgba(93, 240, 168, 0.12),
                transparent 55%
            ),
            var(--glass-2);
        border: 1px solid var(--line-strong);
        box-shadow: var(--shadow);
        backdrop-filter: blur(18px);
    }

    .cta-card p {
        margin: 18px auto 32px;
        max-width: 520px;
        color: var(--muted);
        font-size: 17px;
        line-height: 1.65;
    }

    .cta-actions {
        margin-top: 0;
    }

    .footer {
        display: flex;
        justify-content: space-between;
        gap: 48px;
        flex-wrap: wrap;
        margin-top: clamp(64px, 9vw, 110px);
        padding-top: 48px;
        border-top: 1px solid var(--line);
    }

    .footer-brand {
        max-width: 300px;
    }

    .footer-brand p {
        margin-top: 12px;
        font-size: 14px;
        line-height: 1.6;
        color: var(--muted);
    }

    .footer-cols {
        display: flex;
        gap: 56px;
        flex-wrap: wrap;
    }

    .footer-col {
        display: flex;
        flex-direction: column;
        gap: 10px;
        font-size: 14px;
        color: var(--muted);
    }

    .footer-col h4 {
        font-size: 12px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.14em;
        color: var(--muted-2);
        margin-bottom: 4px;
    }

    .footer-col :global(a:hover) {
        color: var(--ink);
    }

    .copyright {
        text-align: center;
        margin-top: 56px;
        font-size: 13px;
        color: var(--muted-2);
    }

    @media (max-width: 980px) {
        .feature-grid {
            grid-template-columns: repeat(2, 1fr);
        }
        .showcase-grid {
            grid-template-columns: 1fr;
            text-align: center;
        }
        .stats {
            grid-template-columns: repeat(2, 1fr);
        }
    }

    @media (max-width: 720px) {
        .nav-links {
            display: none;
        }
        .nav {
            padding: 18px 20px;
        }
        .section {
            padding: clamp(64px, 16vw, 110px) 20px;
        }
    }

    @media (max-width: 560px) {
        .feature-grid {
            grid-template-columns: 1fr;
        }
        .dash-row {
            grid-template-columns: 90px 1fr;
        }
        .hero-actions :global(.btn) {
            width: 100%;
            justify-content: center;
            flex: 1;
        }
        .cta-card {
            padding: 40px 22px;
        }
        .footer {
            flex-direction: column;
        }
    }

    @media (max-width: 380px) {
        .stats {
            grid-template-columns: 1fr;
        }
    }

    @media (prefers-reduced-motion: reduce) {
        :global([data-reveal]) {
            opacity: 1 !important;
            transform: none !important;
            transition: none !important;
        }
        .dash-bar,
        .dash-fill {
            animation: none !important;
        }
    }
</style>
