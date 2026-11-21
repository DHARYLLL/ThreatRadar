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
        ],
    };
</script>

<script lang="ts">
    import { Link, router } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import ThreatBadge from '@/components/threatradar/ThreatBadge.svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { Select, SelectContent, SelectItem, SelectTrigger } from '@/components/ui/select';
    import { debounce } from '@/lib/utils';
    import { show, store } from '@/routes/scans';

    interface ScanItem {
        id: number;
        scan_number: string;
        submitted_url: string;
        normalized_url: string;
        final_url: string | null;
        domain: string;
        resolved_ip: string | null;
        http_status_code: number | null;
        status: string;
        verdict: 'critical' | 'high' | 'medium' | 'low' | 'safe' | 'unknown';
        risk_score: number | null;
        findings_count: number;
        completed_at: string | null;
        created_at: string;
        submitter?: { id: number; name: string } | null;
        asset?: { id: number; asset_tag: string | null; name: string; criticality: string } | null;
    }

    interface PaginationLink {
        url: string | null;
        label: string;
        active: boolean;
    }

    interface Pagination {
        current_page: number;
        data: ScanItem[];
        from: number | null;
        last_page: number;
        links: PaginationLink[];
        to: number | null;
        total: number;
    }

    let {
        scans,
        verdictCounts = { total: 0, critical: 0, high: 0, medium: 0, low: 0, safe: 0 },
        filters = {},
        errors = {},
    }: {
        scans: Pagination;
        verdictCounts: {
            total: number;
            critical: number;
            high: number;
            medium: number;
            low: number;
            safe: number;
        };
        filters: { search?: string | null; verdict?: string | null; status?: string | null };
        errors?: Record<string, string>;
    } = $props();

    let scanUrl = $state('');
    let scanCriticality = $state('medium');
    let scanNotes = $state('');
    let isScanning = $state(false);

    let search = $state(filters.search ?? '');
    let verdict = $state(filters.verdict ?? '');
    let status = $state(filters.status ?? '');

    const criticalityOptions = [
        { value: 'critical', label: 'Critical Asset (A = 5)' },
        { value: 'high', label: 'High Criticality (A = 4)' },
        { value: 'medium', label: 'Medium Criticality (A = 3)' },
        { value: 'low', label: 'Low Criticality (A = 2)' },
    ];

    const verdictOptions = [
        { value: '', label: 'All Verdicts' },
        { value: 'critical', label: 'Critical' },
        { value: 'high', label: 'High' },
        { value: 'medium', label: 'Medium' },
        { value: 'low', label: 'Low' },
        { value: 'safe', label: 'Safe' },
    ];

    let isFirstRun = true;

    const applyFilters = debounce(() => {
        if (isFirstRun) {
            isFirstRun = false;
            return;
        }
        router.get(
            index(),
            {
                search: search || undefined,
                verdict: verdict || undefined,
                status: status || undefined,
            },
            { preserveState: true, replace: true }
        );
    }, 300);

    $effect(() => {
        search;
        verdict;
        status;
        applyFilters();
    });

    function clearFilters() {
        search = '';
        verdict = '';
        status = '';
    }

    function handleScanSubmit(e: SubmitEvent) {
        e.preventDefault();
        if (!scanUrl.trim() || isScanning) return;
        isScanning = true;
        router.post(
            store.url(),
            {
                url: scanUrl,
                criticality: scanCriticality,
                notes: scanNotes || undefined,
            },
            {
                onFinish: () => {
                    isScanning = false;
                },
            }
        );
    }

    function getVerdictVariant(v: string): 'critical' | 'high' | 'medium' | 'low' | 'active' | 'default' {
        if (v === 'critical' || v === 'high' || v === 'medium' || v === 'low') return v;
        if (v === 'safe') return 'active';
        return 'default';
    }

    function formatDate(iso: string | null): string {
        if (!iso) return '—';
        return new Date(iso).toLocaleString();
    }
</script>

<AppHead title="Website Link Scanner" />

