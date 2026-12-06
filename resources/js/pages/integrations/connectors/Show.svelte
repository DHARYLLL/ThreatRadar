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
    import BentoTile from '@/components/threatradar/BentoTile.svelte';
    import ThreatBadge from '@/components/threatradar/ThreatBadge.svelte';
    import { Button } from '@/components/ui/button';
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

<div class="tr-page">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between border-b border-border pb-5">
        <div class="min-w-0 space-y-1.5">
            <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="text-2xl font-semibold tracking-tight text-foreground">{integration.name}</h1>
                <ThreatBadge variant={getStatusVariant(integration.status)} size="sm">{integration.status}</ThreatBadge>
            </div>
            <p class="text-sm text-muted-foreground tr-tabular">
                Provider: <span class="font-medium text-foreground">{integration.provider}</span>
                <span class="mx-1.5 text-border">|</span>
                Last Connected: {formatDate(integration.last_connected_at)}
            </p>
        </div>

        <div class="flex shrink-0 flex-wrap items-center gap-2">
            <Button variant="outline" size="sm" onclick={handleTestConnection} disabled={testing}>
                {testing ? 'Testing API...' : 'Test Connection'}
            </Button>
            <Link href={edit({ integration: integration.id })}>
                <Button size="sm">Edit Connector</Button>
            </Link>
            <Link href={index()}>
                <Button variant="outline" size="sm">Back</Button>
            </Link>
        </div>
    </div>

    <div class="tr-bento">
        <BentoTile
            title="Connector Metadata & Security"
            class="col-span-12 lg:col-span-6"
            bodyClass="p-0"
        >
            <dl class="divide-y divide-border text-sm">
                <div class="flex justify-between gap-4 px-5 py-3">
                    <dt class="text-muted-foreground">Provider</dt>
                    <dd class="font-medium text-foreground text-right">{integration.provider}</dd>
                </div>
                <div class="flex justify-between gap-4 px-5 py-3">
                    <dt class="text-muted-foreground">Status</dt>
                    <dd class="font-medium text-foreground text-right">{integration.status}</dd>
                </div>
                <div class="flex justify-between gap-4 px-5 py-3">
                    <dt class="text-muted-foreground">Credentials</dt>
                    <dd class="text-right">
                        {#if integration.has_credentials}
                            <span class="font-mono text-xs text-primary">•••••••••••• (Encrypted &amp; Configured)</span>
                        {:else}
                            <span class="text-xs text-muted-foreground">Not configured</span>
                        {/if}
                    </dd>
                </div>
                <div class="flex justify-between gap-4 px-5 py-3">
                    <dt class="text-muted-foreground">Last Connected</dt>
                    <dd class="font-mono text-xs text-foreground text-right tr-tabular">{formatDate(integration.last_connected_at)}</dd>
                </div>
                <div class="flex justify-between gap-4 px-5 py-3">
                    <dt class="text-muted-foreground">Created</dt>
                    <dd class="font-mono text-xs text-foreground text-right tr-tabular">{formatDate(integration.created_at)}</dd>
                </div>
                <div class="flex justify-between gap-4 px-5 py-3">
                    <dt class="text-muted-foreground">Updated</dt>
                    <dd class="font-mono text-xs text-foreground text-right tr-tabular">{formatDate(integration.updated_at)}</dd>
                </div>
            </dl>
        </BentoTile>

        <BentoTile
            title="Configuration (JSONB)"
            class="col-span-12 lg:col-span-6"
            bodyClass="p-5"
        >
            <pre class="overflow-x-auto rounded-lg border border-border bg-[var(--tr-input-bg)] p-4 font-mono text-xs text-foreground">{formatConfig(integration.configuration)}</pre>
        </BentoTile>

        <BentoTile
            title={`Linked Event Sources (${sources.length})`}
            class="col-span-12"
            bodyClass="p-0"
        >
            {#if sources.length === 0}
                <p class="p-5 text-sm text-muted-foreground">No event sources are linked to this integration.</p>
            {:else}
                <div class="divide-y divide-border">
                    {#each sources as source (source.id)}
                        <Link
                            href={showSource({ source: source.id })}
                            class="flex items-center justify-between gap-4 px-5 py-3.5 transition-colors hover:bg-[var(--tr-row-hover)]"
                        >
                            <span class="text-sm font-medium text-primary">
                                {source.name}
                            </span>
                            <span class="font-mono text-xs text-muted-foreground">{source.source_type}</span>
                        </Link>
                    {/each}
                </div>
            {/if}
        </BentoTile>
    </div>
</div>
