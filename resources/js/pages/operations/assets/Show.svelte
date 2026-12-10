<script module lang="ts">
    import { index, show } from '@/routes/operations/assets';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Threat Operations',
                href: index(),
            },
            {
                title: 'Monitored Websites',
                href: index(),
            },
            {
                title: 'Website Details',
                href: show(0),
            },
        ],
    };
</script>

<script lang="ts">
    import { Link, page, router } from '@inertiajs/svelte';
    import ArrowLeft from '@lucide/svelte/icons/arrow-left';
    import Pencil from '@lucide/svelte/icons/pencil';
    import RefreshCw from '@lucide/svelte/icons/refresh-cw';
    import AppHead from '@/components/AppHead.svelte';
    import BentoTile from '@/components/threatradar/BentoTile.svelte';
    import ThreatBadge from '@/components/threatradar/ThreatBadge.svelte';
    import { Button } from '@/components/ui/button';
    import { can } from '@/lib/permissions';
    import { edit } from '@/routes/operations/assets';
    import { show as showScan, store as storeScan } from '@/routes/scans';
    import { show as showFinding } from '@/routes/threats/findings';

    const userPermissions = $derived(page.props.auth?.permissions ?? []);
    const canRunScans = $derived(can(userPermissions, 'scans.run'));
    let isRescanning = $state(false);

    interface AssetDetail {
        id: number;
        asset_tag: string | null;
        name: string;
        url?: string | null;
        hostname: string | null;
        ip_address: string | null;
        criticality: 'critical' | 'high' | 'medium' | 'low';
        status: string;
        description: string | null;
        created_at: string;
        updated_at: string;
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

    function handleRescan() {
        const targetUrl = asset.url || (asset.hostname ? `https://${asset.hostname}` : '');
        if (!targetUrl || isRescanning) return;
        isRescanning = true;
        router.post(
            storeScan.url(),
            {
                url: targetUrl,
                criticality: asset.criticality,
                notes: `Re-scan triggered from Monitored Websites (${asset.asset_tag || `WEB-${asset.id}`})`,
            },
            {
                onFinish: () => {
                    isRescanning = false;
                },
            },
        );
    }
</script>

<AppHead title={`${asset.asset_tag || `WEB-${asset.id}`} · ${asset.name}`} />

<div class="tr-page">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between border-b border-border pb-5">
        <div class="min-w-0 space-y-2">
            <div class="flex flex-wrap items-center gap-2">
                <span class="font-mono text-xs font-semibold text-primary">{asset.asset_tag || `WEB-${asset.id}`}</span>
                <ThreatBadge variant={asset.criticality} size="sm">{asset.criticality} criticality</ThreatBadge>
                <ThreatBadge variant={asset.status === 'active' ? 'active' : 'default'} size="sm">
                    {formatStatus(asset.status)}
                </ThreatBadge>
            </div>
            <h1 class="text-xl sm:text-2xl font-semibold tracking-tight text-foreground">
                {asset.name}
            </h1>
            <p class="text-xs text-muted-foreground tr-tabular">
                {asset.hostname ?? 'No hostname'} · {asset.ip_address ?? 'No IP'}
            </p>
        </div>
        <div class="flex shrink-0 flex-wrap items-center gap-2">
            <Link href={index()}>
                <Button variant="secondary" size="sm">
                    <ArrowLeft class="size-3.5" />
                    <span>Back to Websites</span>
                </Button>
            </Link>
            {#if canRunScans && (asset.url || asset.hostname)}
                <Button variant="outline" size="sm" onclick={handleRescan} disabled={isRescanning}>
                    <RefreshCw class="size-3.5 {isRescanning ? 'animate-spin' : ''}" />
                    <span>{isRescanning ? 'Scanning...' : 'Re-scan Now'}</span>
                </Button>
            {/if}
            {#if can(userPermissions, 'assets.manage')}
                <Link href={edit(asset.id)}>
                    <Button size="sm">
                        <Pencil class="size-3.5" />
                        <span>Edit Website</span>
                    </Button>
                </Link>
            {/if}
        </div>
    </div>

    <div class="tr-bento items-start">
        <div class="col-span-12 lg:col-span-8 space-y-4">
            <BentoTile title={`Related Threat Findings (${findings.length})`} bodyClass="p-0">
                {#if findings.length > 0}
                    <div class="divide-y divide-border">
                        {#each findings as f (f.id)}
                            <div class="flex items-center justify-between gap-3 px-5 py-3.5 transition-colors hover:bg-[var(--tr-row-hover)]">
                                <div class="flex items-center gap-3 min-w-0">
                                    <span class="font-mono text-xs font-semibold text-primary shrink-0">{f.finding_number}</span>
                                    <div class="min-w-0">
                                        <div class="truncate text-sm font-medium text-foreground">{f.title}</div>
                                        <div class="text-xs text-muted-foreground">
                                            Relationship: {formatStatus(f.relationship_type)} · {f.category_name ? formatStatus(f.category_name) : 'Uncategorized'}
                                        </div>
                                    </div>
                                </div>
                                <div class="flex shrink-0 items-center gap-2">
                                    <ThreatBadge variant={f.severity} size="sm">{f.severity}</ThreatBadge>
                                    <Link href={showFinding(f.id)}>
                                        <Button variant="ghost" size="sm" class="text-primary hover:text-primary">Open</Button>
                                    </Link>
                                </div>
                            </div>
                        {/each}
                    </div>
                {:else}
                    <p class="p-6 text-center text-sm text-muted-foreground">No threat findings linked to this website.</p>
                {/if}
            </BentoTile>

            <BentoTile title={`Recent Website Scans (${urlScans.length})`} bodyClass="p-0">
                {#if urlScans.length > 0}
                    <div class="divide-y divide-border">
                        {#each urlScans as sc (sc.id)}
                            <div class="flex items-center justify-between gap-3 px-5 py-3.5 transition-colors hover:bg-[var(--tr-row-hover)]">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2 min-w-0">
                                        <span class="font-mono text-xs font-semibold text-primary shrink-0">{sc.scan_number}</span>
                                        <span class="truncate text-sm font-medium text-foreground">{sc.normalized_url}</span>
                                    </div>
                                    <div class="text-xs text-muted-foreground tr-tabular">
                                        Risk Score: {sc.risk_score ?? 0} / 100 · Findings: {sc.findings_count} · Completed: {formatDate(sc.completed_at)}
                                    </div>
                                </div>
                                <div class="flex shrink-0 items-center gap-2">
                                    <ThreatBadge variant={sc.verdict === 'safe' ? 'active' : 'medium'} size="sm">
                                        {formatStatus(sc.verdict)}
                                    </ThreatBadge>
                                    <Link href={showScan(sc.id)}>
                                        <Button variant="ghost" size="sm" class="text-primary hover:text-primary">Report</Button>
                                    </Link>
                                </div>
                            </div>
                        {/each}
                    </div>
                {:else}
                    <p class="p-6 text-center text-sm text-muted-foreground">No automated website scans linked to this website yet.</p>
                {/if}
            </BentoTile>
        </div>

        <div class="col-span-12 lg:col-span-4 space-y-4">
            <BentoTile title="Website Metadata" bodyClass="p-0">
                <dl class="divide-y divide-border text-sm">
                    <div class="flex justify-between gap-4 px-5 py-3">
                        <dt class="text-muted-foreground">Target URL</dt>
                        <dd class="font-mono text-xs text-primary text-right break-all">{asset.url ?? '—'}</dd>
                    </div>
                    <div class="flex justify-between gap-4 px-5 py-3">
                        <dt class="text-muted-foreground">Hostname</dt>
                        <dd class="font-mono text-xs text-primary text-right break-all">{asset.hostname ?? '—'}</dd>
                    </div>
                    <div class="flex justify-between gap-4 px-5 py-3">
                        <dt class="text-muted-foreground">Resolved IP</dt>
                        <dd class="font-mono text-xs text-primary text-right">{asset.ip_address ?? '—'}</dd>
                    </div>
                    <div class="flex justify-between gap-4 px-5 py-3">
                        <dt class="text-muted-foreground">Owner</dt>
                        <dd class="font-medium text-foreground text-right">{asset.owner_name ?? 'Unassigned'}</dd>
                    </div>
                    <div class="flex justify-between gap-4 px-5 py-3">
                        <dt class="text-muted-foreground">Created</dt>
                        <dd class="font-medium text-foreground text-right tr-tabular">{formatDate(asset.created_at)}</dd>
                    </div>
                </dl>
                {#if asset.description}
                    <div class="border-t border-border bg-[var(--tr-surface-subtle)] px-5 py-3.5 text-xs leading-relaxed text-muted-foreground">
                        {asset.description}
                    </div>
                {/if}
            </BentoTile>
        </div>
    </div>
</div>