<div class="page-shell">
    <div class="page-header">
        <div>
            <h1 class="page-title">Website Threat &amp; Link Scanner</h1>
            <p class="page-subtitle">
                Paste any website URL to automatically inspect phishing heuristics, SSL/TLS, security headers, DNS, and VirusTotal reputation
            </p>
        </div>
    </div>

    <!-- Primary Automated URL Submission Console -->
    <form onsubmit={handleScanSubmit} class="scanner-box">
        <div class="scanner-top">
            <div class="url-field">
                <Label for="scan-url">Target Website URL</Label>
                <Input
                    id="scan-url"
                    type="text"
                    placeholder="https://example.com/login"
                    bind:value={scanUrl}
                    class="glass-input url-input"
                    required
                />
            </div>

            <div class="crit-field">
                <Label>Target Asset Criticality</Label>
                <Select type="single" bind:value={scanCriticality}>
                    <SelectTrigger class="glass-select">
                        {criticalityOptions.find((o) => o.value === scanCriticality)?.label ?? 'Medium Criticality'}
                    </SelectTrigger>
                    <SelectContent>
                        {#each criticalityOptions as opt (opt.value)}
                            <SelectItem value={opt.value}>{opt.label}</SelectItem>
                        {/each}
                    </SelectContent>
                </Select>
            </div>

            <div class="submit-field">
                <Button type="submit" class="btn-primary btn-scan" disabled={isScanning}>
                    {isScanning ? 'Scanning Website...' : 'Scan Website Now'}
                </Button>
            </div>
        </div>

        <div class="scanner-bottom">
            <Input
                type="text"
                placeholder="Optional analyst context or investigation note..."
                bind:value={scanNotes}
                class="glass-input notes-input"
            />
            <span class="pipeline-hint">
                4-Step Automated Pipeline: SSRF Guard → Built-In Passive Analyzers → VirusTotal Lookup → Auto Findings &amp; Risk Score
            </span>
        </div>

        {#if errors?.url}
            <div class="error-banner">{errors.url}</div>
        {/if}
    </form>

    <!-- Summary KPI Row -->
    <div class="kpi-grid">
        <div class="kpi-card">
            <span class="kpi-label">Total Scans</span>
            <span class="kpi-val">{verdictCounts.total}</span>
        </div>
        <div class="kpi-card kpi-safe">
            <span class="kpi-label">Safe Verdict</span>
            <span class="kpi-val">{verdictCounts.safe}</span>
        </div>
        <div class="kpi-card kpi-critical">
            <span class="kpi-label">Critical Risk</span>
            <span class="kpi-val">{verdictCounts.critical}</span>
        </div>
        <div class="kpi-card kpi-high">
            <span class="kpi-label">High Risk</span>
            <span class="kpi-val">{verdictCounts.high}</span>
        </div>
        <div class="kpi-card kpi-medium">
            <span class="kpi-label">Medium / Low</span>
            <span class="kpi-val">{verdictCounts.medium + verdictCounts.low}</span>
        </div>
    </div>

    <!-- Filters -->
    <div class="filter-panel">
        <div class="filter-grid">
            <div class="filter-field">
                <Label for="search">Search Scan History</Label>
                <Input
                    id="search"
                    type="text"
                    placeholder="Search scan number, URL, or domain..."
                    bind:value={search}
                    class="glass-input"
                />
            </div>

            <div class="filter-field">
                <Label>Verdict</Label>
                <Select type="single" bind:value={verdict}>
                    <SelectTrigger class="glass-select">
                        {verdictOptions.find((o) => o.value === verdict)?.label ?? 'All Verdicts'}
                    </SelectTrigger>
                    <SelectContent>
                        {#each verdictOptions as opt (opt.value)}
                            <SelectItem value={opt.value}>{opt.label}</SelectItem>
                        {/each}
                    </SelectContent>
                </Select>
            </div>

            <div class="filter-actions">
                <Button variant="outline" onclick={clearFilters} class="btn-clear">Reset</Button>
            </div>
        </div>
    </div>

    <!-- Scan History Table -->
    <div class="table-panel">
        {#if scans.data.length === 0}
            <div class="empty-state">
                <div class="empty-icon">🛰️</div>
                <h2 class="empty-title">No Website Scans Yet</h2>
                <p class="empty-desc">
                    Paste a website link in the scanner console above to run an automated security analysis.
                </p>
            </div>
        {:else}
            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Scan #</th>
                            <th>Target URL &amp; Domain</th>
                            <th>HTTP / IP</th>
                            <th>Verdict</th>
                            <th>Risk Score</th>
                            <th>Findings</th>
                            <th>Scanned At</th>
                            <th class="text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        {#each scans.data as item (item.id)}
                            <tr>
                                <td class="mono-cell">
                                    <Link href={show({ scan: item.id })} class="row-link">
                                        {item.scan_number}
                                    </Link>
                                </td>
                                <td>
                                    <div class="url-cell">
                                        <Link href={show({ scan: item.id })} class="row-link">
                                            {item.normalized_url}
                                        </Link>
                                        <span class="sub-domain">{item.domain}</span>
                                    </div>
                                </td>
                                <td class="mono-cell">
                                    {item.http_status_code ? `HTTP ${item.http_status_code}` : 'Offline'}
                                    {#if item.resolved_ip}
                                        <div class="sub-domain">{item.resolved_ip}</div>
                                    {/if}
                                </td>
                                <td>
                                    <ThreatBadge variant={getVerdictVariant(item.verdict)}>
                                        {item.verdict.toUpperCase()}
                                    </ThreatBadge>
                                </td>
                                <td class="num-cell">
                                    {item.risk_score !== null ? Number(item.risk_score).toFixed(1) : '0.0'} / 100
                                </td>
                                <td class="num-cell">{item.findings_count}</td>
                                <td class="date-cell">{formatDate(item.completed_at ?? item.created_at)}</td>
                                <td class="actions-cell">
                                    <Link href={show({ scan: item.id })} class="action-link">View Report</Link>
                                </td>
                            </tr>
                        {/each}
                    </tbody>
                </table>
            </div>

            {#if scans.last_page > 1}
                <div class="pagination-bar">
                    <span class="pagination-info">
                        Showing {scans.from ?? 0} to {scans.to ?? 0} of {scans.total} scans
                    </span>
                    <div class="pagination-links">
                        {#each scans.links as link, i (i)}
                            <button
                                type="button"
                                class="page-btn"
                                class:active={link.active}
                                disabled={!link.url}
                                onclick={() => link.url && router.get(link.url, {}, { preserveState: true })}
                            >
                                {@html link.label}
                            </button>
                        {/each}
                    </div>
                </div>
            {/if}
        {/if}
    </div>
</div>

<style>
    .page-shell {
        display: flex;
        flex-direction: column;
        gap: 1.25rem;
        padding: 1.5rem;
        max-width: 1440px;
        margin: 0 auto;
    }

    .page-title {
        font-size: 1.5rem;
        font-weight: 700;
        color: #f3f6ff;
        letter-spacing: -0.02em;
    }

    .page-subtitle {
        font-size: 0.875rem;
        color: #9aa6c4;
        margin-top: 0.2rem;
    }

    .scanner-box,
    .filter-panel,
    .table-panel {
        background: rgba(12, 18, 38, 0.55);
        backdrop-filter: blur(16px);
        -webkit-backdrop-filter: blur(16px);
        border: 1px solid rgba(154, 166, 196, 0.14);
        border-radius: 0.875rem;
        padding: 1.25rem;
    }

    .scanner-box {
        border-color: rgba(93, 240, 168, 0.3);
        box-shadow: 0 12px 32px rgba(4, 6, 15, 0.45);
    }

    .scanner-top {
        display: grid;
        grid-template-columns: 2.5fr 1fr auto;
        gap: 1rem;
        align-items: end;
    }

    .scanner-bottom {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 1rem;
        margin-top: 0.9rem;
    }

    @media (max-width: 900px) {
        .scanner-top {
            grid-template-columns: 1fr;
        }
    }

    .url-field,
    .crit-field,
    .filter-field {
        display: flex;
        flex-direction: column;
        gap: 0.4rem;
    }

    .pipeline-hint {
        font-size: 0.75rem;
        color: #5df0a8;
        font-family: monospace;
    }

    .error-banner {
        margin-top: 0.85rem;
        padding: 0.7rem 0.95rem;
        border-radius: 0.5rem;
        background: rgba(239, 68, 68, 0.14);
        border: 1px solid rgba(239, 68, 68, 0.35);
        color: #fca5a5;
        font-size: 0.85rem;
    }

    :global(.btn-primary) {
        background: #5df0a8 !important;
        color: #04060f !important;
        font-weight: 600 !important;
        border: none !important;
    }

    :global(.btn-scan) {
        height: 2.5rem;
        padding: 0 1.4rem !important;
    }

    :global(.glass-input),
    :global(.glass-select) {
        background: rgba(4, 6, 15, 0.65) !important;
        border-color: rgba(154, 166, 196, 0.2) !important;
        color: #f3f6ff !important;
    }

    :global(.notes-input) {
        max-width: 480px;
    }

    .kpi-grid {
        display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        gap: 0.85rem;
    }

    @media (max-width: 900px) {
        .kpi-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    .kpi-card {
        background: rgba(12, 18, 38, 0.55);
        border: 1px solid rgba(154, 166, 196, 0.14);
        border-radius: 0.75rem;
        padding: 0.9rem 1.1rem;
        display: flex;
        flex-direction: column;
        gap: 0.25rem;
    }

    .kpi-label {
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #9aa6c4;
    }

    .kpi-val {
        font-size: 1.5rem;
        font-weight: 700;
        color: #f3f6ff;
    }

    .kpi-safe .kpi-val {
        color: #5df0a8;
    }

    .kpi-critical .kpi-val {
        color: #ef4444;
    }

    .kpi-high .kpi-val {
        color: #f97316;
    }

    .kpi-medium .kpi-val {
        color: #f59e0b;
    }

    .filter-grid {
        display: grid;
        grid-template-columns: 2fr 1fr auto;
        gap: 1rem;
        align-items: end;
    }

    @media (max-width: 800px) {
        .filter-grid {
            grid-template-columns: 1fr;
        }
    }

    :global(.btn-clear) {
        background: transparent !important;
        border-color: rgba(154, 166, 196, 0.25) !important;
        color: #9aa6c4 !important;
    }

    .table-panel {
        padding: 0;
        overflow: hidden;
    }

    .table-scroll {
        overflow-x: auto;
    }

    .data-table {
        width: 100%;
        border-collapse: collapse;
        text-align: left;
    }

    .data-table th {
        padding: 0.875rem 1.15rem;
        font-size: 0.75rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #9aa6c4;
        border-bottom: 1px solid rgba(154, 166, 196, 0.14);
        background: rgba(4, 6, 15, 0.4);
    }

    .data-table td {
        padding: 0.9rem 1.15rem;
        font-size: 0.875rem;
        color: #f3f6ff;
        border-bottom: 1px solid rgba(154, 166, 196, 0.08);
    }

    .url-cell {
        display: flex;
        flex-direction: column;
        gap: 0.15rem;
        max-width: 400px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .sub-domain {
        font-size: 0.75rem;
        color: #9aa6c4;
        font-family: monospace;
    }

    .mono-cell {
        font-family: monospace;
        font-size: 0.8125rem;
    }

    :global(.row-link) {
        font-weight: 600;
        color: #f3f6ff;
        text-decoration: none;
    }

    :global(.row-link:hover) {
        color: #5df0a8;
    }

    .num-cell {
        font-variant-numeric: tabular-nums;
    }

    .date-cell {
        color: #9aa6c4;
        font-size: 0.8125rem;
    }

    .actions-cell {
        text-align: right;
        white-space: nowrap;
    }

    :global(.action-link) {
        color: #5df0a8;
        font-size: 0.8125rem;
        font-weight: 600;
        text-decoration: none;
    }

    :global(.action-link:hover) {
        text-decoration: underline;
    }

    .text-right {
        text-align: right;
    }

    .empty-state {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
        padding: 3.5rem 1.5rem;
        gap: 0.75rem;
    }

    .empty-icon {
        font-size: 2rem;
    }

    .empty-title {
        font-size: 1.125rem;
        font-weight: 600;
        color: #f3f6ff;
    }

    .empty-desc {
        font-size: 0.875rem;
        color: #9aa6c4;
        max-width: 420px;
    }

    .pagination-bar {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 1rem;
        padding: 0.9rem 1.15rem;
        border-top: 1px solid rgba(154, 166, 196, 0.12);
    }

    .pagination-info {
        font-size: 0.8125rem;
        color: #9aa6c4;
    }

    .pagination-links {
        display: flex;
        gap: 0.35rem;
        flex-wrap: wrap;
    }

    .page-btn {
        padding: 0.35rem 0.7rem;
        border-radius: 0.45rem;
        font-size: 0.8125rem;
        background: rgba(4, 6, 15, 0.5);
        color: #9aa6c4;
        border: 1px solid rgba(154, 166, 196, 0.18);
        cursor: pointer;
    }

    .page-btn.active {
        background: #5df0a8;
        color: #04060f;
        border-color: #5df0a8;
        font-weight: 600;
    }

    .page-btn:disabled {
        opacity: 0.45;
        cursor: not-allowed;
    }
</style>
