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
    import { Link, router } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import ThreatBadge from '@/components/threatradar/ThreatBadge.svelte';
    import { Button } from '@/components/ui/button';
    import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
    import { edit, test } from '@/routes/integrations';
    import { show as showSource } from '@/routes/integrations/sources';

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

    let {
        integration,
        sources = [],
    }: {
        integration: IntegrationDetail;
        sources: SourceSummary[];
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

    let testing = $state(false);

    function handleTestConnection() {
        if (testing) return;
        testing = true;
        router.post(
            test.url(integration.id),
            {},
            {
                preserveScroll: true,
                onFinish: () => {
                    testing = false;
                },
            }
        );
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
            <Button variant="outline" class="btn-outline" onclick={handleTestConnection} disabled={testing}>
                {testing ? 'Testing API...' : 'Test Connection'}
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
    </div>
</div>

<style>
    .show-shell {
        width: 100%;
        display: flex;
        flex-direction: column;
        gap: 1.25rem;
        padding: 1.5rem 1.5rem 3rem;
        max-width: 1380px;
        margin: 0 auto;
    }

    .show-header {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: flex-end;
        gap: 1rem;
        padding-bottom: 1.25rem;
        border-bottom: 1px solid rgba(255, 255, 255, 0.08);
    }

    .title-row {
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }

    .show-title {
        font-size: 1.5rem;
        font-weight: 700;
        color: #f4f6fb;
    }

    .show-subtitle {
        font-size: 0.875rem;
        color: #98a2b3;
        margin-top: 0.25rem;
    }

    .highlight {
        color: #f4f6fb;
        font-weight: 500;
    }

    .header-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 0.65rem;
    }

    :global(.btn-primary) {
        background: #38bdf8 !important;
        color: #04060f !important;
        font-weight: 600 !important;
        border: none !important;
    }

    :global(.btn-outline) {
        background: transparent !important;
        border-color: rgba(255, 255, 255, 0.14) !important;
        color: #f4f6fb !important;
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
        background: #0e131f !important;
        border: 1px solid rgba(255, 255, 255, 0.08) !important;
        color: #f4f6fb !important;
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
        border-bottom: 1px solid rgba(255, 255, 255, 0.06);
        font-size: 0.875rem;
    }

    .meta-row dt {
        color: #98a2b3;
    }

    .meta-row dd {
        color: #f4f6fb;
        font-weight: 500;
        text-align: right;
    }

    .masked-secret {
        color: #38bdf8;
        font-family: monospace;
    }

    .muted {
        color: #98a2b3;
    }

    .json-block {
        background: #090d16;
        border: 1px solid rgba(255, 255, 255, 0.14);
        border-radius: 0.5rem;
        padding: 0.9rem;
        font-size: 0.8rem;
        color: #d6fbe9;
        overflow-x: auto;
        margin: 0;
    }

    .empty-note {
        font-size: 0.875rem;
        color: #98a2b3;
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
        background: #090d16;
        border: 1px solid rgba(255, 255, 255, 0.08);
    }

    :global(.relation-link) {
        color: #38bdf8;
        font-weight: 500;
        font-size: 0.875rem;
        text-decoration: none;
    }

    :global(.relation-link:hover) {
        text-decoration: underline;
    }

    .relation-meta {
        font-size: 0.75rem;
        color: #98a2b3;
    }
</style>
