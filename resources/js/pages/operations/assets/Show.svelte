<script module lang="ts">
    import { index, show } from '@/routes/operations/assets';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Operations',
                href: index(),
            },
            {
                title: 'Assets',
                href: index(),
            },
            {
                title: 'Asset Details',
                href: show(0),
            },
        ],
    };
</script>

<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import ThreatBadge from '@/components/threatradar/ThreatBadge.svelte';
    import { Button } from '@/components/ui/button';
    import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
    import { edit } from '@/routes/operations/assets';
    import { show as showScan } from '@/routes/scans';
    import { show as showFinding } from '@/routes/threats/findings';

    interface AssetDetail {
        id: number;
        asset_tag: string | null;
        name: string;
        url?: string | null;
        hostname: string | null;
        ip_address: string | null;
        operating_system: string | null;
        location: string | null;
        criticality: 'critical' | 'high' | 'medium' | 'low';
        status: string;
        description: string | null;
        created_at: string;
        updated_at: string;
        asset_type_name: string | null;
        owner_name: string | null;
    }

    interface RelatedFinding {
        id: number;
        finding_number: string;
        title: string;
        severity: 'critical' | 'high' | 'medium' | 'low';
        status: string;
        category_name: string | null;
        relationship_type: string;
    }

    interface UrlScanItem {
        id: number;
        scan_number: string;
        normalized_url: string;
        verdict: string;
        risk_score: number | null;
        findings_count: number;
        completed_at: string | null;
    }

    let {
        asset,
        findings = [],
        urlScans = [],
    }: {
        asset: AssetDetail;
        findings: RelatedFinding[];
        urlScans?: UrlScanItem[];
    } = $props();

    function formatStatus(val: string): string {
        return val.replace(/_/g, ' ').replace(/\b\w/g, (l) => l.toUpperCase());
    }

    function formatDate(iso: string | null): string {
        if (!iso) return '—';
        const d = new Date(iso);
        return Number.isNaN(d.getTime())
            ? iso
            : d.toLocaleString(undefined, {
                  month: 'short',
                  day: 'numeric',
                  year: 'numeric',
                  hour: '2-digit',
                  minute: '2-digit',
              });
    }
</script>

<AppHead title={`${asset.asset_tag || `AST-${asset.id}`} · ${asset.name}`} />

