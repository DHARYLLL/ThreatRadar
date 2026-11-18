<script module lang="ts">
    import { index } from '@/routes/integrations';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Integrations',
                href: index(),
            },
            {
                title: 'Connectors',
                href: index(),
            },
            {
                title: 'Connector Details',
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
    import { edit } from '@/routes/integrations';
    import { show as showSource } from '@/routes/integrations/sources';
    import { show as showAgent } from '@/routes/integrations/wazuh';

    interface IntegrationDetail {
        id: number;
        name: string;
        provider: string;
        status: string;
        configuration: unknown;
        has_credentials: boolean;
        last_connected_at: string | null;
        created_at: string;
        updated_at: string;
    }

    interface SourceSummary {
        id: number;
        name: string;
        source_type: string;
        created_at: string;
    }

    interface AgentSummary {
        id: number;
        external_agent_id: string;
        name: string;
        status: string;
        last_keep_alive: string | null;
    }

    let {
        integration,
        sources = [],
        agents = [],
    }: {
        integration: IntegrationDetail;
        sources: SourceSummary[];
        agents: AgentSummary[];
    } = $props();

    function formatDate(iso: string | null): string {
        if (!iso) return 'Never';
        return new Date(iso).toLocaleString();
    }

    function formatConfig(config: unknown): string {
        if (!config) return '{}';
        if (typeof config === 'string') {
            try {
                return JSON.stringify(JSON.parse(config), null, 2);
            } catch {
                return config;
            }
        }
        return JSON.stringify(config, null, 2);
    }

    function getStatusVariant(val: string): 'active' | 'critical' | 'default' {
        if (val === 'active') return 'active';
        if (val === 'error') return 'critical';
        return 'default';
    }

    function handleTestConnectionPreview() {
        toast.info('UI Preview Mode', {
            description: 'Live connector handshake testing is disabled in UI preview mode so no simulated connection result is reported.',
        });
    }
</script>

<AppHead title={integration.name} />

<div class="show-shell">
    <div class="show-header">
        <div>
            <div class="title-row">
                <h1 class="show-title">{integration.name}</h1>
                <ThreatBadge variant={getStatusVariant(integration.status)}>{integration.status}</ThreatBadge>
            </div>
            <p class="show-subtitle">
                Provider: <span class="highlight">{integration.provider}</span> · Last Connected: {formatDate(integration.last_connected_at)}
            </p>
        </div>

        <div class="header-actions">
            <Button variant="outline" class="btn-outline" onclick={handleTestConnectionPreview}>
                Test Connection (Preview)
            </Button>
            <Link href={edit({ integration: integration.id })}>
                <Button class="btn-primary">Edit Connector</Button>
            </Link>
            <Link href={index()}>
                <Button variant="outline" class="btn-outline">Back</Button>
            </Link>
        </div>
    </div>

    <div class="grid-layout">
        <Card class="glass-card">
            <CardHeader>
                <CardTitle>Connector Metadata &amp; Security</CardTitle>
            </CardHeader>
            <CardContent>
                <dl class="meta-list">
                    <div class="meta-row">
                        <dt>Provider</dt>
                        <dd>{integration.provider}</dd>
                    </div>
                    <div class="meta-row">
                        <dt>Status</dt>
                        <dd>{integration.status}</dd>
                    </div>
                    <div class="meta-row">
                        <dt>Credentials</dt>
                        <dd>
                            {#if integration.has_credentials}
                                <span class="masked-secret">•••••••••••• (Encrypted &amp; Configured)</span>
                            {:else}
                                <span class="muted">Not configured</span>
                            {/if}
                        </dd>
                    </div>
                    <div class="meta-row">
                        <dt>Last Connected</dt>
                        <dd>{formatDate(integration.last_connected_at)}</dd>
                    </div>
                    <div class="meta-row">
                        <dt>Created</dt>
                        <dd>{formatDate(integration.created_at)}</dd>
                    </div>
                    <div class="meta-row">
                        <dt>Updated</dt>
                        <dd>{formatDate(integration.updated_at)}</dd>
                    </div>
                </dl>
            </CardContent>
        </Card>

        <Card class="glass-card">
            <CardHeader>
                <CardTitle>Configuration (JSONB)</CardTitle>
            </CardHeader>
            <CardContent>
                <pre class="json-block">{formatConfig(integration.configuration)}</pre>
            </CardContent>
        </Card>

        <Card class="glass-card">
            <CardHeader>
                <CardTitle>Linked Event Sources ({sources.length})</CardTitle>
            </CardHeader>
            <CardContent>
                {#if sources.length === 0}
                    <p class="empty-note">No event sources are linked to this integration.</p>
                {:else}
                    <ul class="relation-list">
                        {#each sources as source (source.id)}
                            <li class="relation-item">
                                <Link href={showSource({ source: source.id })} class="relation-link">
                                    {source.name}
                                </Link>
                                <span class="relation-meta">{source.source_type}</span>
                            </li>
                        {/each}
                    </ul>
                {/if}
            </CardContent>
        </Card>

        <Card class="glass-card">
            <CardHeader>
                <CardTitle>Registered Wazuh Agents ({agents.length})</CardTitle>
            </CardHeader>
            <CardContent>
                {#if agents.length === 0}
                    <p class="empty-note">No Wazuh agents registered under this integration.</p>
                {:else}
                    <ul class="relation-list">
                        {#each agents as agent (agent.id)}
                            <li class="relation-item">
                                <Link href={showAgent({ agent: agent.id })} class="relation-link">
                                    {agent.name} ({agent.external_agent_id})
                                </Link>
                                <ThreatBadge variant={getStatusVariant(agent.status)}>{agent.status}</ThreatBadge>
                            </li>
                        {/each}
                    </ul>
                {/if}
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

    .highlight {
        color: #f3f6ff;
        font-weight: 500;
    }

    .header-actions {
        display: flex;
        flex-wrap: wrap;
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

    .masked-secret {
        color: #5df0a8;
        font-family: monospace;
    }

    .muted {
        color: #9aa6c4;
    }

    .json-block {
        background: rgba(4, 6, 15, 0.75);
        border: 1px solid rgba(154, 166, 196, 0.15);
        border-radius: 0.5rem;
        padding: 0.9rem;
        font-size: 0.8rem;
        color: #d6fbe9;
        overflow-x: auto;
        margin: 0;
    }

    .empty-note {
        font-size: 0.875rem;
        color: #9aa6c4;
    }

    .relation-list {
        display: flex;
        flex-direction: column;
        gap: 0.65rem;
        list-style: none;
        padding: 0;
        margin: 0;
    }

    .relation-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 0.6rem 0.75rem;
        border-radius: 0.5rem;
        background: rgba(4, 6, 15, 0.45);
        border: 1px solid rgba(154, 166, 196, 0.1);
    }

    :global(.relation-link) {
        color: #5df0a8;
        font-weight: 500;
        font-size: 0.875rem;
        text-decoration: none;
    }

    :global(.relation-link:hover) {
        text-decoration: underline;
    }

    .relation-meta {
        font-size: 0.75rem;
        color: #9aa6c4;
    }
</style>
