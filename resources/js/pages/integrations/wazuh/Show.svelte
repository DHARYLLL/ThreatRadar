<script module lang="ts">
    import { index as integrationsIndex } from '@/routes/integrations';
    import { index } from '@/routes/integrations/wazuh';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Integrations',
                href: integrationsIndex(),
            },
            {
                title: 'Wazuh Agents',
                href: index(),
            },
            {
                title: 'Agent Details',
                href: index(),
            },
        ],
    };
</script>

<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import { toast } from 'svelte-sonner';
    import AppHead from '@/components/AppHead.svelte';
    import ThreatBadge from '@/components/threatradar/ThreatBadge.svelte';
    import { Button } from '@/components/ui/button';
    import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
    import { Label } from '@/components/ui/label';
    import { Select, SelectContent, SelectItem, SelectTrigger } from '@/components/ui/select';
    import { show as showIntegration } from '@/routes/integrations';
    import { show as showAsset } from '@/routes/operations/assets';

    interface AgentDetail {
        id: number;
        integration_id: number;
        asset_id: number | null;
        external_agent_id: string;
        name: string;
        status: string;
        last_keep_alive: string | null;
        created_at: string;
        updated_at: string;
        integration_name: string;
        asset_name: string | null;
        asset_tag: string | null;
        asset_ip: string | null;
    }

    interface AssetOption {
        id: number;
        asset_tag: string | null;
        name: string;
        hostname: string | null;
    }

    let {
        agent,
        assets = [],
    }: {
        agent: AgentDetail;
        assets: AssetOption[];
    } = $props();

    let selectedAssetId = $state(agent.asset_id ? String(agent.asset_id) : '');

    function formatDate(iso: string | null): string {
        if (!iso) return 'Never';
        return new Date(iso).toLocaleString();
    }

    function getStatusVariant(val: string): 'active' | 'critical' | 'medium' | 'default' {
        if (val === 'active') return 'active';
        if (val === 'disconnected') return 'critical';
        if (val === 'pending') return 'medium';
        return 'default';
    }

    function handleMappingPreview(e: SubmitEvent) {
        e.preventDefault();
        toast.info('UI Preview Only', {
            description: 'Saving Wazuh agent-to-asset mappings will be enabled in the backend integration phase.',
        });
    }
</script>

<AppHead title={agent.name} />

