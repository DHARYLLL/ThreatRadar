<script module lang="ts">
    import { index as integrationsIndex } from '@/routes/integrations';
    import { index } from '@/routes/integrations/sources';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Integrations',
                href: integrationsIndex(),
            },
            {
                title: 'Event Sources',
                href: index(),
            },
            {
                title: 'Source Details',
                href: index(),
            },
        ],
    };
</script>

<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import BentoTile from '@/components/threatradar/BentoTile.svelte';
    import { Button } from '@/components/ui/button';
    import { show as showIntegration } from '@/routes/integrations';
    import { edit } from '@/routes/integrations/sources';
    import { show as showEvent } from '@/routes/threats/events';

    interface SourceDetail {
        id: number;
        integration_id: number | null;
        name: string;
        source_type: string;
        description: string | null;
        created_at: string;
        updated_at: string;
        integration_name: string | null;
        integration_provider: string | null;
    }

    interface RecentEvent {
        id: number;
        external_event_id: string | null;
        event_type: string;
        occurred_at: string | null;
        received_at: string | null;
    }

    let {
        source,
        recentEvents = [],
    }: {
        source: SourceDetail;
        recentEvents: RecentEvent[];
    } = $props();

    function formatDate(iso: string | null): string {
        if (!iso) return '—';
        return new Date(iso).toLocaleString();
    }
</script>

<AppHead title={source.name} />

<div class="tr-page">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between border-b border-border pb-5">
        <div class="min-w-0 space-y-1.5">
            <h1 class="text-2xl font-semibold tracking-tight text-foreground">{source.name}</h1>
            <p class="text-sm text-muted-foreground">
                Source Type: <span class="font-mono font-medium text-foreground">{source.source_type}</span>
            </p>
        </div>

        <div class="flex shrink-0 flex-wrap items-center gap-2">
            <Link href={edit({ source: source.id })}>
                <Button size="sm">Edit Source</Button>
            </Link>
            <Link href={index()}>
                <Button variant="outline" size="sm">Back</Button>
            </Link>
        </div>
    </div>

    <div class="tr-bento">
        <BentoTile
            title="Source Configuration"
            class="col-span-12 lg:col-span-6"
            bodyClass="p-0 flex flex-col"
        >
            <dl class="divide-y divide-border text-sm">
                <div class="flex justify-between gap-4 px-5 py-3">
                    <dt class="text-muted-foreground">Source Type</dt>
                    <dd class="font-mono text-xs font-medium text-foreground text-right">{source.source_type}</dd>
                </div>
                <div class="flex justify-between gap-4 px-5 py-3">
                    <dt class="text-muted-foreground">Integration Connector</dt>
                    <dd class="text-right">
                        {#if source.integration_id && source.integration_name}
                            <Link href={showIntegration({ integration: source.integration_id })} class="font-medium text-primary hover:underline">
                                {source.integration_name} ({source.integration_provider})
                            </Link>
                        {:else}
                            <span class="text-xs text-muted-foreground">Manual / Standalone</span>
                        {/if}
                    </dd>
                </div>
                <div class="flex justify-between gap-4 px-5 py-3">
                    <dt class="text-muted-foreground">Created</dt>
                    <dd class="font-mono text-xs text-foreground text-right tr-tabular">{formatDate(source.created_at)}</dd>
                </div>
                <div class="flex justify-between gap-4 px-5 py-3">
                    <dt class="text-muted-foreground">Updated</dt>
                    <dd class="font-mono text-xs text-foreground text-right tr-tabular">{formatDate(source.updated_at)}</dd>
                </div>
            </dl>

            <div class="border-t border-border bg-[var(--tr-surface-subtle)] px-5 py-4 space-y-1.5 flex-1">
                <div class="tr-micro-label">Description</div>
                <p class="text-sm leading-relaxed text-foreground">{source.description ?? 'No description provided.'}</p>
            </div>
        </BentoTile>

        <BentoTile
            title={`Recent Ingested Events (${recentEvents.length})`}
            class="col-span-12 lg:col-span-6"
            bodyClass="p-0"
        >
            {#if recentEvents.length === 0}
                <p class="p-5 text-sm text-muted-foreground">No security events have been ingested from this source yet.</p>
            {:else}
                <div class="divide-y divide-border">
                    {#each recentEvents as ev (ev.id)}
                        <Link
                            href={showEvent({ event: ev.id })}
                            class="flex items-center justify-between gap-4 px-5 py-3.5 transition-colors hover:bg-[var(--tr-row-hover)]"
                        >
                            <div class="min-w-0">
                                <div class="truncate text-sm font-medium text-primary">
                                    {ev.event_type}
                                </div>
                                <div class="mt-0.5 font-mono text-xs text-muted-foreground">
                                    {ev.external_event_id ? `External ID: ${ev.external_event_id}` : `Event #${ev.id}`}
                                </div>
                            </div>
                            <span class="shrink-0 font-mono text-xs text-muted-foreground tr-tabular">
                                {formatDate(ev.occurred_at ?? ev.received_at)}
                            </span>
                        </Link>
                    {/each}
                </div>
            {/if}
        </BentoTile>
    </div>
</div>
