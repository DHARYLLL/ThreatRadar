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
    import { Button } from '@/components/ui/button';
    import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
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

<div class="show-shell">
    <div class="show-header">
        <div>
            <h1 class="show-title">{source.name}</h1>
            <p class="show-subtitle">
                Source Type: <span class="highlight">{source.source_type}</span>
            </p>
        </div>

        <div class="header-actions">
            <Link href={edit({ source: source.id })}>
                <Button class="btn-primary">Edit Source</Button>
            </Link>
            <Link href={index()}>
                <Button variant="outline" class="btn-outline">Back</Button>
            </Link>
        </div>
    </div>

    <div class="grid-layout">
        <Card class="glass-card">
            <CardHeader>
                <CardTitle>Source Configuration</CardTitle>
            </CardHeader>
            <CardContent>
                <dl class="meta-list">
                    <div class="meta-row">
                        <dt>Source Type</dt>
                        <dd>{source.source_type}</dd>
                    </div>
                    <div class="meta-row">
                        <dt>Integration Connector</dt>
                        <dd>
                            {#if source.integration_id && source.integration_name}
                                <Link href={showIntegration({ integration: source.integration_id })} class="link-accent">
                                    {source.integration_name} ({source.integration_provider})
                                </Link>
                            {:else}
                                <span class="muted">Manual / Standalone</span>
                            {/if}
                        </dd>
                    </div>
                    <div class="meta-row">
                        <dt>Created</dt>
                        <dd>{formatDate(source.created_at)}</dd>
                    </div>
                    <div class="meta-row">
                        <dt>Updated</dt>
                        <dd>{formatDate(source.updated_at)}</dd>
                    </div>
                </dl>

                <div class="description-box">
                    <span class="desc-label">Description</span>
                    <p class="desc-text">{source.description ?? 'No description provided.'}</p>
                </div>
            </CardContent>
        </Card>

        <Card class="glass-card">
            <CardHeader>
                <CardTitle>Recent Ingested Events ({recentEvents.length})</CardTitle>
            </CardHeader>
            <CardContent>
                {#if recentEvents.length === 0}
                    <p class="empty-note">No security events have been ingested from this source yet.</p>
                {:else}
                    <ul class="event-list">
                        {#each recentEvents as ev (ev.id)}
                            <li class="event-item">
                                <div>
                                    <Link href={showEvent({ event: ev.id })} class="link-accent">
                                        {ev.event_type}
                                    </Link>
                                    <div class="event-sub">
                                        {ev.external_event_id ? `External ID: ${ev.external_event_id}` : `Event #${ev.id}`}
                                    </div>
                                </div>
                                <span class="event-time">{formatDate(ev.occurred_at ?? ev.received_at)}</span>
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

    :global(.link-accent) {
        color: #38bdf8;
        text-decoration: none;
        font-weight: 500;
    }

    :global(.link-accent:hover) {
        text-decoration: underline;
    }

    .muted {
        color: #98a2b3;
    }

    .description-box {
        margin-top: 1.1rem;
        padding: 0.85rem;
        border-radius: 0.5rem;
        background: #090d16;
        border: 1px solid rgba(255, 255, 255, 0.08);
    }

    .desc-label {
        display: block;
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #98a2b3;
        margin-bottom: 0.35rem;
    }

    .desc-text {
        font-size: 0.875rem;
        color: #f4f6fb;
        margin: 0;
    }

    .empty-note {
        font-size: 0.875rem;
        color: #98a2b3;
    }

    .event-list {
        display: flex;
        flex-direction: column;
        gap: 0.65rem;
        list-style: none;
        padding: 0;
        margin: 0;
    }

    .event-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 1rem;
        padding: 0.65rem 0.75rem;
        border-radius: 0.5rem;
        background: #090d16;
        border: 1px solid rgba(255, 255, 255, 0.08);
    }

    .event-sub {
        font-size: 0.75rem;
        color: #98a2b3;
        margin-top: 0.15rem;
    }

    .event-time {
        font-size: 0.75rem;
        color: #98a2b3;
        white-space: nowrap;
    }
</style>