<div class="show-shell">
    <div class="show-header">
        <div>
            <div class="title-row">
                <h1 class="show-title">{agent.name}</h1>
                <ThreatBadge variant={getStatusVariant(agent.status)}>{agent.status}</ThreatBadge>
            </div>
            <p class="show-subtitle">
                External Agent ID: <span class="mono">{agent.external_agent_id}</span> · Last Keep-Alive: {formatDate(agent.last_keep_alive)}
            </p>
        </div>

        <Link href={index()}>
            <Button variant="outline" class="btn-outline">Back to Agents</Button>
        </Link>
    </div>

    <div class="grid-layout">
        <Card class="glass-card">
            <CardHeader>
                <CardTitle>Agent Telemetry Metadata</CardTitle>
            </CardHeader>
            <CardContent>
                <dl class="meta-list">
                    <div class="meta-row">
                        <dt>External Agent ID</dt>
                        <dd class="mono">{agent.external_agent_id}</dd>
                    </div>
                    <div class="meta-row">
                        <dt>Status</dt>
                        <dd>{agent.status}</dd>
                    </div>
                    <div class="meta-row">
                        <dt>Integration Manager</dt>
                        <dd>
                            <Link href={showIntegration({ integration: agent.integration_id })} class="link-accent">
                                {agent.integration_name}
                            </Link>
                        </dd>
                    </div>
                    <div class="meta-row">
                        <dt>Last Keep-Alive</dt>
                        <dd>{formatDate(agent.last_keep_alive)}</dd>
                    </div>
                    <div class="meta-row">
                        <dt>Registered</dt>
                        <dd>{formatDate(agent.created_at)}</dd>
                    </div>
                    <div class="meta-row">
                        <dt>Updated</dt>
                        <dd>{formatDate(agent.updated_at)}</dd>
                    </div>
                </dl>
            </CardContent>
        </Card>

        <Card class="glass-card">
            <CardHeader>
                <CardTitle>Organizational Asset Mapping</CardTitle>
            </CardHeader>
            <CardContent>
                <div class="current-mapping">
                    <span class="mapping-label">Currently Mapped Asset</span>
                    {#if agent.asset_id && agent.asset_name}
                        <div class="mapping-value">
                            <Link href={showAsset({ asset: agent.asset_id })} class="link-accent">
                                {agent.asset_name}
                            </Link>
                            <span class="mapping-meta">
                                {agent.asset_tag ?? ''} {agent.asset_ip ? `· ${agent.asset_ip}` : ''}
                            </span>
                        </div>
                    {:else}
                        <p class="muted">Unmapped — not currently linked to an organizational asset.</p>
                    {/if}
                </div>

                <form onsubmit={handleMappingPreview} class="mapping-form">
                    <div class="field">
                        <Label>Assign / Update Mapped Asset (UI Preview)</Label>
                        <Select type="single" bind:value={selectedAssetId}>
                            <SelectTrigger class="glass-select">
                                {assets.find((a) => String(a.id) === selectedAssetId)?.name ?? 'Unmapped (No Asset)'}
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="">Unmapped (No Asset)</SelectItem>
                                {#each assets as asset (asset.id)}
                                    <SelectItem value={String(asset.id)}>
                                        {asset.name} {asset.asset_tag ? `(${asset.asset_tag})` : ''}
                                    </SelectItem>
                                {/each}
                            </SelectContent>
                        </Select>
                    </div>
                    <Button type="submit" class="btn-primary">Update Mapping (Preview)</Button>
                </form>
            </CardContent>
        </Card>
    </div>
</div>

<style>
    .show-shell {
        display: flex;
        flex-direction: column;
        gap: 1.25rem;
        padding: 1.5rem;
        max-width: 1280px;
        margin: 0 auto;
    }

    .show-header {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 1rem;
    }

    .title-row {
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }

    .show-title {
        font-size: 1.5rem;
        font-weight: 700;
        color: #f3f6ff;
    }

    .show-subtitle {
        font-size: 0.875rem;
        color: #9aa6c4;
        margin-top: 0.25rem;
    }

    .mono {
        font-family: monospace;
        color: #f3f6ff;
    }

    :global(.btn-outline) {
        background: transparent !important;
        border-color: rgba(154, 166, 196, 0.25) !important;
        color: #f3f6ff !important;
    }

    :global(.btn-primary) {
        background: #5df0a8 !important;
        color: #04060f !important;
        font-weight: 600 !important;
        border: none !important;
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

    :global(.glass-card) {
        background: rgba(12, 18, 38, 0.55) !important;
        backdrop-filter: blur(16px);
        -webkit-backdrop-filter: blur(16px);
        border: 1px solid rgba(154, 166, 196, 0.14) !important;
        color: #f3f6ff !important;
    }

    .meta-list {
        display: flex;
        flex-direction: column;
        gap: 0.75rem;
    }

    .meta-row {
        display: flex;
        justify-content: space-between;
        gap: 1rem;
        padding-bottom: 0.6rem;
        border-bottom: 1px solid rgba(154, 166, 196, 0.08);
        font-size: 0.875rem;
    }

    .meta-row dt {
        color: #9aa6c4;
    }

    .meta-row dd {
        color: #f3f6ff;
        font-weight: 500;
        text-align: right;
    }

    :global(.link-accent) {
        color: #5df0a8;
        text-decoration: none;
        font-weight: 500;
    }

    :global(.link-accent:hover) {
        text-decoration: underline;
    }

    .current-mapping {
        padding: 0.9rem;
        border-radius: 0.5rem;
        background: rgba(4, 6, 15, 0.45);
        border: 1px solid rgba(154, 166, 196, 0.1);
        margin-bottom: 1.25rem;
    }

    .mapping-label {
        display: block;
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #9aa6c4;
        margin-bottom: 0.35rem;
    }

    .mapping-value {
        display: flex;
        flex-direction: column;
        gap: 0.2rem;
    }

    .mapping-meta,
    .muted {
        font-size: 0.8125rem;
        color: #9aa6c4;
    }

    .mapping-form {
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }

    .field {
        display: flex;
        flex-direction: column;
        gap: 0.45rem;
    }

    :global(.glass-select) {
        background: rgba(4, 6, 15, 0.65) !important;
        border-color: rgba(154, 166, 196, 0.2) !important;
        color: #f3f6ff !important;
    }
</style>