<div class="details-shell">
    <div class="details-header">
        <div>
            <div class="top-row">
                <span class="asset-tag">{asset.asset_tag || `AST-${asset.id}`}</span>
                <ThreatBadge variant={asset.criticality} size="sm">{asset.criticality} criticality</ThreatBadge>
                <ThreatBadge variant={asset.status === 'active' ? 'active' : 'default'} size="sm">
                    {formatStatus(asset.status)}
                </ThreatBadge>
            </div>
            <h1 class="details-title">{asset.name}</h1>
            <p class="details-subtitle">
                {asset.asset_type_name ?? 'Asset'} · {asset.hostname ?? 'No hostname'} · {asset.ip_address ?? 'No IP'}
            </p>
        </div>
        <div class="header-actions">
            <Link href={index()}>
                <Button variant="outline" class="btn-back">Back to Assets</Button>
            </Link>
            <Link href={edit(asset.id)}>
                <Button class="btn-edit">Edit Asset</Button>
            </Link>
        </div>
    </div>

    <div class="details-grid">
        <div class="main-col">
            <Card class="detail-card">
                <CardHeader>
                    <CardTitle>Related Threat Findings ({findings.length})</CardTitle>
                </CardHeader>
                <CardContent>
                    {#if findings.length > 0}
                        <div class="list-stack">
                            {#each findings as f (f.id)}
                                <div class="list-item">
                                    <div class="item-left">
                                        <span class="finding-num">{f.finding_number}</span>
                                        <div>
                                            <div class="item-title">{f.title}</div>
                                            <div class="item-meta">
                                                Relationship: {formatStatus(f.relationship_type)} · {f.category_name ? formatStatus(f.category_name) : 'Uncategorized'}
                                            </div>
                                        </div>
                                    </div>
                                    <div class="item-right">
                                        <ThreatBadge variant={f.severity} size="sm">{f.severity}</ThreatBadge>
                                        <Link href={showFinding(f.id)}>
                                            <Button variant="ghost" size="sm" class="btn-view">Open</Button>
                                        </Link>
                                    </div>
                                </div>
                            {/each}
                        </div>
                    {:else}
                        <p class="empty-note">No threat findings linked to this asset.</p>
                    {/if}
                </CardContent>
            </Card>

            <Card class="detail-card">
                <CardHeader>
                    <CardTitle>Recent Website Scans ({urlScans.length})</CardTitle>
                </CardHeader>
                <CardContent>
                    {#if urlScans.length > 0}
                        <div class="list-stack">
                            {#each urlScans as sc (sc.id)}
                                <div class="list-item">
                                    <div>
                                        <div class="item-title">{sc.scan_number} · {sc.normalized_url}</div>
                                        <div class="item-meta">
                                            Risk Score: {sc.risk_score ?? 0} / 100 · Findings: {sc.findings_count} · Completed: {formatDate(sc.completed_at)}
                                        </div>
                                    </div>
                                    <div class="item-right">
                                        <ThreatBadge variant={sc.verdict === 'safe' ? 'active' : 'medium'} size="sm">
                                            {formatStatus(sc.verdict)}
                                        </ThreatBadge>
                                        <Link href={showScan(sc.id)}>
                                            <Button variant="ghost" size="sm" class="btn-view">Report</Button>
                                        </Link>
                                    </div>
                                </div>
                            {/each}
                        </div>
                    {:else}
                        <p class="empty-note">No automated website scans linked to this asset yet.</p>
                    {/if}
                </CardContent>
            </Card>
        </div>

        <div class="side-col">
            <Card class="detail-card">
                <CardHeader>
                    <CardTitle>Asset Specifications</CardTitle>
                </CardHeader>
                <CardContent>
                    <div class="info-list">
                        <div class="info-row">
                            <span class="info-label">Asset Type</span>
                            <span class="info-value">{asset.asset_type_name ?? '—'}</span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Hostname</span>
                            <span class="info-value mono">{asset.hostname ?? '—'}</span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">IP Address</span>
                            <span class="info-value mono">{asset.ip_address ?? '—'}</span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Operating System</span>
                            <span class="info-value">{asset.operating_system ?? '—'}</span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Location</span>
                            <span class="info-value">{asset.location ?? '—'}</span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Owner</span>
                            <span class="info-value">{asset.owner_name ?? 'Unassigned'}</span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Created</span>
                            <span class="info-value">{formatDate(asset.created_at)}</span>
                        </div>
                    </div>
                    {#if asset.description}
                        <p class="desc-note">{asset.description}</p>
                    {/if}
                </CardContent>
            </Card>
        </div>
    </div>
</div>

<style>
    .details-shell {
        width: 100%;
        max-width: 1380px;
        margin: 0 auto;
        padding: 1.5rem 1.5rem 3rem;
    }

    .details-header {
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        gap: 1rem;
        flex-wrap: wrap;
        padding-bottom: 1.25rem;
        border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        margin-bottom: 1.25rem;
    }

    .top-row {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 8px;
    }

    .asset-tag {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 14px;
        font-weight: 700;
        color: #38bdf8;
    }

    .details-title {
        font-size: 1.5rem;
        font-weight: 700;
        letter-spacing: -0.02em;
        line-height: 1.25;
        color: #f4f6fb;
        margin-bottom: 0.25rem;
    }

    .details-subtitle {
        font-size: 13.5px;
        color: #98a2b3;
    }

    .header-actions {
        display: flex;
        gap: 12px;
    }

    :global(.btn-back) {
        border-color: rgba(255, 255, 255, 0.14);
        color: #f4f6fb;
        background: rgba(255, 255, 255, 0.04);
    }

    :global(.btn-edit) {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        background: #38bdf8;
        color: #031525;
        font-weight: 600;
        padding: 0.5rem 1rem;
        border-radius: 8px;
    }

    .details-grid {
        display: grid;
        grid-template-columns: 1.6fr 1fr;
        gap: 20px;
        align-items: start;
    }

    .main-col {
        display: flex;
        flex-direction: column;
        gap: 20px;
    }

    :global(.detail-card) {
        background: #0e131f;
        border: 1px solid rgba(255, 255, 255, 0.08);
        border-radius: 12px;
    }

    .list-stack {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    .list-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 12px 14px;
        border-radius: 12px;
        background: #090d16;
        border: 1px solid rgba(255, 255, 255, 0.08);
    }

    .item-left {
        display: flex;
        align-items: center;
        gap: 12px;
        min-width: 0;
    }

    .finding-num {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 12px;
        font-weight: 700;
        color: #38bdf8;
    }

    .item-title {
        font-size: 13.5px;
        font-weight: 600;
        color: #f4f6fb;
    }

    .item-meta {
        font-size: 12px;
        color: #6b7280;
        margin-top: 2px;
    }

    .item-right {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-shrink: 0;
    }

    :global(.btn-view) {
        color: #38bdf8;
    }

    .empty-note {
        text-align: center;
        padding: 18px 0;
        font-size: 13px;
        color: #98a2b3;
    }

    .info-list {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .info-row {
        display: flex;
        justify-content: space-between;
        gap: 12px;
        padding-bottom: 10px;
        border-bottom: 1px solid rgba(255, 255, 255, 0.06);
        font-size: 13.5px;
    }

    .info-row:last-child {
        border-bottom: none;
        padding-bottom: 0;
    }

    .info-label {
        color: #98a2b3;
    }

    .info-value {
        color: #f4f6fb;
        font-weight: 500;
    }

    .info-value.mono {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        color: #38bdf8;
    }

    .desc-note {
        margin-top: 14px;
        padding-top: 12px;
        border-top: 1px solid rgba(255, 255, 255, 0.06);
        font-size: 13px;
        color: #98a2b3;
        line-height: 1.55;
    }

    @media (max-width: 960px) {
        .details-grid {
            grid-template-columns: 1fr;
        }
    }
</style>
